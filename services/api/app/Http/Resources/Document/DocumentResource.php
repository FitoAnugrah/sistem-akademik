<?php

namespace App\Http\Resources\Document;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Document
 *
 * IMPORTANT: storage_object_key and storage_scope are intentionally
 * excluded from this resource. Raw storage paths must NEVER be exposed
 * to API clients. Clients receive only document metadata and,
 * on explicit request, a time-limited signed URL.
 */
class DocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'student_id'     => $this->student_id,
            'category'       => $this->category,
            'category_label' => $this->getCategoryLabel(),
            'title'          => $this->title,
            'description'    => $this->description,
            'mime_type'      => $this->mime_type,
            'file_size_bytes' => $this->file_size_bytes,
            'file_size_label' => $this->formatFileSize($this->file_size_bytes),
            'status'         => $this->status,
            'is_private'     => $this->isPrivate(),
            'is_expired'     => $this->isExpired(),
            'issued_at'      => $this->issued_at?->toISOString(),
            'expires_at'     => $this->expires_at?->toISOString(),
            'created_at'     => $this->created_at?->toISOString(),
            'uploaded_by'    => $this->whenLoaded('uploader', function () {
                return $this->uploader ? [
                    'id'   => $this->uploader->id,
                    'name' => $this->uploader->name,
                ] : null;
            }),
            // metadata may contain domain-specific keys (academic_period_id, invoice_id, etc.)
            'metadata'       => $this->metadata,
        ];
    }

    /**
     * Format file size into a human-readable label.
     */
    private function formatFileSize(?int $bytes): ?string
    {
        if ($bytes === null) {
            return null;
        }

        if ($bytes < 1024) {
            return "{$bytes} B";
        }

        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1048576, 2) . ' MB';
    }
}
