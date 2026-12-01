<?php

namespace App\Http\Requests\Master;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Validasi tambah siswa di master data.
 */
class StoreStudentRequest extends FormRequest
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
            'nis' => ['required', 'integer', 'min:1', 'max:2147483647', 'unique:tb_siswa,nis'],
            'nama_siswa' => ['required', 'string', 'min:3', 'max:100'],
            'rombel' => ['required', 'string', 'max:20'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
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
            'nis.required' => 'NIS wajib diisi.',
            'nis.integer' => 'NIS harus berupa angka.',
            'nis.unique' => 'NIS sudah terdaftar.',
            'nama_siswa.required' => 'Nama siswa wajib diisi.',
            'nama_siswa.min' => 'Nama siswa minimal 3 karakter.',
            'rombel.required' => 'Rombel wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'id_pembimbing.exists' => 'Pembimbing Siswa yang dipilih tidak ditemukan.',
        ];
    }
}
