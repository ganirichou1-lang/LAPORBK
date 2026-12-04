<?php

namespace App\Notifications;

use App\Models\Rujukan;

/**
 * Ke Pembimbing Siswa saat Guru BK menitipkan surat panggilan orang tua untuk siswa bimbingannya.
 */
class RujukanBaruNotification extends BkNotification
{
    /** Rujukan (surat titipan) yang baru dibuat. */
    public function __construct(public Rujukan $referral) {}

    /** Judul notifikasi yang tampil di lonceng. */
    protected function title(): string
    {
        return 'Surat panggilan orang tua untuk diteruskan';
    }

    /** Isi singkat notifikasi. */
    protected function message(): string
    {
        $student = $this->referral->siswaDipanggil();

        return ($student?->nama_siswa ?? 'Siswa').' · '.($student?->rombel ?? '-')
            .' · Panggilan '.$this->referral->tanggal_panggilan->translatedFormat('j M Y, H.i');
    }

    /** Halaman yang dibuka saat notifikasi diklik. */
    protected function url(): string
    {
        return route('referrals.index', absolute: false).'#rujukan-'.$this->referral->id_rujukan;
    }

    /** Ikon notifikasi. */
    protected function icon(): string
    {
        return 'mail';
    }
}
