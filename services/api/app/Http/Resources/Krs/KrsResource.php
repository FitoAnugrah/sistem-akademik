<?php

namespace App\Http\Resources\Krs;

use App\Models\Krs;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KrsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $period = $this->academicPeriod;
        $student = $this->student;
        $maxCredits = $student?->program?->max_credits_per_term ?? 24;

        $totalCredits = (int) $this->krsItems->sum('credits_snapshot');

        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'status' => $this->status,
            'academic_period' => $period ? [
                'id' => $period->id,
                'code' => $period->code,
                'name' => $period->name,
                'semester' => $period->term,
                'academic_year' => (string) $period->year,
                'is_active' => $period->status === 'active',
            ] : null,
            'total_credits' => $totalCredits,
            'max_credits' => $maxCredits,
            'submitted_at' => $this->submitted_at?->toISOString(),
            'approved_at' => $this->approved_at?->toISOString(),
            'rejection_reason' => $this->rejection_reason,
            'available_actions' => [
                'can_add' => $this->status === Krs::STATUS_DRAFT,
                'can_remove' => $this->status === Krs::STATUS_DRAFT,
                'can_submit' => $this->status === Krs::STATUS_DRAFT && $this->krsItems->isNotEmpty(),
                'can_cancel' => $this->status === Krs::STATUS_SUBMITTED,
                'can_reopen' => $this->status === Krs::STATUS_REJECTED,
            ],
            'items' => KrsItemResource::collection($this->krsItems),
        ];
    }
}
