<?php

namespace App\Http\Requests\TindakLanjut;

use Illuminate\Foundation\Http\FormRequest;

class StoreTindakLanjutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isGuruBk();
    }

    public function rules(): array
    {
        return [
            'bentuk_tindakan'    => ['required', 'string', 'min:5', 'max:500'],
            'hasil_tindak_lanjut'=> ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'bentuk_tindakan.required'     => 'Bentuk tindakan wajib diisi.',
            'hasil_tindak_lanjut.required' => 'Hasil tindak lanjut wajib diisi.',
        ];
    }
}
