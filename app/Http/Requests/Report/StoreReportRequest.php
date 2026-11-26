<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return ($user?->isSiswa() && $user->siswa !== null)
            || ($user?->isGuruBk() && $user->guruBk !== null);
    }

    public function rules(): array
    {
        $reporterRules = $this->user()->isSiswa()
            ? ['id_guru_bk' => ['required', 'integer', 'exists:tb_guru_bk,id_guru_bk']]
            : ['nis' => ['required', 'integer', 'exists:tb_siswa,nis']];

        return $reporterRules + [
            'isi_laporan' => ['required', 'string', 'min:20', 'max:10000'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['required', 'integer', 'distinct', 'exists:tb_kategori_masalah,id_kategori'],
            'catatan_spesifik' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_guru_bk.required' => 'Pilih Guru BK yang dituju.',
            'nis.required' => 'Pilih siswa yang terkait dengan laporan.',
            'nis.exists' => 'Siswa yang dipilih tidak ditemukan.',
            'isi_laporan.required' => 'Isi laporan wajib ditulis.',
            'isi_laporan.min' => 'Isi laporan minimal 20 karakter agar dapat dipahami.',
            'category_ids.required' => 'Pilih minimal satu kategori laporan.',
            'category_ids.min' => 'Pilih minimal satu kategori laporan.',
            'category_ids.*.exists' => 'Salah satu kategori yang dipilih tidak valid.',
        ];
    }
}
