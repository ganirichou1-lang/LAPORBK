<?php

namespace App\Http\Requests\Pembimbing;

use App\Models\Siswa;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi catatan pendampingan Pembimbing Siswa untuk siswa bimbingannya.
 */
class StoreCatatanPembimbingRequest extends FormRequest
{
    /** Hanya Pembimbing Siswa dari siswa tersebut. */
    public function authorize(): bool
    {
        /** @var Siswa $student */
        $student = $this->route('student');

        return $this->user()?->can('mentorStudent', $student) ?? false;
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
            'isi_catatan' => ['required', 'string', 'min:5', 'max:2000'],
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
            'isi_catatan.required' => 'Tulis isi catatan pendampingan.',
            'isi_catatan.min' => 'Catatan minimal 5 karakter.',
            'isi_catatan.max' => 'Catatan maksimal 2.000 karakter.',
        ];
    }
}
