<?php

namespace App\Http\Requests\Report;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penyelesaian laporan (kesimpulan wajib).
 */
class CompleteReportRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() === true;
    }

    /**
     * Aturan validasi setiap kolom formulir.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    /**
     * Menjalankan proses rules.
     */
    public function rules(): array
    {
        return [
            'kesimpulan_laporan' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * Pesan galat validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    /**
     * Menjalankan proses messages.
     */
    public function messages(): array
    {
        return [
            'kesimpulan_laporan.required' => 'Tulis kesimpulan untuk menyelesaikan laporan.',
            'kesimpulan_laporan.min' => 'Kesimpulan minimal 10 karakter.',
            'kesimpulan_laporan.max' => 'Kesimpulan maksimal 2.000 karakter.',
        ];
    }
}
