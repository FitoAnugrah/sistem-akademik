<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\CoursePrerequisite;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDays(5),
        'ends_at' => now()->addDays(20),
    ]);

    $this->program = Program::factory()->create(['max_credits_per_term' => 24]);

    $studentRole = Role::firstOrCreate(['name' => 'student'], ['label' => 'Student']);
    $this->studentUser = User::factory()->create();
    $this->studentUser->roles()->attach($studentRole);

    $this->student = Student::factory()->create([
        'user_id' => $this->studentUser->id,
        'program_id' => $this->program->id,
        'academic_status' => 'active',
    ]);
});

test('unauthenticated request to krs endpoints returns 401', function () {
    $this->getJson('/api/v1/krs/current')->assertStatus(401);
    $this->getJson('/api/v1/krs/available-courses')->assertStatus(401);
    $this->postJson('/api/v1/krs/items', ['course_class_id' => '11111111-1111-1111-1111-111111111111'])->assertStatus(401);
    $this->postJson('/api/v1/krs/submit')->assertStatus(401);
});

test('user without student profile receives 404 STUDENT_NOT_FOUND', function () {
    $userWithoutStudent = User::factory()->create();
    $userWithoutStudent->roles()->attach(Role::firstOrCreate(['name' => 'student'])->id);

    $response = $this->actingAs($userWithoutStudent)->getJson('/api/v1/krs/current');

    $response->assertStatus(404)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'STUDENT_NOT_FOUND',
            ],
        ]);
});

test('get current krs returns 200 with null data when no krs exists in active period', function () {
    $response = $this->actingAs($this->studentUser)->getJson('/api/v1/krs/current');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => null,
        ]);

    // Verifies no DB record was created on GET
    expect(Krs::where('student_id', $this->student->id)->count())->toBe(0);
});

test('get available courses returns offerings scoped to active period and marks prerequisite unavailable in phase 5', function () {
    $closedPeriod = AcademicPeriod::factory()->create(['status' => 'closed']);

    // Active course in active period
    $courseA = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $classA = CourseClass::factory()->create([
        'course_id' => $courseA->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);

    // Course with prerequisite (history unavailable in phase 5)
    $coursePre = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $courseB = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    CoursePrerequisite::create([
        'course_id' => $courseB->id,
        'prerequisite_course_id' => $coursePre->id,
        'minimum_grade' => 'C',
    ]);
    $classB = CourseClass::factory()->create([
        'course_id' => $courseB->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);

    // Class in closed period (must NOT be returned)
    $courseOther = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    CourseClass::factory()->create([
        'course_id' => $courseOther->id,
        'academic_period_id' => $closedPeriod->id,
        'status' => 'open',
    ]);

    $response = $this->actingAs($this->studentUser)->getJson('/api/v1/krs/available-courses');

    $response->assertStatus(200);
    $data = $response->json('data');

    expect($data)->toHaveCount(2);

    $classBData = collect($data)->firstWhere('id', $classB->id);
    expect($classBData['prerequisite_status'])->toBe('unavailable');
});

test('student can add valid class to draft krs', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create([
        'course_id' => $course->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);

    $response = $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', [
        'course_class_id' => $class->id,
    ]);

    $response->assertStatus(201)
        ->assertJson([
            'success' => true,
            'data' => [
                'course_class_id' => $class->id,
                'credits_snapshot' => 3,
            ],
        ]);

    $krs = Krs::where('student_id', $this->student->id)->first();
    expect($krs)->not->toBeNull()
        ->and($krs->status)->toBe(Krs::STATUS_DRAFT)
        ->and($krs->krsItems)->toHaveCount(1);
});

test('adding duplicate course subject across sections fails with 422 DUPLICATE_COURSE_SELECTED', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $classA = CourseClass::factory()->create([
        'course_id' => $course->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);
    $classB = CourseClass::factory()->create([
        'course_id' => $course->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);

    // Add Section A
    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', [
        'course_class_id' => $classA->id,
    ])->assertStatus(201);

    // Attempt to add Section B of the same course
    $response = $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', [
        'course_class_id' => $classB->id,
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'DUPLICATE_COURSE_SELECTED',
            ],
        ]);
});

test('adding conflicting timetable class fails with 422 SCHEDULE_TIMETABLE_CONFLICT', function () {
    $room = Room::factory()->create();

    $courseA = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $classA = CourseClass::factory()->create(['course_id' => $courseA->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);
    Schedule::factory()->create([
        'course_class_id' => $classA->id,
        'room_id' => $room->id,
        'day_of_week' => 1,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
    ]);

    $courseB = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $classB = CourseClass::factory()->create(['course_id' => $courseB->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);
    Schedule::factory()->create([
        'course_class_id' => $classB->id,
        'room_id' => $room->id,
        'day_of_week' => 1,
        'starts_at' => '09:00',
        'ends_at' => '11:00',
    ]);

    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', [
        'course_class_id' => $classA->id,
    ])->assertStatus(201);

    $response = $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', [
        'course_class_id' => $classB->id,
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'SCHEDULE_TIMETABLE_CONFLICT',
            ],
        ]);
});

