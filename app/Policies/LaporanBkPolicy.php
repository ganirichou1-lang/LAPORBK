<?php

namespace App\Policies;

use App\Enums\StatusKasus;
use App\Models\LaporanBk;
use App\Models\User;

/**
 * Aturan hak akses laporan BK (lihat, kelola, proses, ubah, lampiran).
 */
class LaporanBkPolicy
{
    /** Hanya Guru BK yang boleh melihat & mengekspor rekap laporan. */
    public function viewAny(User $user): bool
    {
        return $user->isGuruBk() && $user->guruBk !== null;
    }

    /** Siswa atau Guru BK dengan profil tertaut boleh membuat laporan. */
    public function create(User $user): bool
    {
        return ($user->isSiswa() && $user->siswa !== null)
            || ($user->isGuruBk() && $user->guruBk !== null);
    }

    /** Siswa terkait atau Guru BK yang dituju boleh melihat laporan. */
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

    /** Hanya Guru BK yang dituju yang boleh menangani laporan. */
    public function manage(User $user, LaporanBk $report): bool
    {
        return $user->isGuruBk() && $this->view($user, $report);
    }

    /**
     * Guru BK yang dituju dapat melanjutkan laporan berstatus "baru" atau "dibaca" ke tahap "diproses",
     * termasuk aduan dari siswa.
     */
    public function process(User $user, LaporanBk $report): bool
    {
        return $this->manage($user, $report)
            && in_array($report->status_kasus, [StatusKasus::Baru, StatusKasus::Dibaca], true);
    }

    /**
     * Menambah lampiran bukti: pihak pembuat laporan (siswa pelapor, atau Guru BK pada laporan buatannya),
     * selama laporan belum selesai.
     */
    public function attach(User $user, LaporanBk $report): bool
    {
        if ($report->status_kasus === StatusKasus::Selesai || ! $this->view($user, $report)) {
            return false;
        }

        return $report->dibuatGuru() ? $user->isGuruBk() : $user->isSiswa();
    }

    /**
     * Status, kategori, catatan, dan kesimpulan hanya boleh diubah pada laporan yang dibuat oleh Guru BK itu sendiri.
     * Aduan dari siswa bersifat hanya-baca bagi Guru BK.
     */
    public function edit(User $user, LaporanBk $report): bool
    {
        return $this->manage($user, $report) && $report->dibuatGuru();
    }
}
