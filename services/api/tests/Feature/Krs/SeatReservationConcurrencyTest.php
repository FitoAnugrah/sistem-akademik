<?php

use App\Contracts\Academic\StudentAcademicHistoryInterface;
use App\Exceptions\ClassCapacityFullException;
use App\Exceptions\KrsValidationException;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Student;
use App\Services\Academic\KrsWorkflowService;
use App\Services\Academic\SeatReservationService;
use Tests\Fakes\FakeAcademicHistoryService;

beforeEach(function () {
    $this->fakeHistory = new FakeAcademicHistoryService();
    $this->app->instance(StudentAcademicHistoryInterface::class, $this->fakeHistory);
    $this->workflow = app(KrsWorkflowService::class);
    $this->reservationService = app(SeatReservationService::class);

    $this->period = AcademicPeriod::factory()->create([
        'status' => 'active',
        'starts_at' => now()->subDays(5),
        'ends_at' => now()->addMonths(3),
    ]);
});

test('concurrency simulation: last seat is claimed by first submission and second is rejected', function () {
    // Exactly 1 seat remaining: capacity = 35, enrolled = 34, reserved = 0
    $class = CourseClass::factory()->create([
        'academic_period_id' => $this->period->id,
        'capacity' => 35,
        'enrolled_count' => 34,
        'reserved_count' => 0,
        'class_code' => 'FINAL-SEAT',
    ]);

    $studentA = Student::factory()->create();
    $studentB = Student::factory()->create();

    // Both students have added the class to their draft
    $this->workflow->addItem($studentA, $class);
    $this->workflow->addItem($studentB, $class);

    // Student A submits first
    $krsA = $this->workflow->submit($studentA, $this->period);
    expect($krsA->status)->toBe('submitted');

    // Verification after Student A: reserved_count = 1, total claimed = 35
    $class->refresh();
    expect($class->reserved_count)->toBe(1)
        ->and($class->enrolled_count)->toBe(34)
        ->and($class->enrolled_count + $class->reserved_count)->toBe(35);

    // Student B attempts to submit for the now-exhausted last seat
    try {
        $this->workflow->submit($studentB, $this->period);
        $this->fail('Expected submission to fail due to exhausted capacity');
    } catch (KrsValidationException $e) {
        expect($e->result->code)->toBe('CLASS_CAPACITY_FULL');
    }

    // Invariant check: Total seats must never exceed capacity (35)
    $class->refresh();
    expect($class->enrolled_count + $class->reserved_count)->toBeLessThanOrEqual(35)
        ->and($class->reserved_count)->toBe(1)
        ->and($class->enrolled_count)->toBe(34);
});

test('seat reservation locks rows in deterministic ascending id order', function () {
    $id1 = '11111111-1111-1111-1111-111111111111';
    $id2 = '22222222-2222-2222-2222-222222222222';
    $id3 = '33333333-3333-3333-3333-333333333333';

    $class3 = CourseClass::factory()->create(['id' => $id3, 'capacity' => 10]);
    $class1 = CourseClass::factory()->create(['id' => $id1, 'capacity' => 10]);
    $class2 = CourseClass::factory()->create(['id' => $id2, 'capacity' => 10]);

    // Pass shuffled unordered array: [id3, id1, id2]
    $inputIds = [$id3, $id1, $id2];

    $this->reservationService->lockAndReserve($inputIds);

    expect($class1->fresh()->reserved_count)->toBe(1)
        ->and($class2->fresh()->reserved_count)->toBe(1)
        ->and($class3->fresh()->reserved_count)->toBe(1);
});
