<?php

namespace App\Contracts\Academic;

interface AdvisorResolutionInterface
{
    /**
     * Determine if the given lecturer/user is the assigned academic advisor (DPA) for the student.
     *
     * @param string $userId
     * @param string $studentId
     * @return bool
     */
    public function isAdvisorForStudent(string $userId, string $studentId): bool;
}
