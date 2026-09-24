<?php

namespace App\Http\Resources\Grades;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LecturerClassGradeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'student_id' => $this->resource['student_id'],
            'nim' => $this->resource['nim'],
            'full_name' => $this->resource['full_name'],
            'grade_id' => $this->resource['grade_id'],
            'numeric_value' => $this->resource['numeric_value'],
            'letter_value' => $this->resource['letter_value'],
            'grade_point' => $this->resource['grade_point'],
            'status' => $this->resource['status'],
            'published_at' => $this->resource['published_at'],
        ];
    }
}
