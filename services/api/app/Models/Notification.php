<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory, HasUuids;

    public const CATEGORY_KRS = 'krs';
    public const CATEGORY_GRADE = 'grade';
    public const CATEGORY_BILLING = 'billing';
    public const CATEGORY_DOCUMENT = 'document';
    public const CATEGORY_SYSTEM = 'system';

    public const CATEGORIES = [
        self::CATEGORY_KRS,
        self::CATEGORY_GRADE,
        self::CATEGORY_BILLING,
        self::CATEGORY_DOCUMENT,
        self::CATEGORY_SYSTEM,
    ];

    protected $fillable = [
        'user_id',
        'category',
        'type',
        'title',
        'message',
        'data',
        'action_url',
        'idempotency_key',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeRead(Builder $query): Builder
    {
        return $query->whereNotNull('read_at');
    }

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): bool
    {
        if ($this->isRead()) {
            return true;
        }

        $this->read_at = now();
        return $this->save();
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            self::CATEGORY_KRS => 'KRS & Akademik',
            self::CATEGORY_GRADE => 'Nilai',
            self::CATEGORY_BILLING => 'Pembayaran',
            self::CATEGORY_DOCUMENT => 'Dokumen',
            default => 'Sistem',
        };
    }
}
