<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel tb_pesan: pesan chat dalam sebuah konsultasi.
 */
class Pesan extends Model
{
    protected $table = 'tb_pesan';

    protected $primaryKey = 'id_pesan';

    public $timestamps = false;

    protected $fillable = ['id_konsultasi', 'pengirim', 'isi_pesan', 'waktu_kirim', 'is_read'];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return ['waktu_kirim' => 'datetime', 'is_read' => 'boolean'];
    }

    /** Relasi Eloquent: milik satu Konsultasi (belongsTo). */
    public function konsultasi(): BelongsTo
    {
        return $this->belongsTo(Konsultasi::class, 'id_konsultasi', 'id_konsultasi');
    }
}
