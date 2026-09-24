<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentScheduleResource extends JsonResource
{
    private const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'day_of_week' => $this->day_of_week,
            'day_name' => self::DAYS[$this->day_of_week] ?? null,
            'starts_at' => substr($this->starts_at, 0, 5),
            'ends_at' => substr($this->ends_at, 0, 5),
            'course' => [
                'id' => $this->courseClass?->course?->id,
                'code' => $this->courseClass?->course?->code,
                'name' => $this->courseClass?->course?->name,
                'credits' => $this->courseClass?->course?->credits,
            ],
            'class' => [
                'id' => $this->courseClass?->id,
                'class_code' => $this->courseClass?->class_code,
                'capacity' => $this->courseClass?->capacity,
                'enrolled_count' => $this->courseClass?->enrolled_count,
            ],
            'lecturer' => [
                'id' => $this->courseClass?->lecturer?->id,
                'full_name' => $this->courseClass?->lecturer?->full_name,
                'lecturer_number' => $this->courseClass?->lecturer?->lecturer_number,
            ],
            'room' => [
                'id' => $this->room?->id,
                'code' => $this->room?->code,
                'name' => $this->room?->name,
                'building' => $this->room?->building,
            ],
            'academic_period' => [
                'id' => $this->courseClass?->academicPeriod?->id,
                'code' => $this->courseClass?->academicPeriod?->code,
                'name' => $this->courseClass?->academicPeriod?->name,
            ],
        ];
    }
}
