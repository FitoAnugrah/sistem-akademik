<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class CourseClass extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'course_id',
        'academic_period_id',
        'lecturer_id',
        'class_code',
        'capacity',
        'enrolled_count',
        'reserved_count',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'enrolled_count' => 'integer',
            'reserved_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CourseClass $class) {
            if ($class->capacity <= 0) {
                throw new InvalidArgumentException('Class capacity must be greater than 0.');
            }
            if ($class->enrolled_count < 0) {
                throw new InvalidArgumentException('Enrolled count cannot be negative.');
            }
            if ($class->reserved_count < 0) {
                throw new InvalidArgumentException('Reserved count cannot be negative.');
            }
            if (($class->enrolled_count + $class->reserved_count) > $class->capacity) {
                throw new InvalidArgumentException('Combined enrolled and reserved count cannot exceed class capacity.');
            }
        });
    }

    /**
     * The course offered in this class.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * The academic period this class runs in.
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    /**
     * The instructor/lecturer assigned to this class.
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
    }

    /**
     * Schedules for this class sessions.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * KRS study plan items enrolling in this class.
     */
    public function krsItems(): HasMany
    {
        return $this->hasMany(KrsItem::class);
    }

    /**
     * Grades recorded for students in this class.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}

