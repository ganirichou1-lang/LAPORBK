<?php

namespace App\Services;

use App\Enums\StatusKasus;
use App\Models\LaporanBk;
use App\Models\TindakLanjut;
use Illuminate\Support\Facades\DB;

/**
 * Pengelolaan kasus BK oleh Guru BK: detail kasus dan linimasa tindak lanjut.
 */
class CaseService
{
    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly NotifikasiService $notifier) {}

    /**
     * Menandai aduan siswa berstatus "baru" menjadi "dibaca" saat pertama kali dibuka Guru BK yang dituju.
     */
    public function markAsRead(LaporanBk $report): void
    {
        if ($report->status_kasus === StatusKasus::Baru && ! $report->dibuatGuru()) {
            $report->update(['status_kasus' => StatusKasus::Dibaca]);
            $this->notifier->reportStatusChanged($report);
        }
    }

    /**
     * Melanjutkan laporan ke tahap "diproses" (penanganan melalui tindak lanjut).
     */
    public function processCase(LaporanBk $report): LaporanBk
    {
        $report->update(['status_kasus' => StatusKasus::Diproses]);
        $this->notifier->reportStatusChanged($report);

        return $report;
    }

    /**
     * Menyelesaikan laporan: status "selesai", kesimpulan, dan tanggal selesai disimpan bersamaan.
     */
    public function completeCase(LaporanBk $report, string $conclusion): LaporanBk
    {
        $report->update([
            'status_kasus' => StatusKasus::Selesai,
            'kesimpulan_laporan' => trim($conclusion),
            'tanggal_selesai' => now(),
        ]);
        $this->notifier->reportStatusChanged($report);

        return $report;
    }

    /**
     * Memperbarui detail kasus (kategori, catatan, status, kesimpulan) dalam satu transaksi.
     *
     * @param  array{status_kasus: string, category_ids: list<int>, catatan_spesifik?: ?string, kesimpulan_laporan?: ?string}  $data
     */
    public function updateCase(LaporanBk $report, array $data): LaporanBk
    {
        $previousStatus = $report->status_kasus;

        $updated = DB::transaction(function () use ($report, $data): LaporanBk {
            $selected = collect($data['category_ids'])->map(fn ($id) => (int) $id)->unique()->values();
            $note = filled($data['catatan_spesifik'] ?? null) ? trim($data['catatan_spesifik']) : null;

            $report->detail()->whereNotIn('id_kategori', $selected)->delete();

            $existing = $report->detail()->pluck('id_kategori')->map(fn ($id) => (int) $id);

            foreach ($selected->diff($existing) as $categoryId) {
                $report->detail()->create(['id_kategori' => $categoryId]);
            }

            $report->detail()->update(['catatan_spesifik' => $note]);
            $status = StatusKasus::from($data['status_kasus']);

            $report->update([
                'status_kasus' => $status,
                'kesimpulan_laporan' => $status === StatusKasus::Selesai ? trim((string) $data['kesimpulan_laporan']) : null,
                'tanggal_selesai' => $status === StatusKasus::Selesai ? ($report->tanggal_selesai ?? now()) : null,
            ]);

            return $report->refresh();
        });

        if ($updated->status_kasus !== $previousStatus) {
            $this->notifier->reportStatusChanged($updated);
        }

        return $updated;
    }

    /**
     * Menambah tindak lanjut pada laporan; laporan "baru" otomatis menjadi "diproses".
     *
     * @param  array{tanggal_tindak_lanjut: string, bentuk_tindakan: string, hasil_tindak_lanjut?: ?string}  $data
     */
    public function addFollowUp(LaporanBk $report, array $data): TindakLanjut
    {
        $followUp = DB::transaction(function () use ($report, $data): TindakLanjut {
            $followUp = $report->tindakLanjut()->create([
                'tanggal_tindak_lanjut' => $data['tanggal_tindak_lanjut'],
                'bentuk_tindakan' => trim($data['bentuk_tindakan']),
                'hasil_tindak_lanjut' => filled($data['hasil_tindak_lanjut'] ?? null) ? trim($data['hasil_tindak_lanjut']) : null,
            ]);

            $this->advanceStatusIfNew($report);

            return $followUp;
        });

        $this->notifier->followUpAdded($followUp);

        return $followUp;
    }

    /** Mencatat hasil sebuah tindak lanjut. */
    public function recordFollowUpResult(TindakLanjut $followUp, string $result): TindakLanjut
    {
        $followUp->update(['hasil_tindak_lanjut' => trim($result)]);

        return $followUp;
    }

    /** Kasus yang mulai didampingi otomatis berpindah dari "baru" menjadi "diproses". */
    private function advanceStatusIfNew(LaporanBk $report): void
    {
        if ($report->status_kasus === StatusKasus::Baru) {
            $report->update(['status_kasus' => StatusKasus::Diproses]);
        }
    }
}
