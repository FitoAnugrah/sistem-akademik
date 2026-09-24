<?php

namespace App\Http\Resources\Krs;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KrsReviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $student = $this->student;
        $period = $this->academicPeriod;
        $totalCredits = (int) $this->krsItems->sum('credits_snapshot');
        $maxCredits = $student?->program?->max_credits_per_term ?? 24;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'student' => $student ? [
                'id' => $student->id,
                'nim' => $student->nim,
                'name' => $student->full_name,
                'program' => $student->program ? [
                    'id' => $student->program->id,
                    'code' => $student->program->code,
                    'name' => $student->program->name,
                    'faculty' => $student->program->faculty?->name,
                ] : null,
                'current_semester' => (int) $student->current_semester,
                'academic_status' => $student->academic_status,
            ] : null,
            'academic_period' => $period ? [
                'id' => $period->id,
                'code' => $period->code,
                'name' => $period->name,
                'semester' => $period->term,
                'academic_year' => (string) $period->year,
            ] : null,
            'total_credits' => $totalCredits,
            'max_credits' => $maxCredits,
            'submitted_at' => $this->submitted_at?->toISOString(),
            'approved_at' => $this->approved_at?->toISOString(),
            'approved_by' => $this->approvedBy ? [
                'id' => $this->approvedBy->id,
                'name' => $this->approvedBy->name,
            ] : null,
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at?->toISOString(),
            'items' => KrsItemResource::collection($this->krsItems),
        ];
    }
}
