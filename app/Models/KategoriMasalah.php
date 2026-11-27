<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabel tb_kategori_masalah: master kategori masalah laporan.
 */
class KategoriMasalah extends Model
{
    protected $table = 'tb_kategori_masalah';

    protected $primaryKey = 'id_kategori';

    public $timestamps = false;

    protected $fillable = ['nama_kategori'];

    /** Relasi Eloquent: memiliki banyak DetailLaporan (hasMany). */
    public function detailLaporan(): HasMany
    {
        return $this->hasMany(DetailLaporan::class, 'id_kategori', 'id_kategori');
    }
}
