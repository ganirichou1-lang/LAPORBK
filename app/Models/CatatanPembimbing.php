<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel tb_catatan_pembimbing: catatan pendampingan Pembimbing Siswa tentang seorang siswa bimbingannya.
 */
class CatatanPembimbing extends Model
{
    protected $table = 'tb_catatan_pembimbing';

    protected $primaryKey = 'id_catatan';

    public $timestamps = false;

    protected $fillable = ['nis', 'id_pembimbing', 'tanggal_catatan', 'isi_catatan'];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return ['tanggal_catatan' => 'datetime'];
    }

    /** Relasi Eloquent: milik satu Siswa (belongsTo). */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'nis', 'nis');
    }

    /** Relasi Eloquent: ditulis satu Pembimbing Siswa (belongsTo). */
    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(Pembimbing::class, 'id_pembimbing', 'id_pembimbing');
    }
}
