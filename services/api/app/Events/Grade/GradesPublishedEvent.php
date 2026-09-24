<?php

namespace App\Events\Grade;

use App\Models\CourseClass;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class GradesPublishedEvent
{
    use Dispatchable, SerializesModels;

    /**
     * @param Collection<int, string> $studentUserIds List of user IDs of enrolled students whose grades were published
     */
    public function __construct(
        public readonly CourseClass $courseClass,
        public readonly Collection $studentUserIds
    ) {}
}
