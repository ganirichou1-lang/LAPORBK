<?php

namespace App\Http\Requests\Consultation;

use App\Enums\StatusKonsultasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi perubahan status/jadwal konsultasi oleh Guru BK.
 */
class UpdateConsultationRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() === true;
    }

    /** Merapikan masukan (trim, huruf besar/kecil) sebelum divalidasi. */
    protected function prepareForValidation(): void
    {
        if ($this->filled('tanggal') && $this->filled('jam') && ! $this->filled('jadwal_konsultasi')) {
            $this->merge(['jadwal_konsultasi' => $this->input('tanggal').' '.$this->input('jam')]);
        }
    }

    /** Aturan validasi setiap kolom formulir. */
    public function rules(): array
    {
        return [
            'status_konsultasi' => ['required', Rule::enum(StatusKonsultasi::class)],
            'jadwal_konsultasi' => ['nullable', 'date', 'after_or_equal:now'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'jam' => ['nullable', 'date_format:H:i'],
            // Alasan jadwal diubah (mis. acara dadakan); ikut dikirim di notifikasi siswa.
            'alasan_perubahan' => ['nullable', 'string', 'max:200'],
        ];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'status_konsultasi.required' => 'Status konsultasi wajib dipilih.',
            'status_konsultasi.enum' => 'Status konsultasi tidak valid.',
            'jadwal_konsultasi.date' => 'Format jadwal tidak valid.',
            'jadwal_konsultasi.after_or_equal' => 'Jadwal baru tidak boleh di masa lalu.',
            'alasan_perubahan.max' => 'Alasan perubahan jadwal maksimal 200 karakter.',
        ];
    }
}
