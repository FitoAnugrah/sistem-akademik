<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use InvalidArgumentException;

class CoursePrerequisite extends Pivot
{
    use HasFactory;

    protected $table = 'course_prerequisites';

    public $incrementing = false;

    protected $fillable = [
        'course_id',
        'prerequisite_course_id',
        'minimum_grade',
    ];

    protected static function booted(): void
    {
        static::saving(function (CoursePrerequisite $pivot) {
            if ($pivot->course_id === $pivot->prerequisite_course_id) {
                throw new InvalidArgumentException('A course cannot be its own prerequisite.');
            }
        });
    }

    /**
     * The main course that has the prerequisite.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * The required prerequisite course.
     */
    public function prerequisiteCourse(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'prerequisite_course_id');
    }
}
