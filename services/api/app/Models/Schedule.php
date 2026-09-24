<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Schedule extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'course_class_id',
        'room_id',
        'day_of_week',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Schedule $schedule) {
            if ($schedule->day_of_week < 1 || $schedule->day_of_week > 7) {
                throw new InvalidArgumentException('Day of week must be between 1 (Monday) and 7 (Sunday).');
            }
            if ($schedule->starts_at >= $schedule->ends_at) {
                throw new InvalidArgumentException('Schedule end time must be after start time.');
            }
        });
    }

    /**
     * The class this schedule belongs to.
     */
    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    /**
     * The room assigned for this schedule.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
