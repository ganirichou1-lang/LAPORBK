<?php

namespace App\Notifications;

use App\Enums\StatusKonsultasi;
use App\Models\Konsultasi;

/**
 * Ke siswa saat pengajuan konsultasinya diterima, dijadwalkan ulang, dibatalkan, atau hasilnya tersedia.
 */
class StatusKonsultasiNotification extends BkNotification
{
    /** Konsultasi terkait; $rescheduled = true bila hanya jadwalnya yang berubah; $reason = alasan perubahan jadwal. */
    public function __construct(
        public Konsultasi $consultation,
        public bool $rescheduled = false,
        public ?string $reason = null,
    ) {}

    /** Judul notifikasi yang tampil di lonceng. */
    protected function title(): string
    {
        return match (true) {
            $this->consultation->status_konsultasi === StatusKonsultasi::Selesai => 'Hasil konsultasimu sudah tersedia',
            $this->consultation->status_konsultasi === StatusKonsultasi::Dibatalkan => 'Konsultasimu dibatalkan Guru BK',
            $this->rescheduled => 'Jadwal konsultasimu diubah',
            default => 'Pengajuan konsultasimu diterima',
        };
    }

    /** Isi singkat notifikasi. */
    protected function message(): string
    {
        return str($this->consultation->topik_konsultasi)->limit(60)
            .' · '.($this->consultation->guruBk?->nama_guru ?? 'Guru BK')
            .($this->consultation->jadwal_konsultasi ? ' · '.$this->consultation->jadwal_konsultasi->translatedFormat('D, j M · H.i') : '')
            .($this->reason ? ' · Alasan: '.str($this->reason)->limit(100) : '');
    }

    /** Halaman yang dibuka saat notifikasi diklik. */
    protected function url(): string
    {
        return $this->consultation->status_konsultasi === StatusKonsultasi::Selesai
            ? route('consultations.result', $this->consultation, absolute: false)
            : route('consultations.index', absolute: false);
    }

    /** Ikon notifikasi. */
    protected function icon(): string
    {
        return match ($this->consultation->status_konsultasi) {
            StatusKonsultasi::Selesai => 'check-circle',
            StatusKonsultasi::Dibatalkan => 'x',
            default => 'calendar',
        };
    }
}
