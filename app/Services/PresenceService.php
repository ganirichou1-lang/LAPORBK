<?php

namespace App\Services;

use App\Enums\StatusOnline;
use App\Models\GuruBk;

/**
 * Status online Guru BK yang otomatis.
 *
 * - Online  : Guru BK membuka/memakai website dalam {@see self::WINDOW_SECONDS} detik terakhir
 *             (setiap permintaan halaman + sinyal "masih di sini" dari browser setiap 45 detik).
 * - Offline : tidak ada aktivitas melewati batas waktu tersebut, atau Guru BK keluar (logout).
 */
/**
 * Mendefinisikan PresenceService beserta aturan dan perilakunya.
 */
class PresenceService
{
    /** Batas waktu tanpa aktivitas sebelum dianggap offline. */
    public const WINDOW_SECONDS = 120;

    /** Penulisan ke database dibatasi agar tidak terjadi di setiap permintaan. */
    private const WRITE_EVERY_SECONDS = 30;

    /** Mencatat bahwa Guru BK sedang aktif. */
    public function touch(GuruBk $teacher): void
    {
        $fresh = $teacher->terakhir_aktif?->gt(now()->subSeconds(self::WRITE_EVERY_SECONDS)) ?? false;

        if ($fresh && $teacher->status_online === StatusOnline::Online) {
            return;
        }

        $teacher->forceFill(['terakhir_aktif' => now(), 'status_online' => StatusOnline::Online])->save();
    }

    /** Menandai Guru BK offline seketika (dipakai saat logout). */
    public function goOffline(GuruBk $teacher): void
    {
        $teacher->forceFill(['status_online' => StatusOnline::Offline])->save();
    }

    /**
     * Menyelaraskan kolom status_online untuk Guru BK yang sudah tidak aktif (dijalankan scheduler tiap menit).
     *
     * @return int Jumlah Guru BK yang diubah menjadi offline.
     */
    /**
     * Menjalankan proses expire inactive.
     */
    public function expireInactive(): int
    {
        return GuruBk::query()
            ->where('status_online', StatusOnline::Online->value)
            ->where(fn ($query) => $query
                ->whereNull('terakhir_aktif')
                ->orWhere('terakhir_aktif', '<', now()->subSeconds(self::WINDOW_SECONDS)))
            ->update(['status_online' => StatusOnline::Offline->value]);
    }
}
