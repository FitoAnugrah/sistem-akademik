<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Student extends Model
{
    use HasFactory, HasUuids;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_LEAVE = 'leave';
    public const STATUS_GRADUATED = 'graduated';
    public const STATUS_DISMISSED = 'dismissed';
    public const STATUS_INACTIVE = 'inactive';

    public const ALLOWED_STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_LEAVE,
        self::STATUS_GRADUATED,
        self::STATUS_DISMISSED,
        self::STATUS_INACTIVE,
    ];

    protected $fillable = [
        'user_id',
        'program_id',
        'nim',
        'full_name',
        'nik',
        'gender',
        'birth_date',
        'phone',
        'address',
        'photo_path',
        'entry_year',
        'current_semester',
        'academic_status',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'entry_year' => 'integer',
            'current_semester' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Student $student) {
            if (!in_array($student->academic_status, self::ALLOWED_STATUSES, true)) {
                throw new InvalidArgumentException("Status akademik '{$student->academic_status}' tidak valid.");
            }
            if ($student->current_semester <= 0) {
                throw new InvalidArgumentException('Semester mahasiswa harus lebih besar dari 0.');
            }
        });
    }

    /**
     * Scope query to only active students.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('academic_status', self::STATUS_ACTIVE);
    }

    /**
     * User account associated with this student profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Study program the student is enrolled in.
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * KRS study plans created by this student.
     */
    public function krs(): HasMany
    {
        return $this->hasMany(Krs::class);
    }

    /**
     * Academic grades earned by this student.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Invoices billed to this student.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}

