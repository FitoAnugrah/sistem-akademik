<?php

namespace App\Services\Notification;

use App\Contracts\NotificationChannelInterface;
use App\DTOs\Notification\NotificationPayload;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Services\Notification\Channels\InAppChannel;
use Illuminate\Support\Facades\Log;

class NotificationDispatcherService
{
    /** @var array<string, NotificationChannelInterface> */
    protected array $channels = [];

    public function __construct(
        protected NotificationPreferenceService $preferenceService,
        InAppChannel $inAppChannel,
    ) {
        $this->channels[NotificationPreference::CHANNEL_IN_APP] = $inAppChannel;
    }

    /**
     * Dispatch notification to a recipient across enabled channels.
     * Guaranteed failure isolation: errors are logged and never rethrown to the caller.
     */
    public function dispatch(User $recipient, NotificationPayload $payload, array $channels = [NotificationPreference::CHANNEL_IN_APP]): void
    {
        foreach ($channels as $channelName) {
            try {
                // Check user preference for this category and channel
                if (!$this->preferenceService->isChannelEnabled($recipient, $payload->category, $channelName)) {
                    Log::debug("Notification suppressed by user preference", [
                        'user_id'  => $recipient->id,
                        'category' => $payload->category,
                        'channel'  => $channelName,
                    ]);
                    continue;
                }

                $channel = $this->channels[$channelName] ?? null;
                if ($channel) {
                    $channel->send($recipient, $payload);
                }
            } catch (\Throwable $e) {
                // Failure isolation: Log error and continue; never break or rollback caller transactions
                Log::error("Notification delivery failure on channel [{$channelName}]: " . $e->getMessage(), [
                    'recipient_id' => $recipient->id,
                    'type'         => $payload->type,
                    'exception'    => $e,
                ]);
            }
        }
    }
}
