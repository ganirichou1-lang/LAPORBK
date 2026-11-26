<?php

namespace App\Enums;

use App\Contracts\Badgeable;

enum StatusKonsultasi: string implements Badgeable
{
    case Menunggu = 'menunggu';
    case Berlangsung = 'berlangsung';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Berlangsung => 'Berlangsung',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Menunggu => 'warning',
            self::Berlangsung => 'info',
            self::Selesai => 'success',
            self::Dibatalkan => 'neutral',
        };
    }

    /** Status yang masih memakai slot jadwal Guru BK. */
    public static function aktif(): array
    {
        return [self::Menunggu, self::Berlangsung];
    }

    /** @return list<string> */
    public static function aktifValues(): array
    {
        return array_map(fn (self $s) => $s->value, self::aktif());
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Selesai, self::Dibatalkan], true);
    }
}
