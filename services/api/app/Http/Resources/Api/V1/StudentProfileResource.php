<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nim' => $this->nim,
            'full_name' => $this->full_name,
            'email' => $this->user?->email,
            'gender' => $this->gender,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'phone' => $this->phone,
            'address' => $this->address,
            'photo_path' => $this->photo_path,
            'entry_year' => $this->entry_year,
            'current_semester' => $this->current_semester,
            'academic_status' => $this->academic_status,
            'program' => [
                'id' => $this->program?->id,
                'code' => $this->program?->code,
                'name' => $this->program?->name,
                'degree' => $this->program?->degree,
                'faculty' => [
                    'id' => $this->program?->faculty?->id,
                    'code' => $this->program?->faculty?->code,
                    'name' => $this->program?->faculty?->name,
                ],
            ],
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
