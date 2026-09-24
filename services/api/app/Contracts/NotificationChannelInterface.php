<?php

namespace App\Contracts;

use App\DTOs\Notification\NotificationPayload;
use App\Models\User;

interface NotificationChannelInterface
{
    /**
     * Send a notification payload to a recipient.
     */
    public function send(User $recipient, NotificationPayload $payload): void;
}
