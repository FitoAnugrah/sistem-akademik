<?php

namespace App\Services\Academic;

use App\Contracts\Academic\StudentAcademicHistoryInterface;
use App\Models\Grade;

class DatabaseAcademicHistoryService implements StudentAcademicHistoryInterface
{
    public function __construct(
        protected GradeScaleService $scaleService
    ) {}

    /**
     * Determine if the student has passed the specified course with at least the minimum grade.
     * Evaluates using the student's highest/best published attempt, consistent with the retake policy.
     */
    public function hasPassedCourse(string $studentId, string $courseId, ?string $minimumGrade = null): bool
    {
        $grades = Grade::query()
            ->published()
            ->where('student_id', $studentId)
            ->whereHas('courseClass', function ($q) use ($courseId) {
                $q->where('course_id', $courseId);
            })
            ->get();

        if ($grades->isEmpty()) {
            return false;
        }

        $bestGradePoint = (float) $grades->max('grade_point');

        if ($minimumGrade === null) {
            // Must at least be a passing grade (D / 1.00 or above)
            return $bestGradePoint >= 1.00;
        }

        $minThresholdPoint = GradeScaleService::SCALE[strtoupper(trim($minimumGrade))] ?? 2.00;

        return $bestGradePoint >= $minThresholdPoint;
    }

    /**
     * Retrieve all course completions for the student as course_id => best_letter_grade.
     *
     * @param string $studentId
     * @return array<string, string>
     */
    public function getCompletedCourses(string $studentId): array
    {
        $grades = Grade::query()
            ->published()
            ->where('student_id', $studentId)
            ->with('courseClass')
            ->get();

        /** @var array<string, Grade> $bestByCourse */
        $bestByCourse = [];

        foreach ($grades as $grade) {
            $courseId = $grade->courseClass?->course_id;
            if (!$courseId) {
                continue;
            }

            if (!isset($bestByCourse[$courseId]) || (float) $grade->grade_point > (float) $bestByCourse[$courseId]->grade_point) {
                $bestByCourse[$courseId] = $grade;
            }
        }

        $result = [];
        foreach ($bestByCourse as $courseId => $grade) {
            $result[$courseId] = $grade->letter_value ?? 'E';
        }

        return $result;
    }

    /**
     * In Phase 6, official historical database grades are active and available.
     */
    public function isHistoryAvailable(string $studentId): bool
    {
        return true;
    }
}
