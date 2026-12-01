<?php

namespace App\Http\Requests\Consultation;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi blokir jadwal Guru BK (seharian atau rentang jam).
 */
class StoreJadwalBlokirRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() === true && $this->user()->guruBk !== null;
    }

    /** Merapikan masukan (trim, huruf besar/kecil) sebelum divalidasi. */
    protected function prepareForValidation(): void
    {
        $this->merge(['seharian' => $this->boolean('seharian')]);
    }

    /**
     * Aturan validasi setiap kolom formulir.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    /**
     * Menjalankan proses rules.
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'seharian' => ['boolean'],
            'jam_mulai' => ['exclude_if:seharian,true', 'required', 'date_format:H:i'],
            'jam_selesai' => ['exclude_if:seharian,true', 'required', 'date_format:H:i', 'after:jam_mulai'],
            'alasan' => ['required', 'string', 'min:3', 'max:150'],
        ];
    }

    /**
     * Pesan galat validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    /**
     * Menjalankan proses messages.
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Pilih tanggal yang ingin diblokir.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh di masa lalu.',
            'jam_mulai.required' => 'Isi jam mulai, atau centang "Seharian".',
            'jam_selesai.required' => 'Isi jam selesai, atau centang "Seharian".',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'alasan.required' => 'Tuliskan alasan, misalnya rapat atau cuti.',
        ];
    }
}
