<?php

namespace App\Notifications;

use App\Enums\StatusRujukan;
use App\Models\Rujukan;

/**
 * Ke Guru BK saat Pembimbing Siswa mengonfirmasi surat panggilan diterima atau sudah diserahkan ke orang tua.
 */
class StatusRujukanNotification extends BkNotification
{
    /** Rujukan yang statusnya berubah. */
    public function __construct(public Rujukan $referral) {}

    /** Judul notifikasi yang tampil di lonceng. */
    protected function title(): string
    {
        return $this->referral->status_rujukan === StatusRujukan::Diserahkan
            ? 'Surat panggilan sudah sampai ke orang tua'
            : 'Surat panggilan diterima Pembimbing Siswa';
    }

    /** Isi singkat notifikasi. */
    protected function message(): string
    {
        return ($this->referral->surat?->nomor_surat ?? 'Surat panggilan')
            .' · '.($this->referral->siswaDipanggil()?->nama_siswa ?? 'Siswa')
            .' · '.($this->referral->pembimbing?->nama_pembimbing ?? 'Pembimbing Siswa');
    }

    /** Halaman yang dibuka saat notifikasi diklik. */
    protected function url(): string
    {
        return route('reports.followups.index', $this->referral->id_laporan, absolute: false);
    }

    /** Ikon notifikasi. */
    protected function icon(): string
    {
        return $this->referral->status_rujukan === StatusRujukan::Diserahkan ? 'check-circle' : 'mail';
    }
}
