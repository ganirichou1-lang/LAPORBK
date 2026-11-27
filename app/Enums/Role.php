<?php

namespace App\Enums;

/**
 * Peran pengguna: siswa atau Guru BK.
 */
enum Role: string
{
    case Siswa = 'siswa';
    case GuruBk = 'guru_bk';

    /** Teks yang ditampilkan ke pengguna. */
    public function label(): string
    {
        return match ($this) {
            self::Siswa => 'Siswa',
            self::GuruBk => 'Guru BK',
        };
    }
}
