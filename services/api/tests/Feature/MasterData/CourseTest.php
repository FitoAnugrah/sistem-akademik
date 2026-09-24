<?php

use App\Models\Course;
use Illuminate\Database\QueryException;

test('course can be created with valid credits', function () {
    $course = Course::create([
        'code' => 'CS-TEST-101',
        'name' => 'Pengantar Ilmu Komputer',
        'credits' => 3,
        'description' => 'Mata kuliah dasar ilmu komputer.',
        'is_active' => true,
    ]);

    expect($course->id)->not->toBeNull()
        ->and($course->credits)->toBe(3)
        ->and($course->is_active)->toBeTrue();
});

test('course code must be unique', function () {
    Course::create([
        'code' => 'CS-UNIQUE-101',
        'name' => 'Kalkulus I',
        'credits' => 3,
        'is_active' => true,
    ]);

    expect(fn () => Course::create([
        'code' => 'CS-UNIQUE-101',
        'name' => 'Kalkulus I Duplikat',
        'credits' => 3,
        'is_active' => true,
    ]))->toThrow(QueryException::class);
});

test('course credits must be between 1 and 6', function () {
    expect(fn () => Course::create([
        'code' => 'CS-ZERO-CREDIT',
        'name' => 'Mata Kuliah Nol SKS',
        'credits' => 0,
        'is_active' => true,
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => Course::create([
        'code' => 'CS-TOO-MANY-CREDITS',
        'name' => 'Mata Kuliah 10 SKS',
        'credits' => 10,
        'is_active' => true,
    ]))->toThrow(InvalidArgumentException::class);
});
