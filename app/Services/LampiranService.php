<?php

namespace App\Services;

use App\Models\LampiranLaporan;
use App\Models\LaporanBk;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Menyimpan lampiran bukti laporan di disk privat (storage/app/private), tidak dapat diakses langsung dari web.
 */
class LampiranService
{
    public const DISK = 'local';

    public const MAX_FILES = 3;

    /**
     * Menyimpan berkas dan barisnya sekaligus. Jika penyimpanan gagal di tengah jalan,
     * berkas yang sudah tertulis dihapus kembali dan transaksi dibatalkan.
     *
     * @param  array<int, UploadedFile>  $files
     * @return list<LampiranLaporan>
     */
    /**
     * Menjalankan proses store.
     */
    public function store(LaporanBk $report, array $files, ?User $uploader): array
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($report, $files, $uploader, &$storedPaths): array {
                $saved = [];

                foreach ($files as $file) {
                    $path = $file->store('lampiran-laporan/'.$report->id_laporan, self::DISK);
                    throw_if($path === false, new \RuntimeException('Lampiran gagal disimpan.'));
                    $storedPaths[] = $path;

                    $saved[] = $report->lampiran()->create([
                        'user_id' => $uploader?->id,
                        'nama_file' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'path' => $path,
                        'mime' => (string) $file->getMimeType(),
                        'ukuran' => (int) $file->getSize(),
                    ]);
                }

                return $saved;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($storedPaths);

            throw $exception;
        }
    }

    /** Menghapus baris lampiran beserta berkasnya. */
    public function delete(LampiranLaporan $attachment): void
    {
        DB::transaction(function () use ($attachment): void {
            $attachment->delete();
            Storage::disk(self::DISK)->delete($attachment->path);
        });
    }

    /** Sisa jumlah lampiran yang masih boleh diunggah. */
    public function remainingSlots(LaporanBk $report): int
    {
        return max(0, self::MAX_FILES - $report->lampiran()->count());
    }
}
