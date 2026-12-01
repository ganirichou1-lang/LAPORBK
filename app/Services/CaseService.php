<?php

namespace App\Services;

use App\Enums\StatusKasus;
use App\Models\LaporanBk;
use App\Models\TindakLanjut;
use Illuminate\Support\Facades\DB;
use Throwable;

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
    /**
     * Menjalankan proses update case.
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
    /**
     * Menjalankan proses add follow up.
     */
    public function addFollowUp(LaporanBk $report, array $data): TindakLanjut
    {
        // SQL mentah (dulu ORM: DB::transaction + $report->tindakLanjut()->create() + update status).
        // Kedua langkah harus berhasil bersama: jika salah satu gagal, semuanya di-ROLLBACK.
        // Trigger trg_tindak_lanjut_update_status juga mengubah status baru → diproses saat INSERT,
        // dan trigger trg_laporan_status_activity mencatat perubahan status ke tb_activity_log.
        DB::beginTransaction(); // START TRANSACTION

        try {
            DB::insert(
                'INSERT INTO tb_tindak_lanjut (id_laporan, tanggal_tindak_lanjut, bentuk_tindakan, hasil_tindak_lanjut)
                 VALUES (?, ?, ?, ?)',
                [
                    $report->id_laporan,
                    (new TindakLanjut)->fromDateTime($data['tanggal_tindak_lanjut']), // format Y-m-d H:i:s, sama seperti ORM
                    trim($data['bentuk_tindakan']),
                    filled($data['hasil_tindak_lanjut'] ?? null) ? trim($data['hasil_tindak_lanjut']) : null,
                ]
            );
            $followUpId = (int) DB::getPdo()->lastInsertId();

            DB::update(
                'UPDATE tb_laporan_bk SET status_kasus = ? WHERE id_laporan = ? AND status_kasus = ?',
                [StatusKasus::Diproses->value, $report->id_laporan, StatusKasus::Baru->value]
            );

            DB::commit(); // COMMIT
        } catch (Throwable $exception) {
            DB::rollBack(); // ROLLBACK

            throw $exception;
        }

        $report->refresh(); // status terbaru (diproses) ikut terbaca di objek $report
        $followUp = TindakLanjut::query()->findOrFail($followUpId);

        $this->notifier->followUpAdded($followUp);

        return $followUp;
    }

    /** Mencatat hasil sebuah tindak lanjut. */
    public function recordFollowUpResult(TindakLanjut $followUp, string $result): TindakLanjut
    {
        $followUp->update(['hasil_tindak_lanjut' => trim($result)]);

        return $followUp;
    }
}
