<?php

namespace App\Contracts\Academic;

use App\DTOs\Academic\ValidationResult;
use App\Models\AcademicPeriod;
use App\Models\Student;

interface CreditLimitServiceInterface
{
    /**
     * Calculate the maximum allowed credits (SKS) for the student in the given period.
     *
     * @param Student $student
     * @param AcademicPeriod $period
     * @return int
     */
    public function getMaxCredits(Student $student, AcademicPeriod $period): int;

    /**
     * Evaluate whether adding candidate credits exceeds the allowed limit.
     *
     * @param int $currentCredits
     * @param int $candidateCredits
     * @param int $maxCredits
     * @return ValidationResult
     */
    public function evaluate(int $currentCredits, int $candidateCredits, int $maxCredits): ValidationResult;
}
