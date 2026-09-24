<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Grade;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->period = AcademicPeriod::factory()->create(['status' => 'active']);
    $this->program = Program::factory()->create();
    $this->student = Student::factory()->create(['program_id' => $this->program->id]);
    $this->course = Course::factory()->create(['credits' => 3]);
    $this->courseClass = CourseClass::factory()->create([
        'course_id' => $this->course->id,
        'academic_period_id' => $this->period->id,
    ]);
});

test('valid grade can be created in draft and published states', function () {
    $grade = Grade::create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 88.50,
        'letter_value' => 'A',
        'grade_point' => 4.00,
        'status' => Grade::STATUS_DRAFT,
    ]);

    expect($grade->id)->not->toBeNull()
        ->and($grade->numeric_value)->toBe(88.50)
        ->and($grade->letter_value)->toBe('A')
        ->and($grade->grade_point)->toBe(4.00)
        ->and($grade->status)->toBe('draft')
        ->and($grade->isPublished())->toBeFalse();

    $publisher = User::factory()->create();
    $grade->update([
        'status' => Grade::STATUS_PUBLISHED,
        'published_at' => now(),
        'published_by' => $publisher->id,
    ]);

    expect($grade->fresh()->isPublished())->toBeTrue()
        ->and($grade->fresh()->published_by)->toBe($publisher->id);
});

test('duplicate grade for the same student and course class is rejected by unique constraint', function () {
    Grade::create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 80.00,
        'letter_value' => 'A-',
        'grade_point' => 3.75,
        'status' => Grade::STATUS_DRAFT,
    ]);

    expect(fn () => Grade::create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 75.00,
        'letter_value' => 'B+',
        'grade_point' => 3.50,
        'status' => Grade::STATUS_DRAFT,
    ]))->toThrow(QueryException::class);
});

test('numeric value outside 0 to 100 is rejected by validation hook', function () {
    expect(fn () => Grade::create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 105.00,
        'letter_value' => 'A',
        'grade_point' => 4.00,
        'status' => Grade::STATUS_DRAFT,
    ]))->toThrow(InvalidArgumentException::class);
});

test('grade point outside 0 to 4 is rejected by validation hook', function () {
    expect(fn () => Grade::create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 90.00,
        'letter_value' => 'A',
        'grade_point' => 4.50,
        'status' => Grade::STATUS_DRAFT,
    ]))->toThrow(InvalidArgumentException::class);
});

test('invalid status is rejected by model validation hook', function () {
    expect(fn () => Grade::create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 90.00,
        'letter_value' => 'A',
        'grade_point' => 4.00,
        'status' => 'pending',
    ]))->toThrow(InvalidArgumentException::class);
});

test('grade relationships function correctly', function () {
    $grade = Grade::create([
        'student_id' => $this->student->id,
        'course_class_id' => $this->courseClass->id,
        'numeric_value' => 77.00,
        'letter_value' => 'B+',
        'grade_point' => 3.50,
        'status' => Grade::STATUS_DRAFT,
    ]);

    expect($grade->student->id)->toBe($this->student->id)
        ->and($grade->courseClass->id)->toBe($this->courseClass->id)
        ->and($this->student->grades->first()->id)->toBe($grade->id)
        ->and($this->courseClass->grades->first()->id)->toBe($grade->id);
});
