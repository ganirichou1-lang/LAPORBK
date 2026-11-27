<?php

namespace App\Services;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pendaftaran akun siswa: membuat users + tb_siswa dalam satu transaksi.
 */
class StudentRegistrationService
{
    /** Membuat akun & data siswa sekaligus. */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'role' => 'siswa',
            ]);

            Siswa::create([
                'nis' => $data['nis'],
                'user_id' => $user->id,
                'nama_siswa' => $data['name'],
                'rombel' => $data['rombel'],
                'password' => $user->password,
            ]);

            return $user;
        });
    }
}
