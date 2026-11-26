<?php

namespace App\Enums;

enum SumberLaporan: string
{
    case Siswa = 'siswa';
    case GuruBk = 'guru_bk';

    public function label(): string
    {
        return match ($this) {
            self::Siswa => 'Aduan siswa',
            self::GuruBk => 'Laporan Guru BK',
        };
    }
}
