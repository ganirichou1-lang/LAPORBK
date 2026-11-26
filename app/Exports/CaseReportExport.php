<?php

namespace App\Exports;

use App\Models\LaporanBk;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CaseReportExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(private readonly ?int $teacherId) {}

    public function collection(): Collection
    {
        return LaporanBk::query()
            ->untukGuru($this->teacherId)
            ->with(['siswa', 'guruBk', 'detail.kategori', 'tindakLanjut'])
            ->latest('tanggal_laporan')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Kode Laporan',
            'Tanggal',
            'Sumber',
            'Nama Siswa',
            'NIS',
            'Rombel',
            'Guru BK',
            'Kategori',
            'Isi Laporan',
            'Status',
            'Jumlah Tindak Lanjut',
        ];
    }

    public function map($report): array
    {
        return [
            $report->kode(),
            $report->tanggal_laporan?->format('d/m/Y') ?? '-',
            $report->sumber_laporan->label(),
            $report->siswa?->nama_siswa ?? '-',
            $report->nis,
            $report->siswa?->rombel ?? '-',
            $report->guruBk?->nama_guru ?? '-',
            $report->detail->pluck('kategori.nama_kategori')->filter()->unique()->implode(', '),
            $report->isi_laporan,
            $report->status_kasus?->label() ?? $report->status_kasus,
            $report->tindakLanjut->count(),
        ];
    }
}
