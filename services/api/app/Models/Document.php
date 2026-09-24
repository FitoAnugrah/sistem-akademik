<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class Document extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'documents';

    // -------------------------------------------------------------------------
    // Category constants
    // -------------------------------------------------------------------------

    public const CATEGORY_KHS           = 'khs';
    public const CATEGORY_TRANSCRIPT    = 'transcript';
    public const CATEGORY_PAYMENT_PROOF = 'payment_proof';
    public const CATEGORY_LETTER        = 'letter';
    public const CATEGORY_OTHER         = 'other';

    public const ALLOWED_CATEGORIES = [
        self::CATEGORY_KHS,
        self::CATEGORY_TRANSCRIPT,
        self::CATEGORY_PAYMENT_PROOF,
        self::CATEGORY_LETTER,
        self::CATEGORY_OTHER,
    ];

    public const CATEGORY_LABELS = [
        self::CATEGORY_KHS           => 'Kartu Hasil Studi (KHS)',
        self::CATEGORY_TRANSCRIPT    => 'Transkrip Akademik',
        self::CATEGORY_PAYMENT_PROOF => 'Bukti Pembayaran',
        self::CATEGORY_LETTER        => 'Surat Keterangan',
        self::CATEGORY_OTHER         => 'Dokumen Lainnya',
    ];

    // -------------------------------------------------------------------------
    // Storage scope constants
    // -------------------------------------------------------------------------

    public const SCOPE_PRIVATE = 'private';
    public const SCOPE_PUBLIC  = 'public';

    public const ALLOWED_SCOPES = [
        self::SCOPE_PRIVATE,
        self::SCOPE_PUBLIC,
    ];

    // -------------------------------------------------------------------------
    // Status constants
    // -------------------------------------------------------------------------

    public const STATUS_ACTIVE   = 'active';
    public const STATUS_ARCHIVED = 'archived';

    public const ALLOWED_STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_ARCHIVED,
    ];

    // -------------------------------------------------------------------------
    // Default categories that must use the private scope
    // -------------------------------------------------------------------------

    public const PRIVATE_CATEGORIES = [
        self::CATEGORY_KHS,
        self::CATEGORY_TRANSCRIPT,
        self::CATEGORY_PAYMENT_PROOF,
        self::CATEGORY_LETTER,
    ];

    protected $fillable = [
        'student_id',
        'category',
        'storage_scope',
        'storage_object_key',
        'title',
        'description',
        'mime_type',
        'file_size_bytes',
        'status',
        'issued_at',
        'expires_at',
        'uploaded_by',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'issued_at'       => 'datetime',
            'expires_at'      => 'datetime',
            'file_size_bytes' => 'integer',
            'metadata'        => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Document $document) {
            if (!in_array($document->category, self::ALLOWED_CATEGORIES, true)) {
                throw new InvalidArgumentException(
                    "Document category '{$document->category}' tidak valid."
                );
            }

            if (!in_array($document->storage_scope, self::ALLOWED_SCOPES, true)) {
                throw new InvalidArgumentException(
                    "Document storage_scope '{$document->storage_scope}' tidak valid."
                );
            }

            if (!in_array($document->status, self::ALLOWED_STATUSES, true)) {
                throw new InvalidArgumentException(
                    "Document status '{$document->status}' tidak valid."
                );
            }

            // Enforce: SIAKAD private categories must always use private scope.
            if (in_array($document->category, self::PRIVATE_CATEGORIES, true)
                && $document->storage_scope !== self::SCOPE_PRIVATE) {
                throw new InvalidArgumentException(
                    "Document category '{$document->category}' harus menggunakan storage_scope 'private'."
                );
            }
        });
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Human-readable Indonesian category label.
     */
    public function getCategoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? ucfirst($this->category);
    }

    /**
     * Whether this document must be served via a signed/temporary URL.
     */
    public function isPrivate(): bool
    {
        return $this->storage_scope === self::SCOPE_PRIVATE;
    }

    /**
     * Whether this document can be served via a direct public URL.
     */
    public function isPublic(): bool
    {
        return $this->storage_scope === self::SCOPE_PUBLIC;
    }

    /**
     * Whether this document has expired (for documents with a defined expiry).
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Whether the given user is authorised to access this document
     * based purely on ownership (no role check — use DocumentPolicy for full logic).
     */
    public function belongsToUser(User $user): bool
    {
        $student = $this->student ?? $this->student()->first();
        return $student?->user_id === $user->id;
    }

    // -------------------------------------------------------------------------
    // Query scopes
    // -------------------------------------------------------------------------

    public function scopeForStudent($query, string $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeCategory($query, string $category)
    {
        return $query->where('category', $category);
    }
}
