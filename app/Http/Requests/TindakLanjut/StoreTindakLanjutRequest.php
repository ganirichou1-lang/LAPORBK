<?php

namespace App\Http\Requests\TindakLanjut;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi tindak lanjut (dipakai TindakLanjutController versi lama).
 */
class StoreTindakLanjutRequest extends FormRequest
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
            'bentuk_tindakan' => ['required', 'string', 'min:5', 'max:500'],
            'hasil_tindak_lanjut' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'bentuk_tindakan.required' => 'Bentuk tindakan wajib diisi.',
            'hasil_tindak_lanjut.required' => 'Hasil tindak lanjut wajib diisi.',
        ];
    }
}
