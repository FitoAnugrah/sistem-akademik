<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\CoursePrerequisite;
use App\Models\Grade;
use App\Models\Program;
use App\Models\Student;
use App\Services\Academic\PrerequisiteService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->prerequisiteService = app(PrerequisiteService::class);

    $this->program = Program::factory()->create();
    $this->student = Student::factory()->create(['program_id' => $this->program->id]);

    $this->period1 = AcademicPeriod::factory()->create(['code' => '20251', 'starts_at' => now()->subMonths(6)]);
    $this->period2 = AcademicPeriod::factory()->create(['code' => '20252', 'starts_at' => now()->subMonths(1)]);

    // Course A (Prerequisite course, e.g. Dasar Pemrograman)
    $this->courseA = Course::factory()->create(['name' => 'Dasar Pemrograman', 'credits' => 3]);

    // Course B (Advanced course, e.g. Struktur Data) which requires Course A with min grade 'C'
    $this->courseB = Course::factory()->create(['name' => 'Struktur Data', 'credits' => 3]);
    CoursePrerequisite::create([
        'course_id' => $this->courseB->id,
        'prerequisite_course_id' => $this->courseA->id,
        'minimum_grade' => 'C',
    ]);
});

test('prerequisite fails when student has no published grade for required course', function () {
    $result = $this->prerequisiteService->evaluate($this->student, $this->courseB);

    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('PREREQUISITE_NOT_MET');
});

test('prerequisite fails when student published grade is below minimum threshold', function () {
    $classA = CourseClass::factory()->create([
        'course_id' => $this->courseA->id,
        'academic_period_id' => $this->period1->id,
    ]);

    // Published D (1.00 < 2.00)
    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classA->id,
        'letter_value' => 'D',
        'grade_point' => 1.00,
    ]);

    $result = $this->prerequisiteService->evaluate($this->student, $this->courseB);

    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('PREREQUISITE_NOT_MET');
});

test('prerequisite passes when student retakes course and earns a qualifying grade', function () {
    $classA1 = CourseClass::factory()->create([
        'course_id' => $this->courseA->id,
        'academic_period_id' => $this->period1->id,
    ]);
    // Attempt 1: D (1.00)
    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classA1->id,
        'letter_value' => 'D',
        'grade_point' => 1.00,
    ]);

    $classA2 = CourseClass::factory()->create([
        'course_id' => $this->courseA->id,
        'academic_period_id' => $this->period2->id,
    ]);
    // Attempt 2 (Retake): B (3.00 >= 2.00)
    Grade::factory()->published()->create([
        'student_id' => $this->student->id,
        'course_class_id' => $classA2->id,
        'letter_value' => 'B',
        'grade_point' => 3.00,
    ]);

    $result = $this->prerequisiteService->evaluate($this->student, $this->courseB);

    expect($result->isValid)->toBeTrue();
});

test('prerequisite fails when student only has a draft grade (draft does not satisfy prerequisite)', function () {
    $classA = CourseClass::factory()->create([
        'course_id'          => $this->courseA->id,
        'academic_period_id' => $this->period1->id,
    ]);

    // Draft grade — must NOT satisfy prerequisite even if numeric value is high
    Grade::factory()->draft()->create([
        'student_id'      => $this->student->id,
        'course_class_id' => $classA->id,
        'letter_value'    => 'A',
        'grade_point'     => 4.00,
    ]);

    $result = $this->prerequisiteService->evaluate($this->student, $this->courseB);

    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('PREREQUISITE_NOT_MET');
});
