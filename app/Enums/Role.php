<?php

namespace App\Enums;

enum Role: string
{
    case Siswa = 'siswa';
    case GuruBk = 'guru_bk';

    public function label(): string
    {
        return match ($this) {
            self::Siswa => 'Siswa',
            self::GuruBk => 'Guru BK',
        };
    }
}
