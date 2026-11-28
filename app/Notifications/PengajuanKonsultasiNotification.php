<?php

namespace App\Notifications;

use App\Models\Konsultasi;

/**
 * Ke Guru BK saat siswa mengajukan konsultasi baru atau membatalkan pengajuannya.
 */
class PengajuanKonsultasiNotification extends BkNotification
{
    /** Konsultasi terkait; $cancelled = true bila siswa membatalkan. */
    public function __construct(public Konsultasi $consultation, public bool $cancelled = false) {}

    /** Judul notifikasi yang tampil di lonceng. */
    protected function title(): string
    {
        $student = $this->consultation->siswa?->nama_siswa ?? 'Siswa';

        return $this->cancelled
            ? $student.' membatalkan pengajuan konsultasi'
            : 'Pengajuan konsultasi dari '.$student;
    }

    /** Isi singkat notifikasi. */
    protected function message(): string
    {
        return str($this->consultation->topik_konsultasi)->limit(70)
            .($this->consultation->jadwal_konsultasi ? ' · '.$this->consultation->jadwal_konsultasi->translatedFormat('D, j M · H.i') : '');
    }

    /** Halaman yang dibuka saat notifikasi diklik. */
    protected function url(): string
    {
        return route('consultations.index', array_filter([
            'tanggal' => $this->consultation->jadwal_konsultasi?->toDateString(),
        ]), absolute: false);
    }

    /** Ikon notifikasi. */
    protected function icon(): string
    {
        return $this->cancelled ? 'x' : 'calendar';
    }
}
