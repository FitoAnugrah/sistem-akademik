<?php

namespace App\Services\Academic;

use App\DTOs\Academic\ValidationResult;
use App\Exceptions\ClassCapacityFullException;
use App\Models\CourseClass;

class SeatReservationService
{
    /**
     * Advisory check without side-effects (used during draft exploration).
     */
    public function checkAvailability(CourseClass $class): ValidationResult
    {
        $claimed = (int) $class->enrolled_count + (int) $class->reserved_count;
        $capacity = (int) $class->capacity;

        if ($claimed >= $capacity) {
            return ValidationResult::fail(
                code: 'CLASS_CAPACITY_FULL',
                message: "Kapasitas kelas {$class->class_code} sudah penuh ({$claimed}/{$capacity} kursi terisi/dipesan).",
                details: [
                    'course_class_id' => $class->id,
                    'class_code' => $class->class_code,
                    'capacity' => $capacity,
                    'claimed' => $claimed,
                    'remaining' => 0,
                ]
            );
        }

        return ValidationResult::pass([
            'course_class_id' => $class->id,
            'class_code' => $class->class_code,
            'capacity' => $capacity,
            'claimed' => $claimed,
            'remaining' => $capacity - $claimed,
        ]);
    }

    /**
     * Atomically lock and reserve seats for submitted class IDs in deterministic ascending ID order.
     * Prevents deadlock cycles across concurrent submission transactions.
     *
     * @param array<string> $classIds
     * @throws ClassCapacityFullException
     */
    public function lockAndReserve(array $classIds): void
    {
        if (empty($classIds)) {
            return;
        }

        // 1. Gather unique IDs and sort deterministically
        $sortedIds = array_values(array_unique($classIds));
        sort($sortedIds, SORT_STRING);

        // 2. Acquire pessimistic row locks in global sorted sequence
        $classes = CourseClass::whereIn('id', $sortedIds)
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        // 3. Validate capacity for all target classes under lock
        foreach ($classes as $class) {
            $claimed = (int) $class->enrolled_count + (int) $class->reserved_count;
            if ($claimed >= (int) $class->capacity) {
                throw new ClassCapacityFullException(
                    courseClassId: $class->id,
                    classCode: $class->class_code,
                    capacity: (int) $class->capacity,
                    claimed: $claimed
                );
            }
        }

        // 4. Increment reserved_count atomically
        foreach ($classes as $class) {
            $class->reserved_count += 1;
            $class->save();
        }
    }

    /**
     * Atomically convert reservations to confirmed enrollments upon KRS approval.
     *
     * @param array<string> $classIds
     */
    public function confirmEnrollment(array $classIds): void
    {
        if (empty($classIds)) {
            return;
        }

        $sortedIds = array_values(array_unique($classIds));
        sort($sortedIds, SORT_STRING);

        $classes = CourseClass::whereIn('id', $sortedIds)
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        foreach ($classes as $class) {
            $class->reserved_count = max(0, $class->reserved_count - 1);
            $class->enrolled_count += 1;
            $class->save();
        }
    }

    /**
     * Atomically release reservations upon KRS rejection or student cancellation.
     *
     * @param array<string> $classIds
     */
    public function releaseReservation(array $classIds): void
    {
        if (empty($classIds)) {
            return;
        }

        $sortedIds = array_values(array_unique($classIds));
        sort($sortedIds, SORT_STRING);

        $classes = CourseClass::whereIn('id', $sortedIds)
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        foreach ($classes as $class) {
            $class->reserved_count = max(0, $class->reserved_count - 1);
            $class->save();
        }
    }
}
