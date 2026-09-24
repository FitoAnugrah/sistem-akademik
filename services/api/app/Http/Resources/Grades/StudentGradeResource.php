<?php

namespace App\Http\Resources\Grades;

use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Grade
 */
class StudentGradeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $course = $this->courseClass?->course;
        $credits = (int) ($course?->credits ?? 0);
        $gradePoint = (float) $this->grade_point;

        return [
            'id' => $this->id,
            'course_class_id' => $this->course_class_id,
            'course' => [
                'id' => $course?->id,
                'code' => $course?->code,
                'name' => $course?->name,
                'credits' => $credits,
            ],
            'course_class' => [
                'id' => $this->course_class_id,
                'class_code' => $this->courseClass?->class_code,
            ],
            'numeric_value' => $this->numeric_value !== null ? (float) $this->numeric_value : null,
            'letter_value' => $this->letter_value,
            'grade_point' => $gradePoint,
            'quality_points' => round($credits * $gradePoint, 2),
            'status' => $this->status,
            'published_at' => $this->published_at?->toISOString(),
            'lecturer' => [
                'name' => $this->courseClass?->lecturer?->full_name,
                'lecturer_number' => $this->courseClass?->lecturer?->lecturer_number,
            ],
        ];
    }
}
