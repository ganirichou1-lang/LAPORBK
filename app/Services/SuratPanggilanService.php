<?php

namespace App\Services;

use App\Models\LaporanBk;
use App\Models\SuratPanggilan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Membuat surat panggilan orang tua sekaligus mencatatnya sebagai tindak lanjut laporan (satu transaksi).
 * Surat tidak langsung ke orang tua: surat dititipkan ke Pembimbing Siswa (pembimbing rayon) siswa terlebih dahulu.
 */
/**
 * Mendefinisikan SuratPanggilanService beserta aturan dan perilakunya.
 */
class SuratPanggilanService
{
    private const ROMAN_MONTHS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(
        private readonly CaseService $cases,
        private readonly RujukanService $referrals,
    ) {}

    /**
     * Membuat surat panggilan orang tua, mencatatnya sebagai tindak lanjut, dan menitipkannya ke Pembimbing Siswa.
     *
     * @param  array{nama_orang_tua: string, hubungan: string, tanggal: string, jam: string, tempat: string, keperluan: string}  $data
     *
     * @throws ValidationException bila siswa belum memiliki Pembimbing Siswa
     */
    /**
     * Menjalankan proses create.
     */
    public function create(LaporanBk $report, array $data): SuratPanggilan
    {
        $mentor = $report->siswa?->pembimbing;

        if ($mentor === null) {
            throw ValidationException::withMessages([
                'pembimbing' => 'Siswa ini belum memiliki Pembimbing Siswa (rayon). Tetapkan dulu di Master Siswa, '
                    .'karena surat panggilan diserahkan ke orang tua lewat Pembimbing Siswa.',
            ]);
        }

        $meetingAt = CarbonImmutable::parse($data['tanggal'].' '.$data['jam']);

        return DB::transaction(function () use ($report, $data, $meetingAt, $mentor): SuratPanggilan {
            $followUp = $this->cases->addFollowUp($report, [
                'tanggal_tindak_lanjut' => $meetingAt->toDateTimeString(),
                'bentuk_tindakan' => 'Pemanggilan orang tua ('.$data['hubungan'].' – '.trim($data['nama_orang_tua']).'): '
                    .Str::limit(trim($data['keperluan']), 120),
            ]);

            $letter = $report->suratPanggilan()->create([
                'id_tindak_lanjut' => $followUp->id_tindak_lanjut,
                'nomor_surat' => $this->nextNumber(),
                'nama_orang_tua' => trim($data['nama_orang_tua']),
                'hubungan' => $data['hubungan'],
                'waktu_pertemuan' => $meetingAt,
                'tempat' => trim($data['tempat']),
                'keperluan' => trim($data['keperluan']),
            ]);

            $this->referrals->createForLetter($letter, $mentor);

            return $letter;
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
