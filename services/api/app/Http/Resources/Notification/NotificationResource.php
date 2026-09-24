<?php

namespace App\Http\Resources\Notification;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Notification
 */
class NotificationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'category'       => $this->category,
            'category_label' => $this->category_label,
            'type'           => $this->type,
            'title'          => $this->title,
            'message'        => $this->message,
            'data'           => $this->data,
            'action_url'     => $this->action_url,
            'is_read'        => $this->isRead(),
            'read_at'        => $this->read_at?->toISOString(),
            'created_at'     => $this->created_at?->toISOString(),
        ];
    }
}
