<?php

namespace App\Enums;

use App\Contracts\Badgeable;

/**
 * Status laporan BK: Baru → Dibaca → Diproses → Selesai.
 */
enum StatusKasus: string implements Badgeable
{
    case Baru = 'baru';
    case Dibaca = 'dibaca';
    case Diproses = 'diproses';
    case Selesai = 'selesai';

    /** Teks yang ditampilkan ke pengguna. */
    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Baru',
            self::Dibaca => 'Dibaca',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
        };
    }

    /** Warna lencana (badge) untuk status ini. */
    public function tone(): string
    {
        return match ($this) {
            self::Baru => 'warning',
            self::Dibaca => 'neutral',
            self::Diproses => 'info',
            self::Selesai => 'success',
        };
    }

    /**
     * Nilai status yang masih aktif (belum selesai), untuk query whereIn.
     *
     * @return list<string>
     */
    /**
     * Menjalankan proses aktif values.
     */
    public static function aktifValues(): array
    {
        return [self::Baru->value, self::Dibaca->value, self::Diproses->value];
    }
}
