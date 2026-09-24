<?php

namespace App\Exceptions;

use RuntimeException;

class UnauthorizedLecturerException extends RuntimeException
{
    public function __construct(
        public readonly string $userId,
        public readonly string $courseClassId,
        string $message = 'Anda tidak memiliki wewenang untuk menginput atau mengubah nilai pada kelas ini.',
        public readonly int $statusCode = 403,
        public readonly string $errorCode = 'UNAUTHORIZED_LECTURER'
    ) {
        parent::__construct($message, $statusCode);
    }
}
