<?php

namespace App\Http\Resources\Krs;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KrsHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $period = $this->academicPeriod;
        $totalCredits = (int) $this->krsItems->sum('credits_snapshot');

        return [
            'id' => $this->id,
            'status' => $this->status,
            'academic_period' => $period ? [
                'id' => $period->id,
                'code' => $period->code,
                'name' => $period->name,
                'semester' => $period->term,
                'academic_year' => (string) $period->year,
            ] : null,
            'total_credits' => $totalCredits,
            'items_count' => $this->krsItems->count(),
            'submitted_at' => $this->submitted_at?->toISOString(),
            'approved_at' => $this->approved_at?->toISOString(),
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
