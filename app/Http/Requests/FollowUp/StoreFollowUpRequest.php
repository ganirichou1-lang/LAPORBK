<?php

namespace App\Http\Requests\FollowUp;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi tambah tindak lanjut pada laporan.
 */
class StoreFollowUpRequest extends FormRequest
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
            'tanggal_tindak_lanjut' => ['required', 'date_format:Y-m-d'],
            'bentuk_tindakan' => ['required', 'string', 'min:3', 'max:2000'],
            'hasil_tindak_lanjut' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'tanggal_tindak_lanjut.required' => 'Tanggal tindakan wajib diisi.',
            'tanggal_tindak_lanjut.date_format' => 'Format tanggal tidak valid.',
            'bentuk_tindakan.required' => 'Bentuk tindakan wajib diisi.',
            'bentuk_tindakan.min' => 'Bentuk tindakan minimal 3 karakter.',
        ];
    }
}
