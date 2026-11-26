<?php

namespace App\Http\Requests\HasilKonsultasi;

use Illuminate\Foundation\Http\FormRequest;

class StoreHasilKonsultasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isGuruBk();
    }

    public function rules(): array
    {
        return [
            'rangkuman_masalah' => ['required', 'string', 'min:10', 'max:2000'],
            'saran_solusi'      => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rangkuman_masalah.required' => 'Rangkuman masalah wajib diisi.',
            'rangkuman_masalah.min'      => 'Rangkuman minimal 10 karakter.',
            'saran_solusi.required'      => 'Saran/solusi wajib diisi.',
            'saran_solusi.min'           => 'Saran minimal 10 karakter.',
        ];
    }
}
