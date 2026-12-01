<?php

namespace App\Enums;

use App\Contracts\Badgeable;

/**
 * Perjalanan surat panggilan orang tua lewat Pembimbing Siswa:
 * dikirim Guru BK (menunggu) → diterima Pembimbing Siswa → diserahkan ke orang tua.
 */
/**
 * Mendefinisikan StatusRujukan beserta aturan dan perilakunya.
 */
enum StatusRujukan: string implements Badgeable
{
    case Menunggu = 'menunggu';
    case Diterima = 'diterima';
    case Diserahkan = 'diserahkan';

    /** Teks yang ditampilkan ke pengguna. */
    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu PS',
            self::Diterima => 'Diterima PS',
            self::Diserahkan => 'Diserahkan ke ortu',
        };
    }

    /** Warna lencana (badge) untuk status ini. */
    public function tone(): string
    {
        return match ($this) {
            self::Menunggu => 'warning',
            self::Diterima => 'info',
            self::Diserahkan => 'success',
        };
    }

    /**
     * Nilai status yang belum sampai ke orang tua, untuk query whereIn.
     *
     * @return list<string>
     */
    /**
     * Menjalankan proses belum selesai values.
     */
    public static function belumSelesaiValues(): array
    {
        return [self::Menunggu->value, self::Diterima->value];
    }
}
