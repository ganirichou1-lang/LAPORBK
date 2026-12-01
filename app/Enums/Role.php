<?php

namespace App\Enums;

/**
 * Peran pengguna: siswa, Guru BK, atau Pembimbing Siswa (PS / pembimbing rayon).
 */
enum Role: string
{
    case Siswa = 'siswa';
    case GuruBk = 'guru_bk';
    case PembimbingSiswa = 'pembimbing_siswa';

    /** Teks yang ditampilkan ke pengguna. */
    public function label(): string
    {
        return match ($this) {
            self::Siswa => 'Siswa',
            self::GuruBk => 'Guru BK',
            self::PembimbingSiswa => 'Pembimbing Siswa',
        };
    }

    /**
     * Nilai semua peran, dipakai untuk kolom ENUM users.role.
     *
     * @return list<string>
     */
    /**
     * Menjalankan proses values.
     */
    public static function values(): array
    {
        return array_map(fn (self $role) => $role->value, self::cases());
    }
}
