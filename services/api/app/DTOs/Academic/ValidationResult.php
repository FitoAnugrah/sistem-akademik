<?php

namespace App\DTOs\Academic;

class ValidationResult
{
    /**
     * @param bool $isValid Whether the validation passed
     * @param string|null $code Machine-readable uppercase error code
     * @param string|null $message User-facing Indonesian message
     * @param array<string, mixed> $details Contextual structured error details
     */
    public function __construct(
        public readonly bool $isValid,
        public readonly ?string $code = null,
        public readonly ?string $message = null,
        public readonly array $details = [],
    ) {}

    public static function pass(array $details = []): self
    {
        return new self(
            isValid: true,
            code: null,
            message: null,
            details: $details
        );
    }

    public static function fail(string $code, string $message, array $details = []): self
    {
        return new self(
            isValid: false,
            code: $code,
            message: $message,
            details: $details
        );
    }

    public function isValid(): bool
    {
        return $this->isValid;
    }

    public function toArray(): array
    {
        return [
            'valid' => $this->isValid,
            'code' => $this->code,
            'message' => $this->message,
            'details' => $this->details,
        ];
    }
}
