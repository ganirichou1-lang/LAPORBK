<?php

namespace App\Http\Requests\Consultation;

use App\Enums\MetodeKonsultasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pengajuan konsultasi oleh siswa.
 */
class StoreConsultationRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user()?->isSiswa() === true;
    }

    /** Menggabungkan tanggal + jam menjadi satu nilai jadwal. */
    protected function prepareForValidation(): void
    {
        if ($this->filled('tanggal') && $this->filled('jam')) {
            $this->merge(['jadwal_konsultasi' => $this->input('tanggal').' '.$this->input('jam')]);
        }
    }

    /** Aturan validasi setiap kolom formulir. */
    public function rules(): array
    {
        return [
            'id_guru_bk' => ['required', 'integer', 'exists:tb_guru_bk,id_guru_bk'],
            'topik_konsultasi' => ['required', 'string', 'min:5', 'max:150'],
            'metode' => ['required', Rule::enum(MetodeKonsultasi::class)],
            'tanggal' => ['nullable', 'date_format:Y-m-d', 'required_with:jam'],
            'jam' => ['nullable', 'date_format:H:i', 'required_with:tanggal'],
            'jadwal_konsultasi' => ['nullable', 'date'],
        ];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'id_guru_bk.required' => 'Pilih Guru BK yang dituju.',
            'id_guru_bk.exists' => 'Guru BK yang dipilih tidak ditemukan.',
            'topik_konsultasi.required' => 'Topik konsultasi wajib diisi.',
            'topik_konsultasi.min' => 'Topik konsultasi minimal 5 karakter.',
            'metode.required' => 'Pilih metode konsultasi.',
            'metode.enum' => 'Metode konsultasi tidak valid.',
            'tanggal.required_with' => 'Pilih tanggal konsultasi.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'jam.required_with' => 'Pilih jam konsultasi.',
            'jam.date_format' => 'Format jam tidak valid.',
        ];
    }
}
