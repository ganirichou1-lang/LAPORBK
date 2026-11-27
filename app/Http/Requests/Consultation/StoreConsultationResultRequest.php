<?php

namespace App\Http\Requests\Consultation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penulisan hasil konsultasi oleh Guru BK.
 */
class StoreConsultationResultRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() === true;
    }

    /** Aturan validasi setiap kolom formulir. */
    public function rules(): array
    {
        return [
            'rangkuman_masalah' => ['required', 'string', 'min:10', 'max:5000'],
            'saran_solusi' => ['required', 'string', 'min:5', 'max:5000'],
            'tanggal_evaluasi' => ['nullable', 'date_format:Y-m-d', 'after:today'],
        ];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'rangkuman_masalah.required' => 'Tulis rangkuman apa yang dibicarakan.',
            'rangkuman_masalah.min' => 'Rangkuman minimal 10 karakter.',
            'saran_solusi.required' => 'Tulis minimal satu langkah yang bisa dicoba siswa.',
            'saran_solusi.min' => 'Langkah yang bisa dicoba minimal 5 karakter.',
            'tanggal_evaluasi.after' => 'Tanggal evaluasi harus setelah hari ini.',
            'tanggal_evaluasi.date_format' => 'Format tanggal evaluasi tidak valid.',
        ];
    }
}
