<?php

namespace App\Events\Krs;

use App\Models\Krs;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KrsSubmittedEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Krs $krs
    ) {}
}
