<?php

namespace App\Http\Requests\Message;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pesan chat konsultasi.
 */
class StoreMessageRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Aturan validasi setiap kolom formulir. */
    public function rules(): array
    {
        return ['isi_pesan' => ['required', 'string', 'min:1', 'max:5000']];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'isi_pesan.required' => 'Pesan tidak boleh kosong.',
            'isi_pesan.max' => 'Pesan maksimal 5.000 karakter.',
        ];
    }
}
