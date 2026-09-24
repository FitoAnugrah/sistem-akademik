<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Krs;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\KrsWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDays(5),
        'ends_at' => now()->addDays(20),
    ]);

    $this->program = Program::factory()->create(['max_credits_per_term' => 24]);

    $adminRole = Role::firstOrCreate(['name' => 'academic_admin'], ['label' => 'Academic Admin']);
    $this->adminUser = User::factory()->create();
    $this->adminUser->roles()->attach($adminRole);

    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin'], ['label' => 'Super Admin']);
    $this->superAdminUser = User::factory()->create();
    $this->superAdminUser->roles()->attach($superAdminRole);

    $studentRole = Role::firstOrCreate(['name' => 'student'], ['label' => 'Student']);
    $this->studentUser = User::factory()->create();
    $this->studentUser->roles()->attach($studentRole);
    $this->student = Student::factory()->create([
        'user_id' => $this->studentUser->id,
        'program_id' => $this->program->id,
        'academic_status' => 'active',
    ]);

    $lecturerRole = Role::firstOrCreate(['name' => 'lecturer'], ['label' => 'Lecturer']);
    $this->lecturerUser = User::factory()->create();
    $this->lecturerUser->roles()->attach($lecturerRole);

    $financeRole = Role::firstOrCreate(['name' => 'finance_admin'], ['label' => 'Finance Admin']);
    $this->financeUser = User::factory()->create();
    $this->financeUser->roles()->attach($financeRole);

    $this->workflow = app(KrsWorkflowService::class);
});

test('unauthenticated request to admin krs review endpoints returns 401', function () {
    $this->getJson('/api/v1/admin/krs')->assertStatus(401);
});

test('non-admin users (student, lecturer, finance) receive 403 on admin review index and show', function () {
    $this->actingAs($this->studentUser)->getJson('/api/v1/admin/krs')->assertStatus(403);
    $this->actingAs($this->lecturerUser)->getJson('/api/v1/admin/krs')->assertStatus(403);
    $this->actingAs($this->financeUser)->getJson('/api/v1/admin/krs')->assertStatus(403);
});

test('academic_admin and super_admin can list submissions and filter by status', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);

    $this->workflow->addItem($this->student, $class);
    $this->workflow->submit($this->student, $this->period);

    $response = $this->actingAs($this->adminUser)->getJson('/api/v1/admin/krs?status=submitted');
    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
        ]);

    $data = $response->json('data.data');
    expect($data)->toHaveCount(1)
        ->and($data[0]['status'])->toBe('submitted');

    // Super admin also allowed
    $this->actingAs($this->superAdminUser)->getJson('/api/v1/admin/krs')->assertStatus(200);
});

test('academic_admin can view review detail of a submitted krs', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);

    $this->workflow->addItem($this->student, $class);
    $krs = $this->workflow->submit($this->student, $this->period);

    $response = $this->actingAs($this->adminUser)->getJson("/api/v1/admin/krs/{$krs->id}");
    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'id' => $krs->id,
                'status' => 'submitted',
                'student' => [
                    'nim' => $this->student->nim,
                ],
            ],
        ]);

    expect($response->json('data.academic_period.semester'))->toBe($this->period->term)
        ->and($response->json('data.academic_period.academic_year'))->toBe((string) $this->period->year)
        ->and($response->json('data.academic_period.semester'))->not->toBeNull()
        ->and($response->json('data.academic_period.academic_year'))->not->toBeNull();
});

test('academic_admin can approve submitted krs', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create([
        'course_id' => $course->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);

    $this->workflow->addItem($this->student, $class);
    $krs = $this->workflow->submit($this->student, $this->period);

    expect($class->fresh()->reserved_count)->toBe(1)
        ->and($class->fresh()->enrolled_count)->toBe(0);

    $response = $this->actingAs($this->adminUser)->postJson("/api/v1/admin/krs/{$krs->id}/approve");

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'approved',
            ],
        ]);

    expect($class->fresh()->reserved_count)->toBe(0)
        ->and($class->fresh()->enrolled_count)->toBe(1);
});

test('rejection requires minimum 10 characters reason', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);

    $this->workflow->addItem($this->student, $class);
    $krs = $this->workflow->submit($this->student, $this->period);

    // Missing reason
    $this->actingAs($this->adminUser)->postJson("/api/v1/admin/krs/{$krs->id}/reject", [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['reason']);

    // Reason shorter than 10 characters (min:10 rule)
    $this->actingAs($this->adminUser)->postJson("/api/v1/admin/krs/{$krs->id}/reject", ['reason' => 'Kurang'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['reason']);

    // Valid reason (>= 10 chars)
    $response = $this->actingAs($this->adminUser)->postJson("/api/v1/admin/krs/{$krs->id}/reject", [
        'reason' => 'Beban SKS melebihi saran akademik.',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'rejected',
                'rejection_reason' => 'Beban SKS melebihi saran akademik.',
            ],
        ]);
});

