<?php

namespace App\Policies;

use App\Models\LaporanBk;
use App\Models\User;

class LaporanBkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isGuruBk() && $user->guruBk !== null;
    }

    public function create(User $user): bool
    {
        return ($user->isSiswa() && $user->siswa !== null)
            || ($user->isGuruBk() && $user->guruBk !== null);
    }

    public function view(User $user, LaporanBk $report): bool
    {
        if ($user->isSiswa()) {
            return $user->siswa !== null
                && (int) $report->nis === (int) $user->siswa->nis;
        }

        return $user->isGuruBk()
            && $user->guruBk !== null
            && (int) $report->id_guru_bk === (int) $user->guruBk->id_guru_bk;
    }

    public function manage(User $user, LaporanBk $report): bool
    {
        return $user->isGuruBk() && $this->view($user, $report);
    }
}
