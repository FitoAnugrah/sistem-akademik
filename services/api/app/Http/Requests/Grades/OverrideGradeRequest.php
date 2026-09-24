<?php

namespace App\Http\Requests\Grades;

use App\Services\Academic\GradeScaleService;
use Illuminate\Foundation\Http\FormRequest;

class OverrideGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $validLetters = implode(',', array_keys(GradeScaleService::SCALE));
        $validLettersLower = implode(',', array_map('strtolower', array_keys(GradeScaleService::SCALE)));
        $allValid = $validLetters . ',' . $validLettersLower;

        return [
            'numeric_value' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'letter_value' => ['nullable', 'string', "in:{$allValid}"],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan revisi nilai resmi wajib diisi.',
            'reason.min' => 'Alasan revisi nilai minimal 10 karakter.',
            'reason.max' => 'Alasan revisi nilai maksimal 1000 karakter.',
        ];
    }
}
