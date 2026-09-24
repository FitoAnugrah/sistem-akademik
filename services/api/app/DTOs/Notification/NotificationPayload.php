<?php

namespace App\DTOs\Notification;

class NotificationPayload
{
    public function __construct(
        public readonly string $category,
        public readonly string $type,
        public readonly string $title,
        public readonly string $message,
        public readonly ?array $data = null,
        public readonly ?string $actionUrl = null,
        public readonly ?string $idempotencyKey = null,
    ) {}

    public static function create(
        string $category,
        string $type,
        string $title,
        string $message,
        ?array $data = null,
        ?string $actionUrl = null,
        ?string $idempotencyKey = null,
    ): self {
        return new self(
            category: $category,
            type: $type,
            title: $title,
            message: $message,
            data: $data,
            actionUrl: $actionUrl,
            idempotencyKey: $idempotencyKey,
        );
    }
}
