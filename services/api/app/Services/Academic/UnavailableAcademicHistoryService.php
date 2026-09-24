<?php

namespace App\Services\Academic;

use App\Contracts\Academic\StudentAcademicHistoryInterface;

class UnavailableAcademicHistoryService implements StudentAcademicHistoryInterface
{
    /**
     * In Phase 5 production, historical grades do not exist yet (pending Phase 6).
     * Therefore, no prerequisite courses are confirmed as passed from database history.
     */
    public function hasPassedCourse(string $studentId, string $courseId, ?string $minimumGrade = null): bool
    {
        return false;
    }

    /**
     * Return empty array since historical grades have not been seeded or created.
     */
    public function getCompletedCourses(string $studentId): array
    {
        return [];
    }

    /**
     * Report false since Phase 6 has not yet implemented the grades table.
     */
    public function isHistoryAvailable(string $studentId): bool
    {
        return false;
    }
}
