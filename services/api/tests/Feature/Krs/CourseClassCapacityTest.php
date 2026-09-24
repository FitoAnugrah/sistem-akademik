<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Lecturer;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('course class defaults reserved_count and enrolled_count to zero', function () {
    $class = CourseClass::factory()->create([
        'capacity' => 40,
    ]);

    expect($class->enrolled_count)->toBe(0)
        ->and($class->reserved_count)->toBe(0)
        ->and($class->capacity)->toBe(40);
});

test('negative reserved_count is rejected by model and database constraint', function () {
    $class = CourseClass::factory()->create(['capacity' => 30]);

    // Eloquent model hook
    expect(fn () => CourseClass::factory()->create([
        'capacity' => 30,
        'reserved_count' => -1,
    ]))->toThrow(InvalidArgumentException::class);

    // Raw DB constraint
    $course = Course::factory()->create();
    $period = AcademicPeriod::factory()->create();
    $lecturer = Lecturer::factory()->create();

    expect(fn () => DB::table('course_classes')->insert([
        'id' => (string) Str::uuid(),
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'NEG-RES',
        'capacity' => 30,
        'enrolled_count' => 0,
        'reserved_count' => -1,
        'status' => 'open',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('negative enrolled_count is rejected by model and database constraint', function () {
    // Eloquent model hook
    expect(fn () => CourseClass::factory()->create([
        'capacity' => 30,
        'enrolled_count' => -2,
    ]))->toThrow(InvalidArgumentException::class);

    // Raw DB constraint
    $course = Course::factory()->create();
    $period = AcademicPeriod::factory()->create();
    $lecturer = Lecturer::factory()->create();

    expect(fn () => DB::table('course_classes')->insert([
        'id' => (string) Str::uuid(),
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'NEG-ENR',
        'capacity' => 30,
        'enrolled_count' => -1,
        'reserved_count' => 0,
        'status' => 'open',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('combined enrolled and reserved count cannot exceed class capacity', function () {
    // Exactly at capacity is permitted
    $classAtCapacity = CourseClass::factory()->create([
        'capacity' => 35,
        'enrolled_count' => 20,
        'reserved_count' => 15,
    ]);
    expect($classAtCapacity->enrolled_count + $classAtCapacity->reserved_count)->toBe(35);

    // Eloquent level: exceeding capacity rejected
    expect(fn () => CourseClass::factory()->create([
        'capacity' => 35,
        'enrolled_count' => 20,
        'reserved_count' => 16,
    ]))->toThrow(InvalidArgumentException::class);

    // Raw DB constraint
    $course = Course::factory()->create();
    $period = AcademicPeriod::factory()->create();
    $lecturer = Lecturer::factory()->create();

    expect(fn () => DB::table('course_classes')->insert([
        'id' => (string) Str::uuid(),
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'EXCEED-CAP',
        'capacity' => 30,
        'enrolled_count' => 25,
        'reserved_count' => 6,
        'status' => 'open',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
