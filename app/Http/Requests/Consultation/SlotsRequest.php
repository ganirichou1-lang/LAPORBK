<?php

namespace App\Http\Requests\Consultation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi permintaan daftar slot jam kosong (Guru BK + tanggal).
 */
class SlotsRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Aturan validasi setiap kolom formulir. */
    public function rules(): array
    {
        return [
            'id_guru_bk' => ['required', 'integer', 'exists:tb_guru_bk,id_guru_bk'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
