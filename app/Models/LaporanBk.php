<?php

namespace App\Models;

use App\Enums\StatusKasus;
use App\Enums\SumberLaporan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanBk extends Model
{
    protected $table = 'tb_laporan_bk';

    protected $primaryKey = 'id_laporan';

    public $timestamps = false;

    protected $fillable = [
        'nis', 'id_guru_bk', 'tanggal_laporan', 'isi_laporan', 'status_kasus', 'sumber_laporan',
    ];

    protected $attributes = [
        'sumber_laporan' => 'siswa',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_laporan' => 'datetime',
            'status_kasus' => StatusKasus::class,
            'sumber_laporan' => SumberLaporan::class,
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'nis', 'nis');
    }

    public function guruBk(): BelongsTo
    {
        return $this->belongsTo(GuruBk::class, 'id_guru_bk', 'id_guru_bk');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailLaporan::class, 'id_laporan', 'id_laporan');
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjut::class, 'id_laporan', 'id_laporan')
            ->orderBy('tanggal_tindak_lanjut')
            ->orderBy('id_tindak_lanjut');
    }

    public function scopeMilikSiswa(Builder $query, ?int $nis): Builder
    {
        return $query->where('nis', $nis ?? -1);
    }

    public function scopeUntukGuru(Builder $query, ?int $idGuru): Builder
    {
        return $query->where('id_guru_bk', $idGuru ?? -1);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status_kasus', StatusKasus::aktifValues());
    }

    /** Kode laporan yang ditampilkan di UI, misalnya "BK-030". */
    public function kode(): string
    {
        return sprintf('BK-%03d', $this->id_laporan);
    }

    /** Catatan spesifik gabungan (disimpan per kategori, nilainya sama). */
    public function catatanSpesifik(): ?string
    {
        return $this->detail->pluck('catatan_spesifik')->filter()->first();
    }
}
