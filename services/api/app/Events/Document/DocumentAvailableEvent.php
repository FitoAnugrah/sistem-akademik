<?php

namespace App\Events\Document;

use App\Models\Document;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DocumentAvailableEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Document $document
    ) {}
}
