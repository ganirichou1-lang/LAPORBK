<?php

namespace App\Http\Requests\Master;

use App\Models\Pembimbing;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi ubah data Pembimbing Siswa.
 */
class UpdatePembimbingRequest extends FormRequest
{
    /** Siapa yang boleh mengirim formulir ini. */
    public function authorize(): bool
    {
        return $this->user()?->can('manageMasterData') ?? false;
    }

    /** Merapikan masukan (trim, huruf besar/kecil) sebelum divalidasi. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_pembimbing' => trim((string) $this->input('nama_pembimbing')),
            'rayon' => Str::squish((string) $this->input('rayon')),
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
        /** @var Pembimbing $mentor */
        $mentor = $this->route('mentor');

        return [
            'nama_pembimbing' => ['required', 'string', 'min:3', 'max:100'],
            'rayon' => ['required', 'string', 'max:50', Rule::unique('tb_pembimbing', 'rayon')->ignore($mentor->id_pembimbing, 'id_pembimbing')],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($mentor->user_id)],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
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
            'nama_pembimbing.required' => 'Nama Pembimbing Siswa wajib diisi.',
            'nama_pembimbing.min' => 'Nama Pembimbing Siswa minimal 3 karakter.',
            'rayon.required' => 'Rayon wajib diisi.',
            'rayon.unique' => 'Rayon ini sudah memiliki Pembimbing Siswa.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }
}
