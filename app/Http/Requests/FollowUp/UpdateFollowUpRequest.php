<?php

namespace App\Http\Requests\FollowUp;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pencatatan hasil tindak lanjut.
 */
class UpdateFollowUpRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() === true;
    }

    /** Aturan validasi setiap kolom formulir. */
    public function rules(): array
    {
        return ['hasil_tindak_lanjut' => ['required', 'string', 'min:3', 'max:2000']];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'hasil_tindak_lanjut.required' => 'Tulis hasil tindak lanjut.',
            'hasil_tindak_lanjut.min' => 'Hasil tindak lanjut minimal 3 karakter.',
        ];
    }
}
