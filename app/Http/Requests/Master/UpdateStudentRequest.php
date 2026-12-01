<?php

namespace App\Http\Requests\Master;

use App\Models\Siswa;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi ubah data siswa (NIS tidak dapat diubah).
 */
class UpdateStudentRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() ?? false;
    }

    /** Merapikan masukan (trim, huruf besar/kecil) sebelum divalidasi. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_siswa' => trim((string) $this->input('nama_siswa')),
            'rombel' => Str::upper(trim((string) $this->input('rombel'))),
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * NIS tidak dapat diubah karena menjadi kunci relasi konsultasi dan laporan.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    /**
     * Menjalankan proses rules.
     */
    public function rules(): array
    {
        /** @var Siswa $student */
        $student = $this->route('student');

        return [
            'nama_siswa' => ['required', 'string', 'min:3', 'max:100'],
            'rombel' => ['required', 'string', 'max:20'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->user_id)],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'id_pembimbing' => ['nullable', 'integer', 'exists:tb_pembimbing,id_pembimbing'],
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
            'nama_siswa.required' => 'Nama siswa wajib diisi.',
            'nama_siswa.min' => 'Nama siswa minimal 3 karakter.',
            'rombel.required' => 'Rombel wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'id_pembimbing.exists' => 'Pembimbing Siswa yang dipilih tidak ditemukan.',
        ];
    }
}
