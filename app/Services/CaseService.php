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
    /**
     * @param  array{status_kasus: string, category_ids: list<int>, catatan_spesifik?: ?string}  $data
     */
    public function updateCase(LaporanBk $report, array $data): LaporanBk
    {
        return DB::transaction(function () use ($report, $data): LaporanBk {
            $selected = collect($data['category_ids'])->map(fn ($id) => (int) $id)->unique()->values();
            $note = filled($data['catatan_spesifik'] ?? null) ? trim($data['catatan_spesifik']) : null;

            $report->detail()->whereNotIn('id_kategori', $selected)->delete();

            $existing = $report->detail()->pluck('id_kategori')->map(fn ($id) => (int) $id);

            foreach ($selected->diff($existing) as $categoryId) {
                $report->detail()->create(['id_kategori' => $categoryId]);
            }

            $report->detail()->update(['catatan_spesifik' => $note]);
            $report->update(['status_kasus' => StatusKasus::from($data['status_kasus'])]);

            return $report->refresh();
        });
    }

    /**
     * @param  array{tanggal_tindak_lanjut: string, bentuk_tindakan: string, hasil_tindak_lanjut?: ?string}  $data
     */
    public function addFollowUp(LaporanBk $report, array $data): TindakLanjut
    {
        return DB::transaction(function () use ($report, $data): TindakLanjut {
            $followUp = $report->tindakLanjut()->create([
                'tanggal_tindak_lanjut' => $data['tanggal_tindak_lanjut'],
                'bentuk_tindakan' => trim($data['bentuk_tindakan']),
                'hasil_tindak_lanjut' => filled($data['hasil_tindak_lanjut'] ?? null) ? trim($data['hasil_tindak_lanjut']) : null,
            ]);

            $this->advanceStatusIfNew($report);

            return $followUp;
        });
    }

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
