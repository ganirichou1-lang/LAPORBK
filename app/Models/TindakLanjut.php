<?php

namespace App\Models;

use App\Enums\StatusTindakLanjut;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TindakLanjut extends Model
{
    protected $table = 'tb_tindak_lanjut';

    protected $primaryKey = 'id_tindak_lanjut';

    public $timestamps = false;

    protected $fillable = ['id_laporan', 'tanggal_tindak_lanjut', 'bentuk_tindakan', 'hasil_tindak_lanjut'];

    protected function casts(): array
    {
        return ['tanggal_tindak_lanjut' => 'datetime'];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanBk::class, 'id_laporan', 'id_laporan');
    }

    public function status(): StatusTindakLanjut
    {
        return filled($this->hasil_tindak_lanjut) ? StatusTindakLanjut::Terlaksana : StatusTindakLanjut::Terjadwal;
    }
}
