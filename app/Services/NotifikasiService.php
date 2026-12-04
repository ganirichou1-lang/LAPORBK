<?php

namespace App\Services;

use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\Rujukan;
use App\Models\TindakLanjut;
use App\Models\User;
use App\Notifications\BkNotification;
use App\Notifications\LaporanBaruNotification;
use App\Notifications\PengajuanKonsultasiNotification;
use App\Notifications\RujukanBaruNotification;
use App\Notifications\StatusKonsultasiNotification;
use App\Notifications\StatusLaporanNotification;
use App\Notifications\StatusRujukanNotification;
use App\Notifications\TindakLanjutBaruNotification;

/**
 * Menentukan siapa yang perlu diberi tahu pada setiap peristiwa BK, lalu mengirim notifikasinya.
 */
class NotifikasiService
{
    /** Laporan baru: beri tahu Guru BK (aduan siswa) atau siswa (laporan Guru BK). */
    public function reportCreated(LaporanBk $report): void
    {
        $report->loadMissing(['siswa.user', 'guruBk.user']);

        $this->send(
            $report->dibuatGuru() ? $report->siswa?->user : $report->guruBk?->user,
            new LaporanBaruNotification($report),
        );
    }

    /** Status laporan berubah: beri tahu siswa terkait. */
    public function reportStatusChanged(LaporanBk $report): void
    {
        $report->loadMissing(['siswa.user', 'guruBk']);

        $this->send($report->siswa?->user, new StatusLaporanNotification($report));
    }

    /** Tindak lanjut baru: beri tahu siswa terkait. */
    public function followUpAdded(TindakLanjut $followUp): void
    {
        $followUp->loadMissing('laporan.siswa.user');

        $this->send($followUp->laporan?->siswa?->user, new TindakLanjutBaruNotification($followUp));
    }

    /** Pengajuan baru/dibatalkan siswa: beri tahu Guru BK. */
    public function consultationRequested(Konsultasi $consultation, bool $cancelled = false): void
    {
        $consultation->loadMissing(['siswa', 'guruBk.user']);

        $this->send($consultation->guruBk?->user, new PengajuanKonsultasiNotification($consultation, $cancelled));
    }

    /** Konsultasi diterima/dijadwalkan ulang/dibatalkan/selesai: beri tahu siswa (beserta alasan bila jadwal diubah). */
    public function consultationUpdated(Konsultasi $consultation, bool $rescheduled = false, ?string $reason = null): void
    {
        $consultation->loadMissing(['siswa.user', 'guruBk']);

        $this->send($consultation->siswa?->user, new StatusKonsultasiNotification($consultation, $rescheduled, $reason));
    }

    /** Surat panggilan dititipkan ke Pembimbing Siswa: beri tahu Pembimbing Siswa tersebut. */
    public function referralCreated(Rujukan $referral): void
    {
        $referral->loadMissing(['pembimbing.user', 'laporan.siswa', 'surat.siswa']);

        $this->send($referral->pembimbing?->user, new RujukanBaruNotification($referral));
    }

    /** Pembimbing Siswa menerima / menyerahkan surat: beri tahu Guru BK yang membuat surat. */
    public function referralUpdated(Rujukan $referral): void
    {
        $referral->loadMissing(['surat.siswa', 'pembimbing', 'laporan.siswa', 'laporan.guruBk.user']);

        $this->send($referral->laporan?->guruBk?->user, new StatusRujukanNotification($referral));
    }

    /** Mengirim notifikasi bila penerimanya ada. */
    private function send(?User $recipient, BkNotification $notification): void
    {
        $recipient?->notify($notification);
    }
}
