<?php

namespace App\Http\Requests\Krs;

use Illuminate\Foundation\Http\FormRequest;

class AddKrsItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'course_class_id' => ['required', 'uuid', 'exists:course_classes,id'],
            'krs_id' => ['required', 'uuid', 'exists:krs,id'],  
        ];
    }

    /**
     * Custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'course_class_id.required' => 'ID kelas perkuliahan wajib dipilih.',
            'course_class_id.uuid' => 'Format ID kelas perkuliahan tidak valid.',
            'course_class_id.exists' => 'Kelas perkuliahan yang dipilih tidak ditemukan dalam sistem.',
            'krs_id.required' => 'ID KRS wajib dipilih.',
            'krs_id.uuid' => 'Format ID KRS tidak valid.',
            'krs_id.exists' => 'KRS yang dipilih tidak ditemukan dalam sistem.',
        ];
    }
}
