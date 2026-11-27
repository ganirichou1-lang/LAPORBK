<?php

namespace App\Enums;

/**
 * Metode konsultasi: online (lewat chat) atau tatap muka.
 */
enum MetodeKonsultasi: string
{
    case Online = 'online';
    case TatapMuka = 'tatap_muka';

    /** Teks yang ditampilkan ke pengguna. */
    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::TatapMuka => 'Tatap muka',
        };
    }

    /** Nama ikon untuk status ini. */
    public function icon(): string
    {
        return match ($this) {
            self::Online => 'video',
            self::TatapMuka => 'pin',
        };
    }
}
