<?php

namespace App\Http\Requests\Report;

use App\Enums\StatusKasus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi ubah detail laporan buatan Guru BK (status, kategori, catatan, kesimpulan).
 */
class UpdateReportRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() === true;
    }

    /** Aturan validasi setiap kolom formulir. */
    public function rules(): array
    {
        return [
            'status_kasus' => ['required', Rule::enum(StatusKasus::class)],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['required', 'integer', 'distinct', 'exists:tb_kategori_masalah,id_kategori'],
            'catatan_spesifik' => ['nullable', 'string', 'max:2000'],
            'kesimpulan_laporan' => ['nullable', 'required_if:status_kasus,selesai', 'string', 'min:10', 'max:2000'],
        ];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'status_kasus.required' => 'Pilih status laporan.',
            'status_kasus.enum' => 'Status laporan tidak valid.',
            'category_ids.required' => 'Pilih minimal satu kategori masalah.',
            'category_ids.min' => 'Pilih minimal satu kategori masalah.',
            'category_ids.*.exists' => 'Salah satu kategori yang dipilih tidak valid.',
            'catatan_spesifik.max' => 'Catatan spesifik maksimal 2.000 karakter.',
            'kesimpulan_laporan.required_if' => 'Tulis kesimpulan untuk menyelesaikan laporan.',
            'kesimpulan_laporan.min' => 'Kesimpulan minimal 10 karakter.',
            'kesimpulan_laporan.max' => 'Kesimpulan maksimal 2.000 karakter.',
        ];
    }
}
