<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pesan extends Model
{
    protected $table = 'tb_pesan';

    protected $primaryKey = 'id_pesan';

    public $timestamps = false;

    protected $fillable = ['id_konsultasi', 'pengirim', 'isi_pesan', 'waktu_kirim', 'is_read'];

    protected function casts(): array
    {
        return ['waktu_kirim' => 'datetime', 'is_read' => 'boolean'];
    }

    public function konsultasi(): BelongsTo
    {
        return $this->belongsTo(Konsultasi::class, 'id_konsultasi', 'id_konsultasi');
    }
}
