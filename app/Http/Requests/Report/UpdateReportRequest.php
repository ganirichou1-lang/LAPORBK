<?php

namespace App\Http\Requests\Report;

use App\Enums\StatusKasus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() === true;
    }

    public function rules(): array
    {
        return [
            'status_kasus' => ['required', Rule::enum(StatusKasus::class)],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['required', 'integer', 'distinct', 'exists:tb_kategori_masalah,id_kategori'],
            'catatan_spesifik' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status_kasus.required' => 'Pilih status laporan.',
            'status_kasus.enum' => 'Status laporan tidak valid.',
            'category_ids.required' => 'Pilih minimal satu kategori masalah.',
            'category_ids.min' => 'Pilih minimal satu kategori masalah.',
            'category_ids.*.exists' => 'Salah satu kategori yang dipilih tidak valid.',
            'catatan_spesifik.max' => 'Catatan spesifik maksimal 2.000 karakter.',
        ];
    }
}
