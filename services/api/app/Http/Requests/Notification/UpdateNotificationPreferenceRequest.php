<?php

namespace App\Http\Requests\Notification;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'category'   => ['required', 'string', 'in:krs,grade,billing,document'],
            'is_enabled' => ['required', 'boolean'],
            'channel'    => ['sometimes', 'string', 'in:in_app,email'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Kategori notifikasi wajib dipilih.',
            'category.in'       => 'Kategori notifikasi tidak valid.',
            'is_enabled.required' => 'Status aktifasi notifikasi wajib ditentukan.',
            'is_enabled.boolean'  => 'Status aktifasi harus bernilai boolean.',
        ];
    }
}
