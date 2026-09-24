<?php

namespace App\Exceptions;

use App\DTOs\Academic\ValidationResult;
use RuntimeException;

class KrsValidationException extends RuntimeException
{
    public function __construct(
        public readonly ValidationResult $result,
        int $statusCode = 422
    ) {
        parent::__construct($result->message ?? 'Validasi KRS gagal.');
    }
}
