<?php

namespace App\Exceptions;

use RuntimeException;

class ClassCapacityFullException extends RuntimeException
{
    public function __construct(
        public readonly string $courseClassId,
        public readonly string $classCode,
        public readonly int $capacity,
        public readonly int $claimed,
        string $message = ''
    ) {
        $msg = $message ?: "Kapasitas kelas {$classCode} sudah penuh ({$claimed}/{$capacity} kursi terisi/dipesan).";
        parent::__construct($msg);
    }
}
