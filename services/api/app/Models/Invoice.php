<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Invoice extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'invoices';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ISSUED = 'issued';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_PAID = 'paid';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_CANCELLED = 'cancelled';

    public const ALLOWED_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ISSUED,
        self::STATUS_PARTIALLY_PAID,
        self::STATUS_PAID,
        self::STATUS_OVERDUE,
        self::STATUS_CANCELLED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_ISSUED => 'Belum Dibayar',
        self::STATUS_PARTIALLY_PAID => 'Dibayar Sebagian',
        self::STATUS_PAID => 'Lunas',
        self::STATUS_OVERDUE => 'Jatuh Tempo',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $fillable = [
        'student_id',
        'invoice_number',
        'academic_period_id',
        'issued_at',
        'due_at',
        'status',
        'subtotal',
        'discount',
        'total',
        'paid_total',
        'currency',
        'notes',
        'paid_at',
        'cancelled_at',
        'cancellation_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Invoice $invoice) {
            if (!in_array($invoice->status, self::ALLOWED_STATUSES, true)) {
                throw new InvalidArgumentException("Status invoice '{$invoice->status}' tidak valid.");
            }
        });
    }

    /**
     * Relationship: The student to whom this invoice is billed.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Relationship: Academic period for this invoice.
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    /**
     * Relationship: Items of this invoice.
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Relationship: User (e.g. Finance Admin) who created the invoice.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Accessor: remaining unpaid balance.
     */
    public function getRemainingBalanceAttribute(): float
    {
        return max(0.00, round((float) $this->total - (float) $this->paid_total, 2));
    }

    /**
     * Check if invoice is overdue.
     */
    public function isOverdue(): bool
    {
        if (in_array($this->status, [self::STATUS_PAID, self::STATUS_CANCELLED, self::STATUS_DRAFT], true)) {
            return false;
        }

        return $this->due_at !== null && $this->due_at->isPast();
    }

    /**
     * Check if invoice is payable.
     */
    public function isPayable(): bool
    {
        return in_array($this->status, [self::STATUS_ISSUED, self::STATUS_PARTIALLY_PAID, self::STATUS_OVERDUE], true)
            && $this->remaining_balance > 0;
    }

    /**
     * Human readable Indonesian status label.
     */
    public function getStatusLabel(): string
    {
        // If issued/partially_paid but past due date, display as Jatuh Tempo
        if ($this->isOverdue() && $this->status !== self::STATUS_OVERDUE) {
            return self::STATUS_LABELS[self::STATUS_OVERDUE];
        }

        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Scope: filter by student.
     */
    public function scopeForStudent($query, string $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    /**
     * Scope: invoices visible to student (excludes drafts).
     */
    public function scopeVisibleToStudent($query)
    {
        return $query->where('status', '!=', self::STATUS_DRAFT);
    }

    /**
     * Scope: filter by status.
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope: filter by academic period.
     */
    public function scopeAcademicPeriod($query, ?string $periodId)
    {
        if ($periodId) {
            return $query->where('academic_period_id', $periodId);
        }

        return $query;
    }
}
