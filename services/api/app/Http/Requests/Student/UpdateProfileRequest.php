<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->student !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'gender' => 'nullable|string|in:L,P',
            'birth_date' => 'nullable|date|before:today',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'gender.in' => 'Jenis kelamin harus L (Laki-laki) atau P (Perempuan).',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
        ];
    }
}
