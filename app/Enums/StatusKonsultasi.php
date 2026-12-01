<?php

namespace App\Enums;

use App\Contracts\Badgeable;

/**
 * Status konsultasi: menunggu, berlangsung, selesai, atau dibatalkan.
 */
enum StatusKonsultasi: string implements Badgeable
{
    case Menunggu = 'menunggu';
    case Berlangsung = 'berlangsung';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    /** Teks yang ditampilkan ke pengguna. */
    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Berlangsung => 'Berlangsung',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Warna lencana (badge) untuk status ini. */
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

    /**
     * Nilai string dari status yang masih aktif, untuk query whereIn.
     *
     * @return list<string>
     */
    /**
     * Menjalankan proses aktif values.
     */
    public static function aktifValues(): array
    {
        return array_map(fn (self $s) => $s->value, self::aktif());
    }

    /** Konsultasi sudah ditutup (selesai atau dibatalkan). */
    public function isClosed(): bool
    {
        return in_array($this, [self::Selesai, self::Dibatalkan], true);
    }
}
