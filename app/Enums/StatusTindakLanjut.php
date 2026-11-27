<?php

namespace App\Enums;

use App\Contracts\Badgeable;

/**
 * Status turunan (tidak disimpan di database): ditentukan dari ada-tidaknya hasil tindak lanjut.
 */
enum StatusTindakLanjut: string implements Badgeable
{
    case Terlaksana = 'terlaksana';
    case Terjadwal = 'terjadwal';

    /** Teks yang ditampilkan ke pengguna. */
    public function label(): string
    {
        return match ($this) {
            self::Terlaksana => 'Terlaksana',
            self::Terjadwal => 'Terjadwal',
        };
    }

    /** Warna lencana (badge) untuk status ini. */
    public function tone(): string
    {
        return match ($this) {
            self::Terlaksana => 'success',
            self::Terjadwal => 'warning',
        };
    }
}
