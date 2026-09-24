<?php

use App\Models\CourseClass;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Room;
use App\Models\Schedule;
use App\Services\Academic\ScheduleConflictService;

beforeEach(function () {
    $this->conflictService = app(ScheduleConflictService::class);
    $this->room = Room::factory()->create();
});

test('classes on different days do not conflict', function () {
    $classA = CourseClass::factory()->create();
    $classB = CourseClass::factory()->create();

    // Monday 08:00 - 10:00
    Schedule::create([
        'course_class_id' => $classA->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
    ]);

    // Tuesday 08:00 - 10:00
    Schedule::create([
        'course_class_id' => $classB->id,
        'room_id' => $this->room->id,
        'day_of_week' => 2,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
    ]);

    $krs = Krs::factory()->create();
    $itemA = KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $classA->id,
        'credits_snapshot' => 3,
    ]);

    $result = $this->conflictService->evaluate($classB, [$itemA]);
    expect($result->isValid)->toBeTrue();
});

test('back to back adjacent classes do not conflict', function () {
    $classA = CourseClass::factory()->create();
    $classB = CourseClass::factory()->create();

    // Monday 08:00 - 10:00
    Schedule::create([
        'course_class_id' => $classA->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
    ]);

    // Monday 10:00 - 12:00 (Starts exactly when class A ends)
    Schedule::create([
        'course_class_id' => $classB->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'starts_at' => '10:00',
        'ends_at' => '12:00',
    ]);

    $krs = Krs::factory()->create();
    $itemA = KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $classA->id,
        'credits_snapshot' => 3,
    ]);

    $result = $this->conflictService->evaluate($classB, [$itemA]);
    expect($result->isValid)->toBeTrue();
});

test('classes with overlapping times on same day conflict', function () {
    $classA = CourseClass::factory()->create();
    $classB = CourseClass::factory()->create();

    // Monday 08:00 - 10:00
    Schedule::create([
        'course_class_id' => $classA->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
    ]);

    // Monday 09:00 - 11:00 (Overlaps between 09:00 and 10:00)
    Schedule::create([
        'course_class_id' => $classB->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'starts_at' => '09:00',
        'ends_at' => '11:00',
    ]);

    $krs = Krs::factory()->create();
    $itemA = KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $classA->id,
        'credits_snapshot' => 3,
    ]);

    $result = $this->conflictService->evaluate($classB, [$itemA]);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('SCHEDULE_TIMETABLE_CONFLICT')
        ->and($result->details['day_of_week'])->toBe(1)
        ->and($result->details['conflicting_class_id'])->toBe($classA->id);
});

test('contained class within another class time window conflicts', function () {
    $classA = CourseClass::factory()->create();
    $classB = CourseClass::factory()->create();

    // Monday 08:00 - 12:00
    Schedule::create([
        'course_class_id' => $classA->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'starts_at' => '08:00',
        'ends_at' => '12:00',
    ]);

    // Monday 09:00 - 10:00 (Completely inside Class A window)
    Schedule::create([
        'course_class_id' => $classB->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'starts_at' => '09:00',
        'ends_at' => '10:00',
    ]);

    $krs = Krs::factory()->create();
    $itemA = KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $classA->id,
        'credits_snapshot' => 3,
    ]);

    $result = $this->conflictService->evaluate($classB, [$itemA]);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('SCHEDULE_TIMETABLE_CONFLICT');
});

test('enveloping class that covers an entire existing class window conflicts', function () {
    $classA = CourseClass::factory()->create();
    $classB = CourseClass::factory()->create();

    // Monday 09:00 - 10:00
    Schedule::create([
        'course_class_id' => $classA->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'starts_at' => '09:00',
        'ends_at' => '10:00',
    ]);

    // Monday 08:00 - 12:00 (Envelops Class A window)
    Schedule::create([
        'course_class_id' => $classB->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'starts_at' => '08:00',
        'ends_at' => '12:00',
    ]);

    $krs = Krs::factory()->create();
    $itemA = KrsItem::create([
        'krs_id' => $krs->id,
        'course_class_id' => $classA->id,
        'credits_snapshot' => 3,
    ]);

    $result = $this->conflictService->evaluate($classB, [$itemA]);
    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('SCHEDULE_TIMETABLE_CONFLICT');
});
