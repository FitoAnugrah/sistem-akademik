<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class KrsItem extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'krs_items';

    protected $fillable = [
        'krs_id',
        'course_class_id',
        'credits_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'credits_snapshot' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (KrsItem $item) {
            if ($item->credits_snapshot < 1 || $item->credits_snapshot > 6) {
                throw new InvalidArgumentException("Snapshot SKS '{$item->credits_snapshot}' harus berada di antara 1 dan 6.");
            }
        });
    }

    /**
     * The KRS study plan this item belongs to.
     */
    public function krs(): BelongsTo
    {
        return $this->belongsTo(Krs::class);
    }

    /**
     * The course class selected for this item.
     */
    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }
}
