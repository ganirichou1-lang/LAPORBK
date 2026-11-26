<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class HasilKonsultasi extends Model
{
    protected $table = 'tb_hasil_konsultasi';

    protected $primaryKey = 'id_hasil';

    public $timestamps = false;

    protected $fillable = [
        'id_konsultasi', 'rangkuman_masalah', 'saran_solusi', 'tanggal_selesai', 'tanggal_evaluasi',
    ];

    protected function casts(): array
    {
        return ['tanggal_selesai' => 'datetime', 'tanggal_evaluasi' => 'date'];
    }

    public function konsultasi(): BelongsTo
    {
        return $this->belongsTo(Konsultasi::class, 'id_konsultasi', 'id_konsultasi');
    }

    /**
     * Saran disimpan sebagai teks, satu langkah per baris.
     *
     * @return Collection<int, string>
     */
    public function langkah(): Collection
    {
        return collect(preg_split('/\R/u', (string) $this->saran_solusi))
            ->map(fn (string $line) => trim(preg_replace('/^\s*(?:[-*\x{2022}]|\d+[.)])\s+/u', '', $line)))
            ->filter()
            ->values();
    }
}
