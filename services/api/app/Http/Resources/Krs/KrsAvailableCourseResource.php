<?php

namespace App\Http\Resources\Krs;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KrsAvailableCourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $course = $this->course;
        $lecturer = $this->lecturer;
        $totalClaimed = (int) ($this->enrolled_count + $this->reserved_count);
        $remainingSeats = max(0, (int) $this->capacity - $totalClaimed);

        return [
            'id' => $this->id,
            'class_code' => $this->class_code,
            'status' => $this->status,
            'capacity' => (int) $this->capacity,
            'enrolled_count' => (int) $this->enrolled_count,
            'reserved_count' => (int) $this->reserved_count,
            'remaining_seats' => $remainingSeats,
            'is_full' => $remainingSeats <= 0,
            'is_already_selected' => (bool) ($this->additional_flags['is_already_selected'] ?? false),
            'is_duplicate_course' => (bool) ($this->additional_flags['is_duplicate_course'] ?? false),
            'has_schedule_conflict' => (bool) ($this->additional_flags['has_schedule_conflict'] ?? false),
            'conflict_details' => $this->additional_flags['conflict_details'] ?? null,
            'prerequisite_status' => $this->additional_flags['prerequisite_status'] ?? 'not_required',
            'course' => $course ? [
                'id' => $course->id,
                'code' => $course->code,
                'name' => $course->name,
                'credits' => (int) $course->credits,
            ] : null,
            'lecturer' => $lecturer ? [
                'id' => $lecturer->id,
                'name' => $lecturer->user?->name ?? 'Dosen Belum Ditentukan',
                'lecturer_number' => $lecturer->lecturer_number,
            ] : null,
            'schedules' => $this->schedules?->map(function ($schedule) {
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
