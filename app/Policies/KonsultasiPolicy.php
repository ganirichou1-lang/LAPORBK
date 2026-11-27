<?php

namespace App\Policies;

use App\Enums\StatusKonsultasi;
use App\Models\Konsultasi;
use App\Models\User;

/**
 * Aturan hak akses konsultasi (siapa boleh melihat, mengelola, membatalkan).
 */
class KonsultasiPolicy
{
    /** Hanya siswa dengan profil tertaut yang boleh mengajukan konsultasi. */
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

    /** Hanya Guru BK yang dituju yang boleh mengelola konsultasi. */
    public function manage(User $user, Konsultasi $consultation): bool
    {
        return $user->isGuruBk() && $this->view($user, $consultation);
    }

    /** Siswa pemilik boleh membatalkan selama masih menunggu. */
    public function cancel(User $user, Konsultasi $consultation): bool
    {
        return $user->isSiswa()
            && $this->view($user, $consultation)
            && $consultation->status_konsultasi === StatusKonsultasi::Menunggu;
    }

    /** Guru BK yang dituju boleh menulis hasil selama konsultasi belum ditutup. */
    public function writeResult(User $user, Konsultasi $consultation): bool
    {
        return $this->manage($user, $consultation) && ! $consultation->isClosed();
    }
}
