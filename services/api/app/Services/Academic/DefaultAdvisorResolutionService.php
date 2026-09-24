<?php

namespace App\Services\Academic;

use App\Contracts\Academic\AdvisorResolutionInterface;

class DefaultAdvisorResolutionService implements AdvisorResolutionInterface
{
    /**
     * In Phase 5, before formal student-advisor assignment schema is introduced by campus policy,
     * generic lecturers cannot approve arbitrary student KRS.
     */
    public function isAdvisorForStudent(string $userId, string $studentId): bool
    {
        return false;
    }
}
