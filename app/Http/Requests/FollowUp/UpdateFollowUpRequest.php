<?php

namespace App\Http\Requests\FollowUp;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() === true;
    }

    public function rules(): array
    {
        return ['hasil_tindak_lanjut' => ['required', 'string', 'min:3', 'max:2000']];
    }

    public function messages(): array
    {
        return [
            'hasil_tindak_lanjut.required' => 'Tulis hasil tindak lanjut.',
            'hasil_tindak_lanjut.min' => 'Hasil tindak lanjut minimal 3 karakter.',
        ];
    }
}
