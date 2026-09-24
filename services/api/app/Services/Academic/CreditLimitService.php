<?php

namespace App\Services\Academic;

use App\Contracts\Academic\CreditLimitServiceInterface;
use App\DTOs\Academic\ValidationResult;
use App\Models\AcademicPeriod;
use App\Models\Student;

class CreditLimitService implements CreditLimitServiceInterface
{
    /**
     * Calculate the maximum allowed credits (SKS) for the student in the target period.
     * Obtains limit dynamically from the student's study program, prepared for GPA-based extension.
     */
    public function getMaxCredits(Student $student, AcademicPeriod $period): int
    {
        $program = $student->program;
        $configuredLimit = $program?->max_credits_per_term ?? 24;

        return $this->resolveTieredLimit($student, $period, (int) $configuredLimit);
    }

    /**
     * Extensible strategy hook for future GPA-tiered calculations (Phase 6).
     */
    protected function resolveTieredLimit(Student $student, AcademicPeriod $period, int $baseLimit): int
    {
        // Future Phase 6 Hook: evaluate previous IPS and scale baseLimit accordingly.
        return $baseLimit;
    }

    /**
     * Evaluate if proposed credit total remains within the allowed ceiling.
     */
    public function evaluate(int $currentCredits, int $candidateCredits, int $maxCredits): ValidationResult
    {
        $totalCredits = $currentCredits + $candidateCredits;

        if ($totalCredits > $maxCredits) {
            return ValidationResult::fail(
                code: 'CREDIT_LIMIT_EXCEEDED',
                message: "Rencana studi melebihi batas SKS maksimum ({$totalCredits}/{$maxCredits} SKS).",
                details: [
                    'current_credits' => $currentCredits,
                    'candidate_credits' => $candidateCredits,
                    'total_credits' => $totalCredits,
                    'max_credits' => $maxCredits,
                ]
            );
        }

        return ValidationResult::pass([
            'current_credits' => $currentCredits,
            'candidate_credits' => $candidateCredits,
            'total_credits' => $totalCredits,
            'max_credits' => $maxCredits,
            'remaining_credits' => $maxCredits - $totalCredits,
        ]);
    }
}
