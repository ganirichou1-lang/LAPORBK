<?php

namespace App\Services;

use App\Models\LaporanBk;
use App\Models\SuratPanggilan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Membuat surat panggilan orang tua sekaligus mencatatnya sebagai tindak lanjut laporan (satu transaksi).
 */
class SuratPanggilanService
{
    private const ROMAN_MONTHS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly CaseService $cases) {}

    /**
     * Membuat surat panggilan orang tua sekaligus mencatatnya sebagai tindak lanjut.
     *
     * @param  array{nama_orang_tua: string, hubungan: string, tanggal: string, jam: string, tempat: string, keperluan: string}  $data
     */
    public function create(LaporanBk $report, array $data): SuratPanggilan
    {
        $meetingAt = CarbonImmutable::parse($data['tanggal'].' '.$data['jam']);

        return DB::transaction(function () use ($report, $data, $meetingAt): SuratPanggilan {
            $followUp = $this->cases->addFollowUp($report, [
                'tanggal_tindak_lanjut' => $meetingAt->toDateTimeString(),
                'bentuk_tindakan' => 'Pemanggilan orang tua ('.$data['hubungan'].' – '.trim($data['nama_orang_tua']).'): '
                    .Str::limit(trim($data['keperluan']), 120),
            ]);

            return $report->suratPanggilan()->create([
                'id_tindak_lanjut' => $followUp->id_tindak_lanjut,
                'nomor_surat' => $this->nextNumber(),
                'nama_orang_tua' => trim($data['nama_orang_tua']),
                'hubungan' => $data['hubungan'],
                'waktu_pertemuan' => $meetingAt,
                'tempat' => trim($data['tempat']),
                'keperluan' => trim($data['keperluan']),
            ]);
        });
    }

    /**
     * Nomor surat berurutan per tahun, misalnya "007/BK/SMK-WK/XI/2026".
     */
    private function nextNumber(): string
    {
        $now = now();
        $sequence = SuratPanggilan::query()->whereYear('created_at', $now->year)->lockForUpdate()->count() + 1;

        do {
            $number = sprintf('%03d/BK/SMK-WK/%s/%d', $sequence, self::ROMAN_MONTHS[$now->month - 1], $now->year);
            $sequence++;
        } while (SuratPanggilan::query()->where('nomor_surat', $number)->exists());

        return $number;
    }
}
