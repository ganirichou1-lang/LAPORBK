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

    public function label(): string
    {
        return match ($this) {
            self::Terlaksana => 'Terlaksana',
            self::Terjadwal => 'Terjadwal',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Terlaksana => 'success',
            self::Terjadwal => 'warning',
        };
    }
}
