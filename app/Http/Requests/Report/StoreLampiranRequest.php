<?php

namespace App\Http\Requests\Report;

use App\Models\LaporanBk;
use App\Services\LampiranService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validasi unggah lampiran bukti susulan (maks. 3 berkas per laporan).
 */
class StoreLampiranRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        /** @var LaporanBk $report */
        $report = $this->route('report');

        return $this->user()?->can('attach', $report) ?? false;
    }

    /**
     * Aturan validasi setiap kolom formulir (jumlah berkas dibatasi sisa slot lampiran).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    /**
     * Menjalankan proses rules.
     */
    public function rules(): array
    {
        /** @var LaporanBk $report */
        $report = $this->route('report');
        $remaining = app(LampiranService::class)->remainingSlots($report);

        return [
            'lampiran' => ['required', 'array', 'min:1', 'max:'.max(1, $remaining)],
            'lampiran.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /** Pemeriksaan tambahan setelah aturan dasar lolos. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var LaporanBk $report */
            $report = $this->route('report');

            if (app(LampiranService::class)->remainingSlots($report) === 0) {
                $validator->errors()->add('lampiran', 'Laporan ini sudah memiliki '.LampiranService::MAX_FILES.' lampiran.');
            }
        });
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
            'lampiran.required' => 'Pilih berkas yang ingin dilampirkan.',
            'lampiran.max' => 'Jumlah lampiran melebihi batas '.LampiranService::MAX_FILES.' berkas per laporan.',
            'lampiran.*.mimes' => 'Lampiran harus berupa gambar JPG/PNG atau PDF.',
            'lampiran.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
        ];
    }
}