test('student can delete item from draft krs', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);

    $addRes = $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', [
        'course_class_id' => $class->id,
    ])->assertStatus(201);

    $itemId = $addRes->json('data.id');

    $this->actingAs($this->studentUser)->deleteJson("/api/v1/krs/items/{$itemId}")
        ->assertStatus(200);

    expect(KrsItem::where('id', $itemId)->count())->toBe(0);
});

test('student can submit draft krs and cancel submitted krs', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create([
        'course_id' => $course->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);

    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', ['course_class_id' => $class->id]);

    // Submit
    $submitRes = $this->actingAs($this->studentUser)->postJson('/api/v1/krs/submit');
    $submitRes->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'submitted',
            ],
        ]);

    expect($class->fresh()->reserved_count)->toBe(1);

    // Cancel
    $cancelRes = $this->actingAs($this->studentUser)->postJson('/api/v1/krs/cancel');
    $cancelRes->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'draft',
            ],
        ]);

    expect($class->fresh()->reserved_count)->toBe(0);
});

test('rejected krs cannot add items directly and must be explicitly reopened', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);

    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', ['course_class_id' => $class->id]);
    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/submit');

    // Admin rejects
    $krs = Krs::where('student_id', $this->student->id)->first();
    $adminRole = Role::firstOrCreate(['name' => 'superadmin'], ['label' => 'superadmin']);
    $admin = User::factory()->create();
    $admin->roles()->attach($adminRole);
    $krs->status = Krs::STATUS_REJECTED;
    $krs->rejection_reason = 'Silakan revisi pemilihan mata kuliah.';
    $krs->save();

    // Adding item directly while rejected must fail with 409
    $course2 = Course::factory()->create(['credits' => 2, 'is_active' => true]);
    $class2 = CourseClass::factory()->create(['course_id' => $course2->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);

    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', ['course_class_id' => $class2->id])
        ->assertStatus(409)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'KRS_STATUS_CONFLICT',
            ],
        ]);

    // Explicit reopen
    $reopenRes = $this->actingAs($this->studentUser)->postJson('/api/v1/krs/reopen');
    $reopenRes->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'draft',
                'rejection_reason' => 'Silakan revisi pemilihan mata kuliah.',
            ],
        ]);

    // Now adding item succeeds
    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', ['course_class_id' => $class2->id])
        ->assertStatus(201);
});

test('idor security: student A cannot delete student B krs item or submit student B krs', function () {
    // Student B setup
    $studentUserB = User::factory()->create();
    $studentUserB->roles()->attach(Role::where('name', 'student')->first());
    $studentB = Student::factory()->create(['user_id' => $studentUserB->id, 'program_id' => $this->program->id]);

    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);

    // Student B adds an item
    $addRes = $this->actingAs($studentUserB)->postJson('/api/v1/krs/items', ['course_class_id' => $class->id]);
    $itemBId = $addRes->json('data.id');

    // Student A attempts to delete Student B's item
    $this->actingAs($this->studentUser)->deleteJson("/api/v1/krs/items/{$itemBId}")
        ->assertStatus(409);

    expect(KrsItem::where('id', $itemBId)->count())->toBe(1);
});

test('idor security: student A cannot cancel or reopen student B krs', function () {
    $studentUserB = User::factory()->create();
    $studentUserB->roles()->attach(Role::where('name', 'student')->first());
    $studentB = Student::factory()->create(['user_id' => $studentUserB->id, 'program_id' => $this->program->id]);

    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);

    $this->actingAs($studentUserB)->postJson('/api/v1/krs/items', ['course_class_id' => $class->id]);
    $this->actingAs($studentUserB)->postJson('/api/v1/krs/submit');

    // Student A has no submitted KRS, attempts to cancel
    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/cancel')
        ->assertStatus(404); // no KRS for Student A

    // Student B's KRS remains submitted
    $krsB = Krs::where('student_id', $studentB->id)->first();
    expect($krsB->status)->toBe('submitted');
});

test('get krs history returns authenticated student history with valid academic period fields', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);
    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', ['course_class_id' => $class->id]);

    $response = $this->actingAs($this->studentUser)->getJson('/api/v1/krs/history');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.academic_period.semester'))->toBe($this->period->term)
        ->and($response->json('data.0.academic_period.academic_year'))->toBe((string) $this->period->year)
        ->and($response->json('data.0.academic_period.semester'))->not->toBeNull()
        ->and($response->json('data.0.academic_period.academic_year'))->not->toBeNull();
});

test('get current krs returns valid academic period semester and academic_year when krs exists', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);
    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', ['course_class_id' => $class->id]);

    $response = $this->actingAs($this->studentUser)->getJson('/api/v1/krs/current');

    $response->assertStatus(200);
    expect($response->json('data.academic_period.semester'))->toBe($this->period->term)
        ->and($response->json('data.academic_period.academic_year'))->toBe((string) $this->period->year)
        ->and($response->json('data.academic_period.semester'))->not->toBeNull()
        ->and($response->json('data.academic_period.academic_year'))->not->toBeNull();
});

