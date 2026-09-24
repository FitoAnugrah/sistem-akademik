<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseClassResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'academic_period_id' => $this->academic_period_id,
            'lecturer_id' => $this->lecturer_id,
            'class_code' => $this->class_code,
            'capacity' => $this->capacity,
            'enrolled_count' => $this->enrolled_count,
            'status' => $this->status,
            'course' => new CourseResource($this->whenLoaded('course')),
            'academic_period' => new AcademicPeriodResource($this->whenLoaded('academicPeriod')),
            'lecturer' => new LecturerResource($this->whenLoaded('lecturer')),
            'schedules' => ScheduleResource::collection($this->whenLoaded('schedules')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
