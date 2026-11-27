<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Validasi formulir lupa kata sandi.
 */
class ForgotPasswordRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return true;
    }

    /** Merapikan masukan (trim, huruf besar/kecil) sebelum divalidasi. */
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    /** Aturan validasi setiap kolom formulir. */
    public function rules(): array
    {
        return ['email' => ['required', 'email', 'max:255']];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ];
    }
}
