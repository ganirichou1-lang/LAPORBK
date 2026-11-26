<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriMasalah extends Model
{
    protected $table = 'tb_kategori_masalah';

    protected $primaryKey = 'id_kategori';

    public $timestamps = false;

    protected $fillable = ['nama_kategori'];

    public function detailLaporan(): HasMany
    {
        return $this->hasMany(DetailLaporan::class, 'id_kategori', 'id_kategori');
    }
}
