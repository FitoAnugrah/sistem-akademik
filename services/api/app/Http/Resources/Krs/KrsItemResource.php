<?php

namespace App\Http\Resources\Krs;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KrsItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $class = $this->courseClass;
        $course = $class?->course;
        $lecturer = $class?->lecturer;

        return [
            'id' => $this->id,
            'krs_id' => $this->krs_id,
            'course_class_id' => $this->course_class_id,
            'credits_snapshot' => (int) $this->credits_snapshot,
            'course' => $course ? [
                'id' => $course->id,
                'code' => $course->code,
                'name' => $course->name,
                'credits' => (int) $course->credits,
            ] : null,
            'class_code' => $class?->class_code,
            'lecturer' => $lecturer ? [
                'id' => $lecturer->id,
                'name' => $lecturer->user?->name ?? 'Dosen Belum Ditentukan',
                'lecturer_number' => $lecturer->lecturer_number,
            ] : null,
            'schedules' => $class?->schedules?->map(function ($schedule) {
                return [
                    'id' => $schedule->id,
                    'day_of_week' => (int) $schedule->day_of_week,
                    'start_time' => $schedule->starts_at,
                    'end_time' => $schedule->ends_at,
                    'starts_at' => $schedule->starts_at,
                    'ends_at' => $schedule->ends_at,
                    'room' => $schedule->room ? [
                        'id' => $schedule->room->id,
                        'code' => $schedule->room->code,
                        'name' => $schedule->room->name,
                        'building' => $schedule->room->building,
                    ] : null,
                ];
            }) ?? [],
        ];
    }
}
