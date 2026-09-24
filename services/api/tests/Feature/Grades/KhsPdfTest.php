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
    $this->period = AcademicPeriod::factory()->create(['status' => 'active', 'code' => '20251']);
    $this->program = Program::factory()->create();

    $studentRole = Role::firstOrCreate(['name' => 'student'], ['label' => 'Student']);
    $this->studentUser = User::factory()->create();
    $this->studentUser->roles()->attach($studentRole);
    $this->student = Student::factory()->create([
        'user_id' => $this->studentUser->id,
        'program_id' => $this->program->id,
    ]);

    $this->course = Course::factory()->create(['credits' => 3]);
    $this->courseClass = CourseClass::factory()->create([
        'course_id' => $this->course->id,
        'academic_period_id' => $this->period->id,
    ]);

    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 85.0,
        'letter_value' => 'A',
        'grade_point' => 4.00,
    ]);
});

test('unauthenticated request to download khs returns 401', function () {
    $this->getJson("/api/v1/grades/khs/{$this->period->id}/download")->assertStatus(401);
});

test('student can download khs as streaming pdf response', function () {
    $response = $this->actingAs($this->studentUser)->get("/api/v1/grades/khs/{$this->period->id}/download");

    $response->assertStatus(200);
    expect($response->headers->get('content-type'))->toBe('application/pdf');

    $disposition = $response->headers->get('content-disposition');
    expect($disposition)->toContain("KHS-{$this->student->nim}-{$this->period->code}.pdf");
});

test('khs pdf download is scoped to authenticated student — idor protection', function () {
    // Create a second student with their own grade
    $studentRole = \App\Models\Role::firstOrCreate(['name' => 'student'], ['label' => 'Student']);
    $otherUser = User::factory()->create();
    $otherUser->roles()->attach($studentRole);
    $otherStudent = Student::factory()->create(['user_id' => $otherUser->id, 'program_id' => $this->program->id]);

    $otherCourse = Course::factory()->create(['credits' => 3]);
    $otherClass  = CourseClass::factory()->create([
        'course_id'          => $otherCourse->id,
        'academic_period_id' => $this->period->id,
    ]);
    Grade::factory()->published()->create([
        'student_id'      => $otherStudent->id,
        'course_class_id' => $otherClass->id,
        'numeric_value'   => 90.0,
        'letter_value'    => 'A',
        'grade_point'     => 4.00,
    ]);

    // Student A (the original student) downloads using Student B's period — but gets their own data
    $response = $this->actingAs($this->studentUser)->get("/api/v1/grades/khs/{$this->period->id}/download");

    // Response must be successful and scoped to $this->student (Student A)
    $response->assertStatus(200);
    $disposition = $response->headers->get('content-disposition');

    // Disposition must include Student A's NIM, NOT Student B's NIM
    expect($disposition)->toContain($this->student->nim)
        ->and($disposition)->not->toContain($otherStudent->nim);
});
