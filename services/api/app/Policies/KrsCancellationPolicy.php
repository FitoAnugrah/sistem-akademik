<?php

namespace App\Policies;

use App\Models\Krs;
use App\Models\User;

class KrsCancellationPolicy
{
    /**
     * Determine whether the student is authorized and eligible to cancel a submitted KRS.
     *
     * @param User $user
     * @param Krs $krs
     * @return bool
     */
    public function canCancel(User $user, Krs $krs): bool
    {
        $student = $user->student;

        if (!$student || $student->id !== $krs->student_id) {
            return false;
        }

        if ($krs->status !== Krs::STATUS_SUBMITTED) {
            return false;
        }

        $period = $krs->academicPeriod;
        if (!$period || !$period->isEligibleForKrs()) {
            return false;
        }

        return true;
    }
}
