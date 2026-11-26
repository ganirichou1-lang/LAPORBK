<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailLaporan extends Model
{
    protected $table = 'tb_detail_laporan';

    protected $primaryKey = 'id_detail_laporan';

    public $timestamps = false;

    protected $fillable = ['id_laporan', 'id_kategori', 'catatan_spesifik'];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanBk::class, 'id_laporan', 'id_laporan');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMasalah::class, 'id_kategori', 'id_kategori');
    }
}
