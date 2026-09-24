<?php

namespace App\Http\Resources\Grades;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KhsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'academic_period_id' => $this->resource['academic_period_id'],
            'academic_period_code' => $this->resource['academic_period_code'],
            'academic_period_name' => $this->resource['academic_period_name'],
            'total_credits' => $this->resource['total_credits'],
            'total_passed_credits' => $this->resource['total_passed_credits'],
            'total_quality_points' => $this->resource['total_quality_points'],
            'ips' => $this->resource['ips'],
            'grades' => StudentGradeResource::collection($this->resource['grades']),
        ];
    }
}
