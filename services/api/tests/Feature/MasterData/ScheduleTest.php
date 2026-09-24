<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Lecturer;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('schedule relates to course class and room', function () {
    $course = Course::create([
        'code' => 'CS-SCH-1',
        'name' => 'Pemrograman Bergerak',
        'credits' => 3,
    ]);

    $period = AcademicPeriod::create([
        'code' => '20321',
        'name' => '2032/2033 Ganjil',
        'year' => 2032,
        'term' => 'ganjil',
        'starts_at' => '2032-09-01',
        'ends_at' => '2033-01-31',
    ]);

    $user = User::create([
        'name' => 'Dosen Mobile',
        'email' => 'dosen.mobile@academic.test',
        'password' => Hash::make('password123'),
    ]);

    $lecturer = Lecturer::create([
        'user_id' => $user->id,
        'lecturer_number' => 'NIDN-MOBILE',
        'full_name' => 'Dosen Mobile',
    ]);

    $class = CourseClass::create([
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'A',
        'capacity' => 30,
        'enrolled_count' => 0,
    ]);

    $room = Room::create([
        'code' => 'LAB-MOB-1',
        'name' => 'Lab Mobile',
        'building' => 'Gedung Lab',
        'capacity' => 35,
    ]);

    $schedule = Schedule::create([
        'course_class_id' => $class->id,
        'room_id' => $room->id,
        'day_of_week' => 1,
        'starts_at' => '08:00:00',
        'ends_at' => '10:30:00',
    ]);

    expect($schedule->courseClass->class_code)->toBe('A')
        ->and($schedule->room->code)->toBe('LAB-MOB-1')
        ->and($schedule->day_of_week)->toBe(1);
});

test('schedule validates day of week between 1 and 7', function () {
    $course = Course::create([
        'code' => 'CS-SCH-2',
        'name' => 'Pemrograman Game',
        'credits' => 3,
    ]);

    $period = AcademicPeriod::create([
        'code' => '20331',
        'name' => '2033/2034 Ganjil',
        'year' => 2033,
        'term' => 'ganjil',
        'starts_at' => '2033-09-01',
        'ends_at' => '2034-01-31',
    ]);

    $user = User::create([
        'name' => 'Dosen Game',
        'email' => 'dosen.game@academic.test',
        'password' => Hash::make('password123'),
    ]);

    $lecturer = Lecturer::create([
        'user_id' => $user->id,
        'lecturer_number' => 'NIDN-GAME',
        'full_name' => 'Dosen Game',
    ]);

    $class = CourseClass::create([
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'A',
        'capacity' => 30,
    ]);

    $room = Room::create([
        'code' => 'LAB-GAME',
        'name' => 'Lab Game',
        'building' => 'Gedung Lab',
        'capacity' => 35,
    ]);

    expect(fn () => Schedule::create([
        'course_class_id' => $class->id,
        'room_id' => $room->id,
        'day_of_week' => 0, // Invalid: below 1
        'starts_at' => '08:00:00',
        'ends_at' => '10:00:00',
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => Schedule::create([
        'course_class_id' => $class->id,
        'room_id' => $room->id,
        'day_of_week' => 8, // Invalid: above 7
        'starts_at' => '08:00:00',
        'ends_at' => '10:00:00',
    ]))->toThrow(InvalidArgumentException::class);
});

test('schedule rejects end time not after start time', function () {
    $course = Course::create([
        'code' => 'CS-SCH-3',
        'name' => 'Kriptografi',
        'credits' => 3,
    ]);

    $period = AcademicPeriod::create([
        'code' => '20341',
        'name' => '2034/2035 Ganjil',
        'year' => 2034,
        'term' => 'ganjil',
        'starts_at' => '2034-09-01',
        'ends_at' => '2035-01-31',
    ]);

    $user = User::create([
        'name' => 'Dosen Kripto',
        'email' => 'dosen.kripto@academic.test',
        'password' => Hash::make('password123'),
    ]);

    $lecturer = Lecturer::create([
        'user_id' => $user->id,
        'lecturer_number' => 'NIDN-KRIPTO',
        'full_name' => 'Dosen Kripto',
    ]);

    $class = CourseClass::create([
        'course_id' => $course->id,
        'academic_period_id' => $period->id,
        'lecturer_id' => $lecturer->id,
        'class_code' => 'A',
        'capacity' => 30,
    ]);

    $room = Room::create([
        'code' => 'RK-KRIPTO',
        'name' => 'Ruang Kripto',
        'building' => 'Gedung C',
        'capacity' => 30,
    ]);

    // Same start and end time
    expect(fn () => Schedule::create([
        'course_class_id' => $class->id,
        'room_id' => $room->id,
        'day_of_week' => 1,
        'starts_at' => '10:00:00',
        'ends_at' => '10:00:00',
    ]))->toThrow(InvalidArgumentException::class);

    // End time before start time
    expect(fn () => Schedule::create([
        'course_class_id' => $class->id,
        'room_id' => $room->id,
        'day_of_week' => 1,
        'starts_at' => '12:00:00',
        'ends_at' => '10:00:00',
    ]))->toThrow(InvalidArgumentException::class);
});
