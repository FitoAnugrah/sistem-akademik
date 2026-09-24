<?php

namespace App\Services\Academic;

use App\Contracts\Academic\StudentAcademicHistoryInterface;
use App\DTOs\Academic\ValidationResult;
use App\Models\Course;
use App\Models\Student;

class PrerequisiteService
{
    public function __construct(
        protected StudentAcademicHistoryInterface $history
    ) {}

    /**
     * Evaluate if a student satisfies all prerequisites for the candidate course.
     */
    public function evaluate(Student $student, Course $course): ValidationResult
    {
        $prerequisites = $course->prerequisites;

        if ($prerequisites->isEmpty()) {
            return ValidationResult::pass();
        }

        $unmetPrerequisites = [];

        foreach ($prerequisites as $prerequisite) {
            $minGrade = $prerequisite->pivot->minimum_grade ?? 'C';

            if (!$this->history->isHistoryAvailable($student->id)) {
                $unmetPrerequisites[] = [
                    'prerequisite_id' => $prerequisite->id,
                    'prerequisite_code' => $prerequisite->code,
                    'prerequisite_name' => $prerequisite->name,
                    'minimum_grade' => $minGrade,
                    'reason' => 'history_unavailable',
                ];
                continue;
            }

            $passed = $this->history->hasPassedCourse($student->id, $prerequisite->id, $minGrade);

            if (!$passed) {
                $unmetPrerequisites[] = [
                    'prerequisite_id' => $prerequisite->id,
                    'prerequisite_code' => $prerequisite->code,
                    'prerequisite_name' => $prerequisite->name,
                    'minimum_grade' => $minGrade,
                    'reason' => 'grade_not_met',
                ];
            }
        }

        if (empty($unmetPrerequisites)) {
            return ValidationResult::pass();
        }

        $first = $unmetPrerequisites[0];
        $isUnavailable = ($first['reason'] ?? '') === 'history_unavailable';

        $message = $isUnavailable
            ? "Mata kuliah ini mensyaratkan kelulusan {$first['prerequisite_name']} (Nilai minimum {$first['minimum_grade']}). Riwayat nilai akademik resmi belum tersedia."
            : "Mata kuliah ini mensyaratkan kelulusan {$first['prerequisite_name']} (Nilai minimum {$first['minimum_grade']}).";

        return ValidationResult::fail(
            code: 'PREREQUISITE_NOT_MET',
            message: $message,
            details: [
                'course_id' => $course->id,
                'course_code' => $course->code,
                'course_name' => $course->name,
                'unmet_prerequisites' => $unmetPrerequisites,
            ]
        );
    }
}
