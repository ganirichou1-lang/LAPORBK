<?php

namespace App\Http\Requests\Pembimbing;

use App\Models\Rujukan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi saat Pembimbing Siswa menandai surat panggilan sudah diserahkan ke orang tua.
 */
class DeliverRujukanRequest extends FormRequest
{
    /** Hanya Pembimbing Siswa penerima surat. */
    public function authorize(): bool
    {
        /** @var Rujukan $referral */
        $referral = $this->route('referral');

        return $this->user()?->can('update', $referral) ?? false;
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
            'catatan_penyerahan' => ['nullable', 'string', 'max:1000'],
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
            'catatan_penyerahan.max' => 'Catatan penyerahan maksimal 1.000 karakter.',
        ];
    }
}
