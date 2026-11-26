<?php

namespace App\Policies;

use App\Enums\StatusKonsultasi;
use App\Models\Konsultasi;
use App\Models\User;

class KonsultasiPolicy
{
    public function create(User $user): bool
    {
        return $user->isSiswa() && $user->siswa !== null;
    }

    /** Hanya siswa pemilik atau Guru BK yang ditunjuk. */
    public function view(User $user, Konsultasi $consultation): bool
    {
        if ($user->isSiswa()) {
            return $user->siswa !== null && (int) $consultation->nis === (int) $user->siswa->nis;
        }

        if ($user->isGuruBk()) {
            return $user->guruBk !== null && (int) $consultation->id_guru_bk === (int) $user->guruBk->id_guru_bk;
        }

        return false;
    }

    public function manage(User $user, Konsultasi $consultation): bool
    {
        return $user->isGuruBk() && $this->view($user, $consultation);
    }

    public function cancel(User $user, Konsultasi $consultation): bool
    {
        return $user->isSiswa()
            && $this->view($user, $consultation)
            && $consultation->status_konsultasi === StatusKonsultasi::Menunggu;
    }

    public function writeResult(User $user, Konsultasi $consultation): bool
    {
        return $this->manage($user, $consultation) && ! $consultation->isClosed();
    }
}
