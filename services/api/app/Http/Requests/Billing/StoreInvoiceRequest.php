<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'uuid', 'exists:students,id'],
            'academic_period_id' => ['nullable', 'uuid', 'exists:academic_periods,id'],
            'invoice_number' => ['nullable', 'string', 'max:50', 'unique:invoices,invoice_number'],
            'issued_at' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', 'in:draft,issued'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.code' => ['required', 'string', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Mahasiswa penerima tagihan wajib dipilih.',
            'student_id.exists' => 'Mahasiswa tidak ditemukan di sistem.',
            'items.required' => 'Invoice harus memiliki minimal 1 item tagihan.',
            'items.min' => 'Invoice harus memiliki minimal 1 item tagihan.',
            'items.*.code.required' => 'Kode item tagihan wajib diisi.',
            'items.*.description.required' => 'Deskripsi item tagihan wajib diisi.',
            'items.*.quantity.min' => 'Jumlah kuantitas item minimal 1.',
            'items.*.unit_price.min' => 'Harga satuan tidak boleh negatif.',
            'due_at.after_or_equal' => 'Batas waktu pembayaran tidak boleh mendahului tanggal penerbitan.',
        ];
    }
}
