<?php

namespace App\Http\Resources\Notification;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationPreferenceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'category'       => $this['category'],
            'category_label' => $this['category_label'],
            'channel'        => $this['channel'],
            'is_enabled'     => (bool) $this['is_enabled'],
        ];
    }
}
