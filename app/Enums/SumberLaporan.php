<?php

namespace App\Enums;

/**
 * Mewakili asal atau sumber pembuatan laporan.
 *
 * Nilai enum disimpan sebagai teks agar mudah digunakan pada database
 * dan ditampilkan kembali dalam bentuk label yang ramah pengguna.
 */
/**
 * Mendefinisikan SumberLaporan beserta aturan dan perilakunya.
 */
enum SumberLaporan: string
{
    // Aduan yang dibuat langsung oleh siswa.
    case Siswa = 'siswa';

    // Laporan yang dibuat oleh Guru BK.
    case GuruBk = 'guru_bk';

    /**
     * Mengembalikan teks sumber laporan yang ditampilkan kepada pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::Siswa => 'Aduan siswa',
            self::GuruBk => 'Laporan Guru BK',
        };
    }
}
