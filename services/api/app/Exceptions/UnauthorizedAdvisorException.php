<?php

namespace App\Exceptions;

use RuntimeException;

class UnauthorizedAdvisorException extends RuntimeException
{
    public function __construct(
        public readonly string $userId,
        public readonly string $studentId,
        string $message = 'Dosen tidak terdaftar sebagai Dosen Pembimbing Akademik (DPA) untuk mahasiswa ini.',
        public readonly int $statusCode = 403,
        public readonly string $errorCode = 'UNAUTHORIZED_ADVISOR'
    ) {
        parent::__construct($message, $statusCode);
    }
}
