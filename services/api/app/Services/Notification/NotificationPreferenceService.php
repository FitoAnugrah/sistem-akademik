<?php

namespace App\Services\Notification;

use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationPreferenceService
{
    /**
     * Determine if a user has enabled notifications for a category on a channel.
     * Defaults to true if no preference record is found.
     */
    public function isChannelEnabled(User $user, string $category, string $channel = NotificationPreference::CHANNEL_IN_APP): bool
    {
        $pref = NotificationPreference::where('user_id', $user->id)
            ->where('category', $category)
            ->where('channel', $channel)
            ->first();

        return $pref ? (bool) $pref->is_enabled : true;
    }

    /**
     * Get all category preferences for a user, defaulting unconfigured categories to true.
     */
    public function getPreferencesForUser(User $user): Collection
    {
        $categories = [
            'krs' => 'KRS & Akademik',
            'grade' => 'Nilai Perkuliahan',
            'billing' => 'Tagihan & Pembayaran',
            'document' => 'Dokumen Resmi',
        ];

        $savedPreferences = NotificationPreference::where('user_id', $user->id)
            ->where('channel', NotificationPreference::CHANNEL_IN_APP)
            ->pluck('is_enabled', 'category');

        return collect($categories)->map(function ($label, $key) use ($savedPreferences) {
            return [
                'category' => $key,
                'category_label' => $label,
                'channel' => NotificationPreference::CHANNEL_IN_APP,
                'is_enabled' => $savedPreferences->has($key) ? (bool) $savedPreferences[$key] : true,
            ];
        })->values();
    }

    /**
     * Update preference for a user.
     */
    public function setPreference(User $user, string $category, bool $isEnabled, string $channel = NotificationPreference::CHANNEL_IN_APP): NotificationPreference
    {
        return NotificationPreference::updateOrCreate(
            [
                'user_id' => $user->id,
                'category' => $category,
                'channel' => $channel,
            ],
            [
                'is_enabled' => $isEnabled,
            ]
        );
    }
}
