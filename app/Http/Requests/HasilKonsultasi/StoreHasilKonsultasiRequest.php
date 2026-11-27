<?php

namespace App\Http\Requests\HasilKonsultasi;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi hasil konsultasi (dipakai HasilKonsultasiController versi lama).
 */
class StoreHasilKonsultasiRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user()->isGuruBk();
    }

    /** Aturan validasi setiap kolom formulir. */
    public function rules(): array
    {
        return [
            'rangkuman_masalah' => ['required', 'string', 'min:10', 'max:2000'],
            'saran_solusi' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'rangkuman_masalah.required' => 'Rangkuman masalah wajib diisi.',
            'rangkuman_masalah.min' => 'Rangkuman minimal 10 karakter.',
            'saran_solusi.required' => 'Saran/solusi wajib diisi.',
            'saran_solusi.min' => 'Saran minimal 10 karakter.',
        ];
    }
}
