<?php

namespace App\Notifications;

use App\Models\LaporanBk;

/**
 * Laporan baru: ke Guru BK saat siswa mengirim aduan, atau ke siswa saat Guru BK membuat laporan terkait dirinya.
 */
class LaporanBaruNotification extends BkNotification
{
    /** Laporan yang baru dibuat. */
    public function __construct(public LaporanBk $report) {}

    /** Judul notifikasi yang tampil di lonceng. */
    protected function title(): string
    {
        return $this->report->dibuatGuru()
            ? 'Guru BK membuat laporan terkait kamu'
            : 'Aduan baru dari '.($this->report->siswa?->nama_siswa ?? 'siswa');
    }

    /** Isi singkat notifikasi. */
    protected function message(): string
    {
        return $this->report->kode().' · '.str($this->report->isi_laporan)->limit(90);
    }

    /** Halaman yang dibuka saat notifikasi diklik. */
    protected function url(): string
    {
        return route('reports.show', $this->report, absolute: false);
    }

    /** Ikon notifikasi. */
    protected function icon(): string
    {
        return 'file-text';
    }
}
