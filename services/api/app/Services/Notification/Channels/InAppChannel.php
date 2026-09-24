<?php

namespace App\Services\Notification\Channels;

use App\Contracts\NotificationChannelInterface;
use App\DTOs\Notification\NotificationPayload;
use App\Models\Notification;
use App\Models\User;

class InAppChannel implements NotificationChannelInterface
{
    /**
     * Persist notification into the database.
     */
    public function send(User $recipient, NotificationPayload $payload): void
    {
        $attributes = [
            'category'        => $payload->category,
            'type'            => $payload->type,
            'title'           => $payload->title,
            'message'         => $payload->message,
            'data'            => $payload->data,
            'action_url'      => $payload->actionUrl,
        ];

        if ($payload->idempotencyKey !== null) {
            Notification::firstOrCreate(
                [
                    'user_id'         => $recipient->id,
                    'idempotency_key' => $payload->idempotencyKey,
                ],
                $attributes
            );
        } else {
            Notification::create(array_merge(
                ['user_id' => $recipient->id],
                $attributes
            ));
        }
    }
}
