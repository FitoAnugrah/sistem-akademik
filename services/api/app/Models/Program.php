<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Program extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'faculty_id',
        'code',
        'name',
        'degree',
        'max_credits_per_term',
    ];

    protected function casts(): array
    {
        return [
            'max_credits_per_term' => 'integer',
        ];
    }

    /**
     * Faculty this program belongs to.
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Students enrolled in this study program.
     */
    public function students(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Student::class);
    }
}
