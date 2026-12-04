<?php

namespace App\Http\Requests\Report;

use App\Models\LaporanBk;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pembuatan surat panggilan orang tua.
 */
class StoreSuratPanggilanRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        /** @var LaporanBk $report */
        $report = $this->route('report');

        return $this->user()?->can('manage', $report) ?? false;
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
            // Siswa yang orang tuanya dipanggil; kosong = siswa terlapor (bila ada), selain itu siswa laporan.
            'nis' => ['nullable', 'integer', 'exists:tb_siswa,nis'],
            'nama_orang_tua' => ['required', 'string', 'min:3', 'max:100'],
            'hubungan' => ['required', Rule::in(['Ayah', 'Ibu', 'Wali'])],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'jam' => ['required', 'date_format:H:i'],
            'tempat' => ['required', 'string', 'max:150'],
            'keperluan' => ['required', 'string', 'min:10', 'max:1000'],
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
            'nis.exists' => 'Siswa yang orang tuanya dipanggil tidak ditemukan.',
            'nama_orang_tua.required' => 'Nama orang tua/wali wajib diisi.',
            'hubungan.required' => 'Pilih hubungan dengan siswa.',
            'hubungan.in' => 'Hubungan tidak valid.',
            'tanggal.required' => 'Tanggal pertemuan wajib diisi.',
            'tanggal.after_or_equal' => 'Tanggal pertemuan tidak boleh di masa lalu.',
            'jam.required' => 'Jam pertemuan wajib diisi.',
            'jam.date_format' => 'Format jam tidak valid.',
            'tempat.required' => 'Tempat pertemuan wajib diisi.',
            'keperluan.required' => 'Tuliskan keperluan pemanggilan.',
            'keperluan.min' => 'Keperluan minimal 10 karakter.',
        ];
    }
}
