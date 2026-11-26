<?php

namespace App\Services;

use App\Enums\StatusOnline;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    public function changePassword(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword): void {
            $user->update(['password' => $newPassword]);

            // Tabel siswa menyimpan salinan hash kata sandi; jaga agar tetap sinkron.
            $user->siswa?->update(['password' => $user->password]);
        });
    }

    public function setPresence(User $user, StatusOnline $status): void
    {
        abort_unless($user->guruBk, 403, 'Profil Guru BK belum terhubung dengan akun ini.');

        $user->guruBk->update(['status_online' => $status]);
    }
}
