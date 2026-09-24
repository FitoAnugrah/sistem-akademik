<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    /**
     * Determine whether the user can view the student profile.
     */
    public function view(User $user, Student $student): bool
    {
        return $user->id === $student->user_id || $user->hasAnyRole(['academic_admin', 'super_admin']);
    }

    /**
     * Determine whether the user can update the student profile.
     */
    public function update(User $user, Student $student): bool
    {
        return $user->id === $student->user_id;
    }
}
