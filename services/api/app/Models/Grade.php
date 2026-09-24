<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Grade extends Model
{
    use HasFactory, HasUuids;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'course_class_id',
        'numeric_value',
        'letter_value',
        'grade_point',
        'status',
        'published_at',
        'published_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numeric_value' => 'float',
            'grade_point' => 'float',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Grade $grade) {
            if (!in_array($grade->status, self::STATUSES, true)) {
                throw new InvalidArgumentException("Status nilai tidak valid: '{$grade->status}'.");
            }

            if ($grade->numeric_value !== null && ($grade->numeric_value < 0.00 || $grade->numeric_value > 100.00)) {
                throw new InvalidArgumentException("Nilai angka harus berada dalam rentang 0.00 hingga 100.00.");
            }

            if ($grade->grade_point !== null && ($grade->grade_point < 0.00 || $grade->grade_point > 4.00)) {
                throw new InvalidArgumentException("Bobot mutu nilai (grade point) harus berada dalam rentang 0.00 hingga 4.00.");
            }
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at');
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED && $this->published_at !== null;
    }
}
