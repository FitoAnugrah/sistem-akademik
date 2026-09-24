<?php

namespace App\Http\Resources\Grades;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'ipk' => $this->resource['ipk'],
            'total_credits_attempted' => $this->resource['total_credits_attempted'],
            'total_credits_passed' => $this->resource['total_credits_passed'],
            'total_quality_points' => $this->resource['total_quality_points'],
            'semesters' => $this->resource['semesters'],
        ];
    }
}
