<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Grade;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Lecturer;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->period = AcademicPeriod::factory()->create(['status' => 'active']);
    $this->program = Program::factory()->create();

    // Lecturer 1 (Assigned)
    $lecturerRole = Role::firstOrCreate(['name' => 'lecturer'], ['label' => 'Lecturer']);
    $this->lecturerUser = User::factory()->create();
    $this->lecturerUser->roles()->attach($lecturerRole);
    $this->lecturer = Lecturer::factory()->create(['user_id' => $this->lecturerUser->id]);

    // Lecturer 2 (Unassigned)
    $this->otherLecturerUser = User::factory()->create();
    $this->otherLecturerUser->roles()->attach($lecturerRole);
    $this->otherLecturer = Lecturer::factory()->create(['user_id' => $this->otherLecturerUser->id]);

    // Admin
    $adminRole = Role::firstOrCreate(['name' => 'academic_admin'], ['label' => 'Academic Admin']);
    $this->adminUser = User::factory()->create();
    $this->adminUser->roles()->attach($adminRole);

    // Course & Class
    $this->course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $this->courseClass = CourseClass::factory()->create([
        'course_id' => $this->course->id,
        'academic_period_id' => $this->period->id,
        'lecturer_id' => $this->lecturer->id,
        'capacity' => 30,
        'status' => 'open',
    ]);

    // Enrolled Student (Approved KRS)
    $studentRole = Role::firstOrCreate(['name' => 'student'], ['label' => 'Student']);
    $this->studentUser = User::factory()->create();
    $this->studentUser->roles()->attach($studentRole);
    $this->student = Student::factory()->create(['user_id' => $this->studentUser->id, 'program_id' => $this->program->id]);

    $this->krs = Krs::factory()->create([
        'student_id' => $this->student->id,
        'academic_period_id' => $this->period->id,
        'status' => Krs::STATUS_APPROVED,
        'approved_at' => now(),
    ]);

    KrsItem::factory()->create([
        'krs_id' => $this->krs->id,
        'course_class_id' => $this->courseClass->id,
        'credits_snapshot' => 3,
    ]);
});

test('assigned lecturer can view enrolled students in class', function () {
    $response = $this->actingAs($this->lecturerUser)->getJson("/api/v1/lecturer/classes/{$this->courseClass->id}/grades");

    $response->assertStatus(200)
        ->assertJson(['success' => true]);

    $data = $response->json('data');
    expect($data)->toHaveCount(1)
        ->and($data[0]['student_id'])->toBe($this->student->id)
        ->and($data[0]['nim'])->toBe($this->student->nim)
        ->and($data[0]['status'])->toBe('not_entered');
});

test('assigned lecturer can save draft grades for enrolled students', function () {
    $response = $this->actingAs($this->lecturerUser)->postJson("/api/v1/lecturer/classes/{$this->courseClass->id}/grades", [
        'grades' => [
            [
                'student_id' => $this->student->id,
                'numeric_value' => 84.50,
            ],
        ],
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => ['count' => 1],
        ]);

    $grade = Grade::where('student_id', $this->student->id)->first();
    expect($grade)->not->toBeNull()
        ->and($grade->status)->toBe(Grade::STATUS_DRAFT)
        ->and($grade->numeric_value)->toBe(84.50)
        ->and($grade->letter_value)->toBe('A-')
        ->and($grade->grade_point)->toBe(3.75);
});

test('saving draft grades for non-enrolled student fails with 422 STUDENT_NOT_ENROLLED_IN_CLASS', function () {
    $nonEnrolledStudent = Student::factory()->create(['program_id' => $this->program->id]);

    $response = $this->actingAs($this->lecturerUser)->postJson("/api/v1/lecturer/classes/{$this->courseClass->id}/grades", [
        'grades' => [
            [
                'student_id' => $nonEnrolledStudent->id,
                'numeric_value' => 80.0,
            ],
        ],
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'STUDENT_NOT_ENROLLED_IN_CLASS',
            ],
        ]);
});

test('unassigned lecturer receives 403 UNAUTHORIZED_LECTURER', function () {
    $response = $this->actingAs($this->otherLecturerUser)->postJson("/api/v1/lecturer/classes/{$this->courseClass->id}/grades", [
        'grades' => [
            [
                'student_id' => $this->student->id,
                'numeric_value' => 90.0,
            ],
        ],
    ]);

    $response->assertStatus(403)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'UNAUTHORIZED_LECTURER',
            ],
        ]);
});

test('assigned lecturer can publish draft grades', function () {
    // Save draft first
    Grade::factory()->draft()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 88.0,
        'letter_value' => 'A',
        'grade_point' => 4.00,
    ]);

    $response = $this->actingAs($this->lecturerUser)->postJson("/api/v1/lecturer/classes/{$this->courseClass->id}/grades/publish");

    $response->assertStatus(200)
        ->assertJson(['success' => true]);

    $grade = Grade::where('student_id', $this->student->id)->first();
    expect($grade->status)->toBe(Grade::STATUS_PUBLISHED)
        ->and($grade->published_at)->not->toBeNull()
        ->and($grade->published_by)->toBe($this->lecturerUser->id);
});

test('publishing when no draft grades exist fails with 422 NO_GRADES_TO_PUBLISH', function () {
    $response = $this->actingAs($this->lecturerUser)->postJson("/api/v1/lecturer/classes/{$this->courseClass->id}/grades/publish");

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'NO_GRADES_TO_PUBLISH',
            ],
        ]);
});

test('academic admin can override published grade with reason', function () {
    $grade = Grade::factory()->published($this->lecturerUser)->create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 70.0,
        'letter_value' => 'B',
        'grade_point' => 3.00,
    ]);

    $response = $this->actingAs($this->adminUser)->postJson("/api/v1/admin/grades/{$grade->id}/override", [
        'numeric_value' => 85.0,
        'reason' => 'Koreksi nilai ujian akhir semester yang tertinggal.',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'letter_value' => 'A',
                'grade_point' => 4.00,
            ],
        ]);

    expect($grade->fresh()->numeric_value)->toBe(85.00)
        ->and($grade->fresh()->letter_value)->toBe('A')
        ->and($grade->fresh()->grade_point)->toBe(4.00);
});

test('non-admin users (student, lecturer) receive 403 on admin grade override endpoint', function () {
    $grade = Grade::factory()->published($this->lecturerUser)->create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 70.0,
        'letter_value' => 'B',
        'grade_point' => 3.00,
    ]);

    $this->actingAs($this->studentUser)
        ->postJson("/api/v1/admin/grades/{$grade->id}/override", [
            'numeric_value' => 85.0,
            'reason' => 'Koreksi nilai.',
        ])
        ->assertStatus(403);

    $this->actingAs($this->lecturerUser)
        ->postJson("/api/v1/admin/grades/{$grade->id}/override", [
            'numeric_value' => 85.0,
            'reason' => 'Koreksi nilai.',
        ])
        ->assertStatus(403);
});
