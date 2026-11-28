<?php

namespace App\Notifications;

use App\Models\TindakLanjut;

/**
 * Ke siswa terkait saat Guru BK menambahkan tindak lanjut pada laporannya.
 */
class TindakLanjutBaruNotification extends BkNotification
{
    /** Tindak lanjut yang baru ditambahkan. */
    public function __construct(public TindakLanjut $followUp) {}

    /** Judul notifikasi yang tampil di lonceng. */
    protected function title(): string
    {
        return 'Tindak lanjut baru untuk laporanmu';
    }

    /** Isi singkat notifikasi. */
    protected function message(): string
    {
        return $this->followUp->laporan->kode().' · '.str($this->followUp->bentuk_tindakan)->limit(70)
            .($this->followUp->tanggal_tindak_lanjut ? ' · '.$this->followUp->tanggal_tindak_lanjut->translatedFormat('j M Y') : '');
    }

    /** Halaman yang dibuka saat notifikasi diklik. */
    protected function url(): string
    {
        return route('reports.followups.index', $this->followUp->laporan, absolute: false);
    }

    /** Ikon notifikasi. */
    protected function icon(): string
    {
        return 'clipboard';
    }
}
