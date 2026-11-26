<?php

namespace App\Enums;

use App\Contracts\Badgeable;

enum StatusKasus: string implements Badgeable
{
    case Baru = 'baru';
    case Diproses = 'diproses';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Baru',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Baru => 'warning',
            self::Diproses => 'info',
            self::Selesai => 'success',
        };
    }

    /** @return list<string> */
    public static function aktifValues(): array
    {
        return [self::Baru->value, self::Diproses->value];
    }
}