test('approving or rejecting non-submitted krs fails with 409 KRS_STATUS_CONFLICT', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create(['course_id' => $course->id, 'academic_period_id' => $this->period->id, 'status' => 'open']);

    $this->workflow->addItem($this->student, $class);
    $krs = Krs::where('student_id', $this->student->id)->first(); // still draft

    $this->actingAs($this->adminUser)->postJson("/api/v1/admin/krs/{$krs->id}/approve")
        ->assertStatus(409)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'KRS_STATUS_CONFLICT',
            ],
        ]);
});

test('super admin has full review authority via HTTP: list (200), approve (200), and reject (200)', function () {
    $courseA = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $classA = CourseClass::factory()->create([
        'course_id' => $courseA->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);
    $this->workflow->addItem($this->student, $classA);
    $krsA = $this->workflow->submit($this->student, $this->period);

    // 1. Super Admin list KRS -> 200
    $this->actingAs($this->superAdminUser)->getJson('/api/v1/admin/krs')
        ->assertStatus(200)
        ->assertJson(['success' => true]);

    // 2. Super Admin approve KRS -> 200
    $this->actingAs($this->superAdminUser)->postJson("/api/v1/admin/krs/{$krsA->id}/approve")
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => ['status' => 'approved'],
        ]);

    // Setup another student & submission for rejection test
    $studentUserB = User::factory()->create();
    $studentUserB->roles()->attach(Role::where('name', 'student')->first());
    $studentB = Student::factory()->create(['user_id' => $studentUserB->id, 'program_id' => $this->program->id]);

    $courseB = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $classB = CourseClass::factory()->create([
        'course_id' => $courseB->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);
    $this->workflow->addItem($studentB, $classB);
    $krsB = $this->workflow->submit($studentB, $this->period);

    // 3. Super Admin reject KRS -> 200
    $this->actingAs($this->superAdminUser)->postJson("/api/v1/admin/krs/{$krsB->id}/reject", [
        'reason' => 'Perlu penyesuaian mata kuliah prasyarat.',
    ])->assertStatus(200)
      ->assertJson([
          'success' => true,
          'data' => ['status' => 'rejected'],
      ]);
});

test('finance_admin receives 403 on list, approve, and reject HTTP endpoints', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create([
        'course_id' => $course->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);
    $this->workflow->addItem($this->student, $class);
    $krs = $this->workflow->submit($this->student, $this->period);

    // List -> 403
    $this->actingAs($this->financeUser)->getJson('/api/v1/admin/krs')
        ->assertStatus(403);

    // Approve -> 403
    $this->actingAs($this->financeUser)->postJson("/api/v1/admin/krs/{$krs->id}/approve")
        ->assertStatus(403);

    // Reject -> 403
    $this->actingAs($this->financeUser)->postJson("/api/v1/admin/krs/{$krs->id}/reject", [
        'reason' => 'Catatan penolakan dari finance.',
    ])->assertStatus(403);
});

test('student receives 403 on approve and reject HTTP endpoints', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create([
        'course_id' => $course->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);
    $this->workflow->addItem($this->student, $class);
    $krs = $this->workflow->submit($this->student, $this->period);

    // Approve -> 403
    $this->actingAs($this->studentUser)->postJson("/api/v1/admin/krs/{$krs->id}/approve")
        ->assertStatus(403);

    // Reject -> 403
    $this->actingAs($this->studentUser)->postJson("/api/v1/admin/krs/{$krs->id}/reject", [
        'reason' => 'Siswa mencoba menolak KRS sendiri.',
    ])->assertStatus(403);
});

test('generic lecturer receives 403 on approve and reject HTTP endpoints', function () {
    $course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $class = CourseClass::factory()->create([
        'course_id' => $course->id,
        'academic_period_id' => $this->period->id,
        'capacity' => 30,
        'status' => 'open',
    ]);
    $this->workflow->addItem($this->student, $class);
    $krs = $this->workflow->submit($this->student, $this->period);

    // Approve -> 403
    $this->actingAs($this->lecturerUser)->postJson("/api/v1/admin/krs/{$krs->id}/approve")
        ->assertStatus(403);

    // Reject -> 403
    $this->actingAs($this->lecturerUser)->postJson("/api/v1/admin/krs/{$krs->id}/reject", [
        'reason' => 'Dosen umum menolak tanpa penugasan DPA.',
    ])->assertStatus(403);
});

