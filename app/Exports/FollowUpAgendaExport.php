<?php

namespace App\Exports;

use App\Models\TindakLanjut;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Ekspor Excel agenda tindak lanjut (Maatwebsite Excel).
 */
class FollowUpAgendaExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * Menerima daftar tindak lanjut yang akan diekspor.
     *
     * @param  Collection<int, TindakLanjut>  $followUps  Sudah difilter & dimuat relasinya (laporan.siswa).
     */
    /**
     * Menjalankan proses   construct.
     */
    public function __construct(private readonly Collection $followUps) {}

    /** Data tindak lanjut yang diekspor. */
    public function collection(): Collection
    {
        return $this->followUps;
    }

    /**
     * Judul kolom Excel.
     *
     * @return list<string>
     */
    /**
     * Menjalankan proses headings.
     */
    public function headings(): array
    {
        return ['Kode Laporan', 'Nama Siswa', 'NIS', 'Rombel', 'Tanggal', 'Bentuk Tindakan', 'Status', 'Hasil'];
    }

    /**
     * Mengubah satu tindak lanjut menjadi satu baris Excel (termasuk penanda terlambat).
     *
     * @param  TindakLanjut  $followUp
     * @return list<mixed>
     */
    /**
     * Menjalankan proses map.
     */
    public function map($followUp): array
    {
        $isLate = $followUp->hasil_tindak_lanjut === null
            && $followUp->tanggal_tindak_lanjut?->lt(now()->startOfDay());

        return [
            $followUp->laporan?->kode() ?? '-',
            $followUp->laporan?->siswa?->nama_siswa ?? '-',
            $followUp->laporan?->nis ?? '-',
            $followUp->laporan?->siswa?->rombel ?? '-',
            $followUp->tanggal_tindak_lanjut?->format('d/m/Y') ?? '-',
            $followUp->bentuk_tindakan,
            $isLate ? 'Terlambat' : $followUp->status()->label(),
            $followUp->hasil_tindak_lanjut ?? '-',
        ];
    }
}
