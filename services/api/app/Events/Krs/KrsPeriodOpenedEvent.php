<?php

namespace App\Events\Krs;

use App\Models\AcademicPeriod;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KrsPeriodOpenedEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly AcademicPeriod $period
    ) {}
}
