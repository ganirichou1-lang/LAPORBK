<?php

namespace App\Notifications;

use App\Enums\StatusKasus;
use App\Models\LaporanBk;

/**
 * Ke siswa terkait saat status laporannya berubah (dibaca, diproses, selesai).
 */
class StatusLaporanNotification extends BkNotification
{
    /** Laporan yang statusnya berubah. */
    public function __construct(public LaporanBk $report) {}

    /** Judul notifikasi yang tampil di lonceng. */
    protected function title(): string
    {
        return match ($this->report->status_kasus) {
            StatusKasus::Dibaca => 'Laporanmu sudah dibaca Guru BK',
            StatusKasus::Diproses => 'Laporanmu sedang diproses',
            StatusKasus::Selesai => 'Laporanmu selesai ditangani',
            default => 'Status laporanmu berubah',
        };
    }

    /** Isi singkat notifikasi. */
    protected function message(): string
    {
        return $this->report->kode().' · Status: '.($this->report->status_kasus?->label() ?? '-')
            .' · '.($this->report->guruBk?->nama_guru ?? 'Guru BK');
    }

    /** Halaman yang dibuka saat notifikasi diklik. */
    protected function url(): string
    {
        return $this->report->status_kasus === StatusKasus::Selesai
            ? route('reports.result', $this->report, absolute: false)
            : route('reports.show', $this->report, absolute: false);
    }

    /** Ikon notifikasi. */
    protected function icon(): string
    {
        return $this->report->status_kasus === StatusKasus::Selesai ? 'check-circle' : 'folder';
    }
}
