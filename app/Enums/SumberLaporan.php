<?php

namespace App\Enums;

/**
 * Sumber laporan: aduan dari siswa atau laporan yang dibuat Guru BK.
 */
enum SumberLaporan: string
{
    case Siswa = 'siswa';
    case GuruBk = 'guru_bk';

    /** Teks yang ditampilkan ke pengguna. */
    public function label(): string
    {
        return match ($this) {
            self::Siswa => 'Aduan siswa',
            self::GuruBk => 'Laporan Guru BK',
        };
    }
}
