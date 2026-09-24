<?php

namespace App\Http\Requests\Document;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization is performed at the controller level via DocumentPolicy::create.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id'  => ['required', 'string', Rule::exists('students', 'id')],
            'category'    => ['required', 'string', Rule::in(Document::ALLOWED_CATEGORIES)],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'issued_at'   => ['nullable', 'date'],
            'metadata'    => ['nullable', 'array'],
            // Accept PDF, JPEG, PNG; max 20MB
            'file'        => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:20480', // 20 MB in kilobytes
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'ID mahasiswa wajib diisi.',
            'student_id.exists'   => 'Mahasiswa tidak ditemukan.',
            'category.required'   => 'Kategori dokumen wajib dipilih.',
            'category.in'         => 'Kategori dokumen tidak valid.',
            'title.required'      => 'Judul dokumen wajib diisi.',
            'title.max'           => 'Judul dokumen maksimal 255 karakter.',
            'file.required'       => 'File dokumen wajib diupload.',
            'file.file'           => 'Upload harus berupa file.',
            'file.mimes'          => 'Format file harus PDF, JPG, atau PNG.',
            'file.max'            => 'Ukuran file maksimal 20MB.',
        ];
    }
}
