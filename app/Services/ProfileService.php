<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Logika akun pengguna (ganti kata sandi).
 */
class ProfileService
{
    /** Mengganti kata sandi dan menyinkronkan salinannya di tb_siswa. */
    public function changePassword(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword): void {
            $user->update(['password' => $newPassword]);

            // Tabel siswa menyimpan salinan hash kata sandi; jaga agar tetap sinkron.
            $user->siswa?->update(['password' => $user->password]);
        });
    }
}
