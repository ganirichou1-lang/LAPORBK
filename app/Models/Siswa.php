<?php

namespace App\Models;

use Database\Factories\SiswaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Tabel tb_siswa: data siswa (primary key NIS).
 */
class Siswa extends Model
{
    /** @use HasFactory<SiswaFactory> */
    use HasFactory;

    protected $table = 'tb_siswa';

    protected $primaryKey = 'nis';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['nis', 'user_id', 'nama_siswa', 'rombel', 'password', 'riwayat_kasus'];

    protected $hidden = ['password'];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return ['nis' => 'integer', 'password' => 'hashed'];
    }

    /** Relasi Eloquent: milik satu User (belongsTo). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Relasi Eloquent: memiliki banyak Konsultasi (hasMany). */
    public function konsultasi(): HasMany
    {
        return $this->hasMany(Konsultasi::class, 'nis', 'nis');
    }

    /** Relasi Eloquent: memiliki banyak LaporanBk (hasMany). */
    public function laporan(): HasMany
    {
        return $this->hasMany(LaporanBk::class, 'nis', 'nis');
    }

    /** Nama depan siswa (untuk sapaan). */
    public function firstName(): string
    {
        return Str::of($this->nama_siswa)->trim()->before(' ')->toString();
    }

    /** Inisial nama untuk avatar. */
    public function initials(): string
    {
        return Str::of($this->nama_siswa)->trim()->explode(' ')->filter()->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))->implode('');
    }
}
