<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicPeriod extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'code',
        'name',
        'year',
        'term',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    /**
     * Scope query to only active periods.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope query to only upcoming periods.
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', 'upcoming');
    }

    /**
     * Scope query to only closed periods.
     */
    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('status', 'closed');
    }

    /**
     * Determine if this academic period is eligible for active KRS operations.
     * Requires both status === 'active' AND current date within [starts_at, ends_at].
     */
    public function isEligibleForKrs(?\DateTimeInterface $date = null): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        $checkDate = $date ? \Illuminate\Support\Carbon::parse($date)->startOfDay() : now()->startOfDay();
        $startDate = $this->starts_at ? \Illuminate\Support\Carbon::parse($this->starts_at)->startOfDay() : null;
        $endDate = $this->ends_at ? \Illuminate\Support\Carbon::parse($this->ends_at)->endOfDay() : null;

        if ($startDate && $checkDate->lt($startDate)) {
            return false;
        }

        if ($endDate && $checkDate->gt($endDate)) {
            return false;
        }

        return true;
    }

    /**
     * Course classes running in this academic period.
     */
    public function courseClasses(): HasMany
    {
        return $this->hasMany(CourseClass::class);
    }

    /**
     * KRS study plans registered in this academic period.
     */
    public function krs(): HasMany
    {
        return $this->hasMany(Krs::class);
    }

    /**
     * Invoices associated with this academic period.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
