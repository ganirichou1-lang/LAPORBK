<?php

namespace App\Models;

use App\Enums\StatusKasus;
use App\Enums\SumberLaporan;
use Database\Factories\LaporanBkFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabel tb_laporan_bk: laporan/aduan BK beserta status, kategori, tindak lanjut, dan lampirannya.
 */
class LaporanBk extends Model
{
    /** @use HasFactory<LaporanBkFactory> */
    use HasFactory;

    protected $table = 'tb_laporan_bk';

    protected $primaryKey = 'id_laporan';

    public $timestamps = false;

    protected $fillable = [
        'nis', 'id_guru_bk', 'tanggal_laporan', 'isi_laporan', 'status_kasus', 'sumber_laporan',
        'kesimpulan_laporan', 'tanggal_selesai',
    ];

    protected $attributes = [
        'sumber_laporan' => 'siswa',
    ];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return [
            'tanggal_laporan' => 'datetime',
            'tanggal_selesai' => 'datetime',
            'status_kasus' => StatusKasus::class,
            'sumber_laporan' => SumberLaporan::class,
        ];
    }

    /** Relasi Eloquent: milik satu Siswa (belongsTo). */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'nis', 'nis');
    }

    /** Relasi Eloquent: milik satu GuruBk (belongsTo). */
    public function guruBk(): BelongsTo
    {
        return $this->belongsTo(GuruBk::class, 'id_guru_bk', 'id_guru_bk');
    }

    /** Relasi Eloquent: memiliki banyak DetailLaporan (hasMany). */
    public function detail(): HasMany
    {
        return $this->hasMany(DetailLaporan::class, 'id_laporan', 'id_laporan');
    }

    /** Relasi Eloquent: memiliki banyak TindakLanjut (hasMany). */
    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjut::class, 'id_laporan', 'id_laporan')
            ->orderBy('tanggal_tindak_lanjut')
            ->orderBy('id_tindak_lanjut');
    }

    /** Relasi Eloquent: memiliki banyak SuratPanggilan (hasMany). */
    public function suratPanggilan(): HasMany
    {
        return $this->hasMany(SuratPanggilan::class, 'id_laporan', 'id_laporan')->orderByDesc('id_surat');
    }

    /** Relasi Eloquent: memiliki banyak LampiranLaporan (hasMany). */
    public function lampiran(): HasMany
    {
        return $this->hasMany(LampiranLaporan::class, 'id_laporan', 'id_laporan')->orderBy('id_lampiran');
    }

    /**
     * Riwayat perubahan status dari trigger database (hanya baris yang statusnya benar-benar berubah).
     */
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'record_id', 'id_laporan')
            ->where('table_name', 'tb_laporan_bk')
            ->where('action', 'UPDATE')
            ->where(fn (Builder $query) => $query
                ->whereColumn('old_value', '!=', 'new_value')
                ->orWhereNull('old_value'))
            ->orderBy('id');
    }

    /** Query scope: laporan terkait siswa (NIS) tertentu. */
    public function scopeMilikSiswa(Builder $query, ?int $nis): Builder
    {
        return $query->where('nis', $nis ?? -1);
    }

    /** Query scope: laporan yang ditangani Guru BK tertentu. */
    public function scopeUntukGuru(Builder $query, ?int $idGuru): Builder
    {
        return $query->where('id_guru_bk', $idGuru ?? -1);
    }

    /** Query scope: laporan yang belum selesai. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status_kasus', StatusKasus::aktifValues());
    }

    /**
     * Pencarian berdasarkan kode laporan (BK-030), isi laporan, nama siswa, nama Guru BK, atau kategori.
     */
    public function scopeCari(Builder $query, string $keyword): Builder
    {
        $like = '%'.$keyword.'%';
        $code = preg_match('/^bk-?0*(\d+)$/i', $keyword, $match) ? (int) $match[1] : null;

        return $query->where(function (Builder $query) use ($like, $code): void {
            $query->where('isi_laporan', 'like', $like)
                ->orWhereHas('siswa', fn (Builder $siswa) => $siswa->where('nama_siswa', 'like', $like))
                ->orWhereHas('guruBk', fn (Builder $guru) => $guru->where('nama_guru', 'like', $like))
                ->orWhereHas('detail.kategori', fn (Builder $kategori) => $kategori->where('nama_kategori', 'like', $like))
                ->when($code !== null, fn (Builder $query) => $query->orWhere('id_laporan', $code));
        });
    }

    /**
     * Urutan daftar laporan: "terbaru" (bawaan), "terlama", atau "status" (baru → diproses → selesai).
     */
    public function scopeUrutkan(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'terlama' => $query->orderBy('tanggal_laporan')->orderBy('id_laporan'),
            'status' => $query
                ->orderByRaw("CASE status_kasus WHEN 'baru' THEN 0 WHEN 'dibaca' THEN 1 WHEN 'diproses' THEN 2 ELSE 3 END")
                ->orderByDesc('tanggal_laporan')
                ->orderByDesc('id_laporan'),
            default => $query->orderByDesc('tanggal_laporan')->orderByDesc('id_laporan'),
        };
    }

    /** Laporan yang dibuat oleh Guru BK (bukan aduan siswa). */
    public function dibuatGuru(): bool
    {
        return $this->sumber_laporan === SumberLaporan::GuruBk;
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
