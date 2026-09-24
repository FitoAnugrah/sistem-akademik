<?php

use App\Models\Course;
use App\Models\CoursePrerequisite;
use Illuminate\Database\QueryException;

test('course prerequisites relationships work bidirectionally', function () {
    $alpro = Course::create([
        'code' => 'CS-ALPRO-TEST',
        'name' => 'Algoritma Pemrograman Dasar',
        'credits' => 4,
        'is_active' => true,
    ]);

    $strukdat = Course::create([
        'code' => 'CS-STRUKDAT-TEST',
        'name' => 'Struktur Data Lanjut',
        'credits' => 3,
        'is_active' => true,
    ]);

    CoursePrerequisite::create([
        'course_id' => $strukdat->id,
        'prerequisite_course_id' => $alpro->id,
        'minimum_grade' => 'C',
    ]);

    // Test prerequisites() on child course
    expect($strukdat->prerequisites)->toHaveCount(1)
        ->and($strukdat->prerequisites->first()->code)->toBe('CS-ALPRO-TEST')
        ->and($strukdat->prerequisites->first()->pivot->minimum_grade)->toBe('C');

    // Test prerequisiteFor() on parent prerequisite course
    expect($alpro->prerequisiteFor)->toHaveCount(1)
        ->and($alpro->prerequisiteFor->first()->code)->toBe('CS-STRUKDAT-TEST');
});

test('duplicate course prerequisite relationship is rejected', function () {
    $c1 = Course::create([
        'code' => 'CS-C1',
        'name' => 'Course 1',
        'credits' => 3,
    ]);

    $c2 = Course::create([
        'code' => 'CS-C2',
        'name' => 'Course 2',
        'credits' => 3,
    ]);

    CoursePrerequisite::create([
        'course_id' => $c2->id,
        'prerequisite_course_id' => $c1->id,
        'minimum_grade' => 'C',
    ]);

    expect(fn () => CoursePrerequisite::create([
        'course_id' => $c2->id,
        'prerequisite_course_id' => $c1->id,
        'minimum_grade' => 'B',
    ]))->toThrow(QueryException::class);
});

test('course cannot be its own prerequisite', function () {
    $c = Course::create([
        'code' => 'CS-SELF',
        'name' => 'Course Self',
        'credits' => 3,
    ]);

    expect(fn () => CoursePrerequisite::create([
        'course_id' => $c->id,
        'prerequisite_course_id' => $c->id,
        'minimum_grade' => 'C',
    ]))->toThrow(InvalidArgumentException::class);
});
