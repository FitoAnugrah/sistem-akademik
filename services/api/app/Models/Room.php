<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Room extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'code',
        'name',
        'building',
        'capacity',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Room $room) {
            if ($room->capacity <= 0) {
                throw new InvalidArgumentException('Room capacity must be greater than 0.');
            }
        });
    }

    /**
     * Schedules assigned to this room.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }
}
