<?php

namespace App\Http\Requests\Report;

use App\Services\LampiranService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pembuatan laporan oleh siswa atau Guru BK, termasuk lampiran.
 */
class StoreReportRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        $user = $this->user();

        return ($user?->isSiswa() && $user->siswa !== null)
            || ($user?->isGuruBk() && $user->guruBk !== null);
    }

    /** Aturan validasi setiap kolom formulir. */
    public function rules(): array
    {
        // Siswa memilih Guru BK tujuan dan (opsional) siswa yang dilaporkan; Guru BK memilih siswa terkait.
        $reporterRules = $this->user()->isSiswa()
            ? [
                'id_guru_bk' => ['required', 'integer', 'exists:tb_guru_bk,id_guru_bk'],
                'nis_terlapor' => [
                    'nullable', 'integer', 'exists:tb_siswa,nis',
                    Rule::notIn([(int) $this->user()->siswa?->nis]),
                ],
            ]
            : ['nis' => ['required', 'integer', 'exists:tb_siswa,nis']];

        return $reporterRules + [
            'isi_laporan' => ['required', 'string', 'min:20', 'max:10000'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['required', 'integer', 'distinct', 'exists:tb_kategori_masalah,id_kategori'],
            'catatan_spesifik' => ['nullable', 'string', 'max:2000'],
            'lampiran' => ['nullable', 'array', 'max:'.LampiranService::MAX_FILES],
            'lampiran.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /** Pesan galat validasi berbahasa Indonesia. */
    public function messages(): array
    {
        return [
            'id_guru_bk.required' => 'Pilih Guru BK yang dituju.',
            'nis.required' => 'Pilih siswa yang terkait dengan laporan.',
            'nis.exists' => 'Siswa yang dipilih tidak ditemukan.',
            'nis_terlapor.exists' => 'Siswa yang dilaporkan tidak ditemukan.',
            'nis_terlapor.not_in' => 'Siswa yang dilaporkan tidak boleh dirimu sendiri.',
            'isi_laporan.required' => 'Isi laporan wajib ditulis.',
            'isi_laporan.min' => 'Isi laporan minimal 20 karakter agar dapat dipahami.',
            'category_ids.required' => 'Pilih minimal satu kategori laporan.',
            'category_ids.min' => 'Pilih minimal satu kategori laporan.',
            'category_ids.*.exists' => 'Salah satu kategori yang dipilih tidak valid.',
            'lampiran.max' => 'Maksimal '.LampiranService::MAX_FILES.' lampiran.',
            'lampiran.*.mimes' => 'Lampiran harus berupa gambar JPG/PNG atau PDF.',
            'lampiran.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
        ];
    }
}
