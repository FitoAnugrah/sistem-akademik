<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Grade;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->period = AcademicPeriod::factory()->create(['status' => 'active']);
    $this->program = Program::factory()->create();

    $studentRole = Role::firstOrCreate(['name' => 'student'], ['label' => 'Student']);

    // Student A
    $this->studentUserA = User::factory()->create();
    $this->studentUserA->roles()->attach($studentRole);
    $this->studentA = Student::factory()->create(['user_id' => $this->studentUserA->id, 'program_id' => $this->program->id]);

    // Student B
    $this->studentUserB = User::factory()->create();
    $this->studentUserB->roles()->attach($studentRole);
    $this->studentB = Student::factory()->create(['user_id' => $this->studentUserB->id, 'program_id' => $this->program->id]);

    // Courses & Classes
    $this->course = Course::factory()->create(['credits' => 3, 'is_active' => true]);
    $this->courseClass = CourseClass::factory()->create([
        'course_id' => $this->course->id,
        'academic_period_id' => $this->period->id,
    ]);
});

test('unauthenticated request to student grade endpoints returns 401', function () {
    $this->getJson('/api/v1/grades')->assertStatus(401);
    $this->getJson('/api/v1/grades/summary')->assertStatus(401);
});

test('user without student profile receives 404 STUDENT_NOT_FOUND', function () {
    $userWithoutStudent = User::factory()->create();
    $userWithoutStudent->roles()->attach(Role::firstOrCreate(['name' => 'student'])->id);

    $this->actingAs($userWithoutStudent)->getJson('/api/v1/grades')
        ->assertStatus(404)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'STUDENT_NOT_FOUND',
            ],
        ]);
});

test('student can view published grades and khs metrics', function () {
    Grade::factory()->published()->create([
        'student_id' => $this->studentA->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 88.0,
        'letter_value' => 'A',
        'grade_point' => 4.00,
    ]);

    $response = $this->actingAs($this->studentUserA)->getJson("/api/v1/grades?academic_period_id={$this->period->id}");

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'academic_period_id' => $this->period->id,
                'total_credits' => 3,
                'total_passed_credits' => 3,
                'ips' => 4.00,
            ],
        ]);

    expect($response->json('data.grades'))->toHaveCount(1)
        ->and($response->json('data.grades.0.letter_value'))->toBe('A')
        ->and((float) $response->json('data.grades.0.grade_point'))->toEqual(4.00);
});

test('draft grades are strictly hidden from student khs view', function () {
    // Draft grade for Student A
    Grade::factory()->draft()->create([
        'student_id' => $this->studentA->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 90.0,
        'letter_value' => 'A',
        'grade_point' => 4.00,
    ]);

    $response = $this->actingAs($this->studentUserA)->getJson("/api/v1/grades?academic_period_id={$this->period->id}");

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'total_credits' => 0,
                'ips' => 0.00,
            ],
        ]);

    // Grades array must be completely empty for draft
    expect($response->json('data.grades'))->toBeEmpty();
});

test('idor isolation: student A cannot see student B grades', function () {
    // Student B has a published grade
    Grade::factory()->published()->create([
        'student_id' => $this->studentB->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 85.0,
        'letter_value' => 'A',
        'grade_point' => 4.00,
    ]);

    // Student A has no grades
    $response = $this->actingAs($this->studentUserA)->getJson("/api/v1/grades?academic_period_id={$this->period->id}");

    $response->assertStatus(200);
    expect($response->json('data.grades'))->toBeEmpty()
        ->and($response->json('data.total_credits'))->toBe(0);
});

test('student can view cumulative academic summary', function () {
    Grade::factory()->published()->create([
        'student_id' => $this->studentA->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 78.0,
        'letter_value' => 'B+',
        'grade_point' => 3.50,
    ]);

    $response = $this->actingAs($this->studentUserA)->getJson('/api/v1/grades/summary');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'ipk' => 3.50,
                'total_credits_attempted' => 3,
                'total_credits_passed' => 3,
            ],
        ]);

    expect($response->json('data.semesters'))->toHaveCount(1);
});

test('published grade json shape matches frontend GradeItem contract', function () {
    Grade::factory()->published()->create([
        'student_id' => $this->studentA->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 88.0,
        'letter_value' => 'A',
        'grade_point' => 4.00,
    ]);

    $response = $this->actingAs($this->studentUserA)->getJson("/api/v1/grades?academic_period_id={$this->period->id}");

    $response->assertStatus(200);

    $grade = $response->json('data.grades.0');
    expect($grade)->not->toBeNull()
        ->and($grade['course']['id'])->toBe($this->course->id)
        ->and($grade['course']['code'])->toBe($this->course->code)
        ->and($grade['course']['name'])->toBe($this->course->name)
        ->and($grade['course']['credits'])->toBe(3)
        ->and($grade['course_class']['id'])->toBe($this->courseClass->id)
        ->and($grade['course_class']['class_code'])->toBe($this->courseClass->class_code)
        ->and((float) $grade['numeric_value'])->toEqual(88.0)
        ->and($grade['letter_value'])->toBe('A')
        ->and((float) $grade['grade_point'])->toEqual(4.0);
});
