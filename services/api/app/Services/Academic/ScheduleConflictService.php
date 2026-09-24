<?php

namespace App\Services\Academic;

use App\DTOs\Academic\ValidationResult;
use App\Models\CourseClass;
use App\Models\KrsItem;
use App\Models\Schedule;

class ScheduleConflictService
{
    protected const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * Evaluate if candidate class has timetable conflicts against student's existing selected classes.
     *
     * @param CourseClass $candidateClass
     * @param iterable<KrsItem> $existingItems
     * @return ValidationResult
     */
    public function evaluate(CourseClass $candidateClass, iterable $existingItems): ValidationResult
    {
        $candidateSchedules = $candidateClass->relationLoaded('schedules')
            ? $candidateClass->schedules
            : $candidateClass->schedules()->get();

        foreach ($existingItems as $item) {
            $existingClass = $item->courseClass;

            if (!$existingClass || $existingClass->id === $candidateClass->id) {
                continue;
            }

            $existingSchedules = $existingClass->relationLoaded('schedules')
                ? $existingClass->schedules
                : $existingClass->schedules()->get();

            foreach ($candidateSchedules as $candSchedule) {
                foreach ($existingSchedules as $existSchedule) {
                    if ((int) $candSchedule->day_of_week !== (int) $existSchedule->day_of_week) {
                        continue;
                    }

                    if ($this->intervalsOverlap($candSchedule, $existSchedule)) {
                        $dayName = self::DAY_NAMES[$candSchedule->day_of_week] ?? "Hari {$candSchedule->day_of_week}";
                        $startTime = substr($existSchedule->starts_at, 0, 5);
                        $endTime = substr($existSchedule->ends_at, 0, 5);
                        $courseName = $existingClass->course?->name ?? 'Mata Kuliah';
                        $courseCode = $existingClass->course?->code ?? '';

                        return ValidationResult::fail(
                            code: 'SCHEDULE_TIMETABLE_CONFLICT',
                            message: "Jadwal bentrok dengan {$courseName} pada hari {$dayName}, pukul {$startTime} - {$endTime}.",
                            details: [
                                'conflicting_course_id' => $existingClass->course_id,
                                'conflicting_course_code' => $courseCode,
                                'conflicting_course_name' => $courseName,
                                'conflicting_class_id' => $existingClass->id,
                                'conflicting_class_code' => $existingClass->class_code,
                                'day_of_week' => $candSchedule->day_of_week,
                                'day_name' => $dayName,
                                'starts_at' => $startTime,
                                'ends_at' => $endTime,
                            ]
                        );
                    }
                }
            }
        }

        return ValidationResult::pass();
    }

    /**
     * Interval overlap theorem: max(startA, startB) < min(endA, endB)
     * Back-to-back classes (e.g., 10:00-12:00 and 12:00-14:00) do NOT overlap.
     */
    public function intervalsOverlap(Schedule $a, Schedule $b): bool
    {
        $startA = substr($a->starts_at, 0, 5);
        $endA = substr($a->ends_at, 0, 5);
        $startB = substr($b->starts_at, 0, 5);
        $endB = substr($b->ends_at, 0, 5);

        return max($startA, $startB) < min($endA, $endB);
    }
}
