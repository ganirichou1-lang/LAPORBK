<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Tabel tb_hasil_konsultasi: rangkuman, saran, dan jadwal evaluasi setelah sesi konsultasi.
 */
class HasilKonsultasi extends Model
{
    protected $table = 'tb_hasil_konsultasi';

    protected $primaryKey = 'id_hasil';

    public $timestamps = false;

    protected $fillable = [
        'id_konsultasi', 'rangkuman_masalah', 'saran_solusi', 'tanggal_selesai', 'tanggal_evaluasi',
    ];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return ['tanggal_selesai' => 'datetime', 'tanggal_evaluasi' => 'date'];
    }

    /** Relasi Eloquent: milik satu Konsultasi (belongsTo). */
    public function konsultasi(): BelongsTo
    {
        return $this->belongsTo(Konsultasi::class, 'id_konsultasi', 'id_konsultasi');
    }

    /**
     * Hanya hasil konsultasi milik siswa (NIS) tertentu.
     */
    public function scopeMilikSiswa(Builder $query, ?int $nis): Builder
    {
        return $query->whereHas('konsultasi', fn (Builder $konsultasi) => $konsultasi->milikSiswa($nis));
    }

    /**
     * Hanya hasil konsultasi yang ditangani Guru BK tertentu.
     */
    public function scopeUntukGuru(Builder $query, ?int $idGuru): Builder
    {
        return $query->whereHas('konsultasi', fn (Builder $konsultasi) => $konsultasi->untukGuru($idGuru));
    }

    /**
     * Pencarian berdasarkan topik konsultasi, nama siswa, nama Guru BK, rangkuman, atau saran.
     */
    public function scopeCari(Builder $query, string $keyword): Builder
    {
        $like = '%'.$keyword.'%';

        return $query->where(function (Builder $query) use ($like): void {
            $query->where('rangkuman_masalah', 'like', $like)
                ->orWhere('saran_solusi', 'like', $like)
                ->orWhereHas('konsultasi', fn (Builder $konsultasi) => $konsultasi->where(fn (Builder $inner) => $inner
                    ->where('topik_konsultasi', 'like', $like)
                    ->orWhereHas('siswa', fn (Builder $siswa) => $siswa->where('nama_siswa', 'like', $like))
                    ->orWhereHas('guruBk', fn (Builder $guru) => $guru->where('nama_guru', 'like', $like))));
        });
    }

    /**
     * Filter jadwal evaluasi: "terlewat", "minggu_ini" (hari ini s.d. 7 hari), atau "akan_datang" (lebih dari 7 hari).
     */
    public function scopeEvaluasi(Builder $query, string $window): Builder
    {
        $today = now()->toDateString();
        $weekAhead = now()->addDays(7)->toDateString();

        return match ($window) {
            'terlewat' => $query->whereDate('tanggal_evaluasi', '<', $today),
            'minggu_ini' => $query->whereDate('tanggal_evaluasi', '>=', $today)->whereDate('tanggal_evaluasi', '<=', $weekAhead),
            'akan_datang' => $query->whereDate('tanggal_evaluasi', '>', $weekAhead),
            default => $query,
        };
    }

    /**
     * Urutan: "selesai_terbaru" (bawaan), "selesai_terlama", atau "evaluasi_terdekat".
     */
    public function scopeUrutkan(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'selesai_terlama' => $query->orderBy('tanggal_selesai')->orderBy('id_hasil'),
            'evaluasi_terdekat' => $query->orderByRaw('CASE WHEN tanggal_evaluasi IS NULL THEN 1 ELSE 0 END')
                ->orderBy('tanggal_evaluasi')->orderBy('id_hasil'),
            default => $query->orderByDesc('tanggal_selesai')->orderByDesc('id_hasil'),
        };
    }

    /**
     * Saran disimpan sebagai teks, satu langkah per baris.
     *
     * @return Collection<int, string>
     */
    /**
     * Menjalankan proses langkah.
     */
    public function langkah(): Collection
    {
        return collect(preg_split('/\R/u', (string) $this->saran_solusi))
            ->map(fn (string $line) => trim(preg_replace('/^\s*(?:[-*\x{2022}]|\d+[.)])\s+/u', '', $line)))
            ->filter()
            ->values();
    }
}
