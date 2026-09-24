<?php

namespace App\Http\Requests\Grades;

use App\Services\Academic\GradeScaleService;
use Illuminate\Foundation\Http\FormRequest;

class SaveGradesRequest extends FormRequest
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
            'grades' => ['required', 'array', 'min:1'],
            'grades.*.student_id' => ['required', 'uuid', 'exists:students,id'],
            'grades.*.numeric_value' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'grades.*.letter_value' => ['nullable', 'string', "in:{$allValid}"],
        ];
    }

    public function messages(): array
    {
        return [
            'grades.required' => 'Daftar nilai mahasiswa wajib dikirimkan.',
            'grades.min' => 'Minimal satu nilai mahasiswa harus disertakan.',
            'grades.*.student_id.required' => 'ID mahasiswa wajib diisi.',
            'grades.*.student_id.uuid' => 'Format ID mahasiswa harus berupa UUID yang valid.',
            'grades.*.student_id.exists' => 'Mahasiswa tidak terdaftar dalam sistem.',
            'grades.*.numeric_value.numeric' => 'Nilai angka harus berupa bilangan.',
            'grades.*.numeric_value.min' => 'Nilai angka minimal 0.00.',
            'grades.*.numeric_value.max' => 'Nilai angka maksimal 100.00.',
            'grades.*.letter_value.in' => 'Nilai huruf harus salah satu dari: A, A-, B+, B, B-, C+, C, D, E.',
        ];
    }
}
