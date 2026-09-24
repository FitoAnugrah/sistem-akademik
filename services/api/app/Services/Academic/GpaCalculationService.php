<?php

namespace App\Services\Academic;

use App\Models\AcademicPeriod;
use App\Models\Grade;
use App\Models\Student;
use Illuminate\Support\Collection;

class GpaCalculationService
{
    public function __construct(
        protected GradeScaleService $scaleService
    ) {}

    /**
     * Calculate semester GPA (IPS) for a student in a specific academic period.
     * Only published grades are included.
     *
     * @param Student $student
     * @param AcademicPeriod $period
     * @return array{
     *     academic_period_id: string,
     *     academic_period_code: string,
     *     academic_period_name: string,
     *     total_credits: int,
     *     total_passed_credits: int,
     *     total_quality_points: float,
     *     ips: float,
     *     grades: Collection<int, Grade>
     * }
     */
    public function calculateIps(Student $student, AcademicPeriod $period): array
    {
        $grades = Grade::query()
            ->published()
            ->where('student_id', $student->id)
            ->whereHas('courseClass', function ($q) use ($period) {
                $q->where('academic_period_id', $period->id);
            })
            ->with(['courseClass.course', 'courseClass.lecturer.user', 'courseClass.schedules.room'])
            ->get();

        $totalCredits = 0;
        $totalPassedCredits = 0;
        $totalQualityPoints = 0.0;

        foreach ($grades as $grade) {
            $credits = (int) ($grade->courseClass?->course?->credits ?? 0);
            $gradePoint = (float) $grade->grade_point;
            $qualityPoint = $credits * $gradePoint;

            $totalCredits += $credits;
            $totalQualityPoints += $qualityPoint;

            if ($this->scaleService->isPassing($grade->letter_value ?? 'E')) {
                $totalPassedCredits += $credits;
            }
        }

        $ips = $totalCredits > 0
            ? round($totalQualityPoints / $totalCredits, 2)
            : 0.00;

        return [
            'academic_period_id' => $period->id,
            'academic_period_code' => $period->code,
            'academic_period_name' => $period->name,
            'total_credits' => $totalCredits,
            'total_passed_credits' => $totalPassedCredits,
            'total_quality_points' => round($totalQualityPoints, 2),
            'ips' => $ips,
            'grades' => $grades,
        ];
    }

    /**
     * Calculate cumulative GPA (IPK) for a student across all academic periods.
     * Retake Policy: Uses the highest/best published grade for repeated courses.
     * All attempts remain preserved in database history.
     *
     * @param Student $student
     * @return array{
     *     ipk: float,
     *     total_credits_attempted: int,
     *     total_credits_passed: int,
     *     total_quality_points: float,
     *     semesters: array<int, array{
     *         period_id: string,
     *         period_code: string,
     *         period_name: string,
     *         credits: int,
     *         passed_credits: int,
     *         ips: float
     *     }>
     * }
     */
    public function calculateIpk(Student $student): array
    {
        $allPublishedGrades = Grade::query()
            ->published()
            ->where('student_id', $student->id)
            ->with(['courseClass.course', 'courseClass.academicPeriod'])
            ->get();

        if ($allPublishedGrades->isEmpty()) {
            return [
                'ipk' => 0.00,
                'total_credits_attempted' => 0,
                'total_credits_passed' => 0,
                'total_quality_points' => 0.00,
                'semesters' => [],
            ];
        }

        // 1. Group grades by Course ID to evaluate the retake policy (best attempt)
        /** @var array<string, Grade> $bestCourseGrades course_id => Grade */
        $bestCourseGrades = [];
        foreach ($allPublishedGrades as $grade) {
            $courseId = $grade->courseClass?->course_id;
            if (!$courseId) {
                continue;
            }

            if (!isset($bestCourseGrades[$courseId])) {
                $bestCourseGrades[$courseId] = $grade;
            } else {
                $existingGrade = $bestCourseGrades[$courseId];
                // Compare grade points: select highest attempt
                if ((float) $grade->grade_point > (float) $existingGrade->grade_point) {
                    $bestCourseGrades[$courseId] = $grade;
                }
            }
        }

        // Calculate cumulative metrics using best attempts
        $totalCreditsAttempted = 0;
        $totalCreditsPassed = 0;
        $totalQualityPoints = 0.0;

        foreach ($bestCourseGrades as $grade) {
            $credits = (int) ($grade->courseClass?->course?->credits ?? 0);
            $gradePoint = (float) $grade->grade_point;

            $totalCreditsAttempted += $credits;
            $totalQualityPoints += ($credits * $gradePoint);

            if ($this->scaleService->isPassing($grade->letter_value ?? 'E')) {
                $totalCreditsPassed += $credits;
            }
        }

        $ipk = $totalCreditsAttempted > 0
            ? round($totalQualityPoints / $totalCreditsAttempted, 2)
            : 0.00;

        // 2. Generate semester breakdown (IPS history)
        $periods = $allPublishedGrades->map(fn ($g) => $g->courseClass?->academicPeriod)
            ->filter()
            ->unique('id')
            ->sortBy('starts_at')
            ->values();

        $semesters = [];
        foreach ($periods as $period) {
            $ipsData = $this->calculateIps($student, $period);
            $semesters[] = [
                'period_id' => $period->id,
                'period_code' => $period->code,
                'period_name' => $period->name,
                'credits' => $ipsData['total_credits'],
                'passed_credits' => $ipsData['total_passed_credits'],
                'ips' => $ipsData['ips'],
            ];
        }

        return [
            'ipk' => $ipk,
            'total_credits_attempted' => $totalCreditsAttempted,
            'total_credits_passed' => $totalCreditsPassed,
            'total_quality_points' => round($totalQualityPoints, 2),
            'semesters' => $semesters,
        ];
    }
}
