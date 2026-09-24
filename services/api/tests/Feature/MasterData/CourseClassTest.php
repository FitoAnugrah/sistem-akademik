<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Lecturer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;

test('course class relates to course, academic period, and lecturer', function () {
    $course = Course::create([
        'code' => 'CS-CLASS-TEST',
        'name' => 'Pemrograman Web',
        'credits' => 3,
    ]);

    $period = AcademicPeriod::create([
        'code' => '20291',
        'name' => '2029/2030 Ganjil',
        'year' => 2029,
        'term' => 'ganjil',
        'starts_at' => '2029-09-01',
        'ends_at' => '2030-01-31',
        'status' => 'active',
    ]);

    $user = User::create([
        'name' => 'Dosen Web',
        'email' => 'dosen.web@academic.test',
        'password' => Hash::make('password123'),
    ]);

    $lecturer = Lecturer::create([
        'user_id' => $user->id,
        'lecturer_number' => '199001012020011001',
        'full_name' => 'Dosen Web',
    ]);

    $class = CourseClass::create([
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'IF-A',
        'capacity' => 40,
        'enrolled_count' => 0,
        'status' => 'open',
    ]);

    expect($class->course->code)->toBe('CS-CLASS-TEST')
        ->and($class->academicPeriod->code)->toBe('20291')
        ->and($class->lecturer->full_name)->toBe('Dosen Web')
        ->and($class->capacity)->toBe(40)
        ->and($class->enrolled_count)->toBe(0);
});

test('course class code is unique per course and academic period', function () {
    $course = Course::create([
        'code' => 'CS-DUP-CLASS',
        'name' => 'Kecerdasan Buatan',
        'credits' => 3,
    ]);

    $period = AcademicPeriod::create([
        'code' => '20301',
        'name' => '2030/2031 Ganjil',
        'year' => 2030,
        'term' => 'ganjil',
        'starts_at' => '2030-09-01',
        'ends_at' => '2031-01-31',
        'status' => 'active',
    ]);

    $user = User::create([
        'name' => 'Dosen AI',
        'email' => 'dosen.ai@academic.test',
        'password' => Hash::make('password123'),
    ]);

    $lecturer = Lecturer::create([
        'user_id' => $user->id,
        'lecturer_number' => 'NIDN-AI-CLASS',
        'full_name' => 'Dosen AI',
    ]);

    CourseClass::create([
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'A',
        'capacity' => 30,
        'enrolled_count' => 0,
    ]);

    expect(fn () => CourseClass::create([
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'A',
        'capacity' => 30,
        'enrolled_count' => 0,
    ]))->toThrow(QueryException::class);
});

test('course class capacity and enrolled count validation constraints', function () {
    $course = Course::create([
        'code' => 'CS-CAP-TEST',
        'name' => 'Sistem Terdistribusi',
        'credits' => 3,
    ]);

    $period = AcademicPeriod::create([
        'code' => '20311',
        'name' => '2031/2032 Ganjil',
        'year' => 2031,
        'term' => 'ganjil',
        'starts_at' => '2031-09-01',
        'ends_at' => '2032-01-31',
    ]);

    $user = User::create([
        'name' => 'Dosen Sisdis',
        'email' => 'dosen.sisdis@academic.test',
        'password' => Hash::make('password123'),
    ]);

    $lecturer = Lecturer::create([
        'user_id' => $user->id,
        'lecturer_number' => 'NIDN-SISDIS',
        'full_name' => 'Dosen Sisdis',
    ]);

    // Zero capacity rejected
    expect(fn () => CourseClass::create([
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'A',
        'capacity' => 0,
        'enrolled_count' => 0,
    ]))->toThrow(InvalidArgumentException::class);

    // Negative enrolled count rejected
    expect(fn () => CourseClass::create([
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'B',
        'capacity' => 30,
        'enrolled_count' => -1,
    ]))->toThrow(InvalidArgumentException::class);

    // Enrolled count exceeding capacity rejected
    expect(fn () => CourseClass::create([
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'C',
        'capacity' => 30,
        'enrolled_count' => 35,
    ]))->toThrow(InvalidArgumentException::class);
});
