<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'credits' => $this->credits,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'prerequisites' => $this->whenLoaded('prerequisites', function () {
                return $this->prerequisites->map(function ($prereq) {
                    return [
                        'id' => $prereq->id,
                        'code' => $prereq->code,
                        'name' => $prereq->name,
                        'credits' => $prereq->credits,
                        'minimum_grade' => $prereq->pivot->minimum_grade ?? null,
                    ];
                });
            }),
            'prerequisite_for' => $this->whenLoaded('prerequisiteFor', function () {
                return $this->prerequisiteFor->map(function ($course) {
                    return [
                        'id' => $course->id,
                        'code' => $course->code,
                        'name' => $course->name,
                        'credits' => $course->credits,
                        'minimum_grade' => $course->pivot->minimum_grade ?? null,
                    ];
                });
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
