<?php

namespace App\Http\Requests\Consultation;

use Illuminate\Foundation\Http\FormRequest;

class SlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'id_guru_bk' => ['required', 'integer', 'exists:tb_guru_bk,id_guru_bk'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
