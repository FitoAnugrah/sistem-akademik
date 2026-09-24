<?php

namespace App\Exceptions;

use RuntimeException;

class GradeStatusConflictException extends RuntimeException
{
    public function __construct(
        public readonly string $currentStatus,
        public readonly string $attemptedAction,
        string $message = 'Status nilai telah dipublikasikan dan tidak dapat diubah tanpa prosedur revisi resmi.',
        public readonly int $statusCode = 409,
        public readonly string $errorCode = 'GRADE_STATUS_CONFLICT'
    ) {
        parent::__construct($message, $statusCode);
    }
}