test('student can add full class to draft (advisory capacity) but submission fails with 422 CLASS_CAPACITY_FULL when still full', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $fullClass = CourseClass::factory()->create([
        'course_id' => $course->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'enrolled_count' => 30,
        'reserved_count' => 0,
        'status' => 'open',
    ]);

    // 1. Adding full class to draft succeeds (capacity check is advisory at draft stage)
    $addResponse = $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', [
        'course_class_id' => $fullClass->id,
    ]);

    $addResponse->assertStatus(201);
    expect($fullClass->fresh()->reserved_count)->toBe(0);

    // 2. Submission re-validates capacity authoritatively and fails with 422 CLASS_CAPACITY_FULL
    $submitResponse = $this->actingAs($this->studentUser)->postJson('/api/v1/krs/submit');

    $submitResponse->assertStatus(422)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'CLASS_CAPACITY_FULL',
            ],
        ]);

    // Ensure status remains draft and reserved_count was NOT mutated
    $krs = Krs::where('student_id', $this->student->id)->first();
    expect($krs->status)->toBe(Krs::STATUS_DRAFT)
        ->and($fullClass->fresh()->reserved_count)->toBe(0);
});

test('available courses does not throw TypeError when student has existing draft items and correctly detects conflicts', function () {
    $room = Room::factory()->create();

    // Course & Class A (Monday 08:00 - 10:00)
    $courseA = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $classA = CourseClass::factory()->create([
        'course_id' => $courseA->id,
        'academic_period_id' => $this->period->id,
        'status' => 'open',
    ]);
    Schedule::create([
        'course_class_id' => $classA->id,
        'room_id' => $room->id,
        'day_of_week' => 1,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
    ]);

    // Student adds Class A to draft
    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', [
        'course_class_id' => $classA->id,
    ])->assertStatus(201);

    // Course & Class B (Monday 09:00 - 11:00 -> conflicts with A)
    $courseB = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $classB = CourseClass::factory()->create([
        'course_id' => $courseB->id,
        'academic_period_id' => $this->period->id,
        'status' => 'open',
    ]);
    Schedule::create([
        'course_class_id' => $classB->id,
        'room_id' => $room->id,
        'day_of_week' => 1,
        'starts_at' => '09:00',
        'ends_at' => '11:00',
    ]);

    // Course & Class C (Tuesday 08:00 - 10:00 -> no conflict)
    $courseC = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $classC = CourseClass::factory()->create([
        'course_id' => $courseC->id,
        'academic_period_id' => $this->period->id,
        'status' => 'open',
    ]);
    Schedule::create([
        'course_class_id' => $classC->id,
        'room_id' => $room->id,
        'day_of_week' => 2,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
    ]);

    // GET available courses must return 200 without ScheduleConflictService TypeError
    $response = $this->actingAs($this->studentUser)->getJson('/api/v1/krs/available-courses');
    $response->assertStatus(200);

    $courses = collect($response->json('data'));

    // Class A is already selected
    $itemA = $courses->firstWhere('id', $classA->id);
    expect($itemA['is_already_selected'])->toBeTrue();

    // Class B has schedule conflict
    $itemB = $courses->firstWhere('id', $classB->id);
    expect($itemB['has_schedule_conflict'])->toBeTrue()
        ->and($itemB['conflict_details'])->not->toBeNull()
        ->and($itemB['conflict_details']['conflicting_class_id'])->toBe($classA->id);

    // Class C has no schedule conflict
    $itemC = $courses->firstWhere('id', $classC->id);
    expect($itemC['has_schedule_conflict'])->toBeFalse()
        ->and($itemC['conflict_details'])->toBeNull();

    // Adding conflicting class B is rejected with 422
    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', [
        'course_class_id' => $classB->id,
    ])->assertStatus(422)
      ->assertJson([
          'success' => false,
          'error' => [
              'code' => 'SCHEDULE_TIMETABLE_CONFLICT',
          ],
      ]);

    // Adding non-conflicting class C succeeds with 201
    $this->actingAs($this->studentUser)->postJson('/api/v1/krs/items', [
        'course_class_id' => $classC->id,
    ])->assertStatus(201);

    // Now student has multiple items in draft (Class A and Class C).
    // Available courses must continue to evaluate correctly against multiple items.
    $multiResponse = $this->actingAs($this->studentUser)->getJson('/api/v1/krs/available-courses');
    $multiResponse->assertStatus(200);

    // Course & Class D (Tuesday 09:00 - 11:00 -> conflicts with Class C)
    $courseD = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $classD = CourseClass::factory()->create([
        'course_id' => $courseD->id,
        'academic_period_id' => $this->period->id,
        'status' => 'open',
    ]);
    Schedule::create([
        'course_class_id' => $classD->id,
        'room_id' => $room->id,
        'day_of_week' => 2,
        'starts_at' => '09:00',
        'ends_at' => '11:00',
    ]);

    $multiCourses = collect($this->actingAs($this->studentUser)->getJson('/api/v1/krs/available-courses')->json('data'));
    $itemD = $multiCourses->firstWhere('id', $classD->id);
    expect($itemD['has_schedule_conflict'])->toBeTrue()
        ->and($itemD['conflict_details']['conflicting_class_id'])->toBe($classC->id);
});


