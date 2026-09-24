<?php

namespace App\Exceptions;

use RuntimeException;

class KrsStatusConflictException extends RuntimeException
{
    public function __construct(
        public readonly string $currentStatus,
        public readonly string $attemptedAction,
        string $message = 'Status KRS telah berubah. Silakan muat ulang halaman.'
    ) {
        parent::__construct($message);
    }
}
