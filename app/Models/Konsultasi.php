<?php

namespace App\Models;

use App\Enums\MetodeKonsultasi;
use App\Enums\StatusKonsultasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Tabel tb_konsultasi: pengajuan & sesi konsultasi antara siswa dan Guru BK.
 */
class Konsultasi extends Model
{
    protected $table = 'tb_konsultasi';

    protected $primaryKey = 'id_konsultasi';

    public $timestamps = false;

    protected $fillable = [
        'nis', 'id_guru_bk', 'topik_konsultasi', 'tanggal_pengajuan',
        'jadwal_konsultasi', 'status_konsultasi', 'metode',
    ];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'jadwal_konsultasi' => 'datetime',
            'status_konsultasi' => StatusKonsultasi::class,
            'metode' => MetodeKonsultasi::class,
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

    /** Relasi Eloquent: memiliki banyak Pesan (hasMany). */
    public function pesan(): HasMany
    {
        return $this->hasMany(Pesan::class, 'id_konsultasi', 'id_konsultasi');
    }

    /** Relasi Eloquent: memiliki satu Pesan (hasOne). */
    public function pesanTerakhir(): HasOne
    {
        return $this->hasOne(Pesan::class, 'id_konsultasi', 'id_konsultasi')->latestOfMany('id_pesan');
    }

    /** Relasi Eloquent: memiliki satu HasilKonsultasi (hasOne). */
    public function hasil(): HasOne
    {
        return $this->hasOne(HasilKonsultasi::class, 'id_konsultasi', 'id_konsultasi');
    }

    /* ------------------------------ Query scopes ------------------------------ */

    /** Query scope: konsultasi milik siswa (NIS) tertentu. */
    public function scopeMilikSiswa(Builder $query, ?int $nis): Builder
    {
        return $query->where('nis', $nis ?? -1);
    }

    /** Query scope: konsultasi yang ditangani Guru BK tertentu. */
    public function scopeUntukGuru(Builder $query, ?int $idGuru): Builder
    {
        return $query->where('id_guru_bk', $idGuru ?? -1);
    }

    /** Query scope: konsultasi dengan status tertentu. */
    public function scopeBerstatus(Builder $query, StatusKonsultasi ...$statuses): Builder
    {
        return $query->whereIn('status_konsultasi', array_map(fn (StatusKonsultasi $s) => $s->value, $statuses));
    }

    /** Query scope: konsultasi yang masih berjalan (menunggu/berlangsung). */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status_konsultasi', StatusKonsultasi::aktifValues());
    }

    /** Query scope: konsultasi yang dijadwalkan pada tanggal tertentu. */
    public function scopeJadwalPada(Builder $query, \DateTimeInterface $date): Builder
    {
        return $query->whereDate('jadwal_konsultasi', $date->format('Y-m-d'));
    }

    /**
     * Pencarian berdasarkan topik konsultasi atau nama Guru BK.
     */
    public function scopeCari(Builder $query, string $keyword): Builder
    {
        $like = '%'.$keyword.'%';

        return $query->where(function (Builder $query) use ($like): void {
            $query->where('topik_konsultasi', 'like', $like)
                ->orWhereHas('guruBk', fn (Builder $guru) => $guru->where('nama_guru', 'like', $like));
        });
    }

    /**
     * Urutan daftar konsultasi: "prioritas" (bawaan: berlangsung → menunggu → selesai → dibatalkan),
     * "jadwal_terdekat", "jadwal_terjauh", atau "pengajuan_terbaru".
     */
    public function scopeUrutkan(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'jadwal_terdekat' => $query->orderBy('jadwal_konsultasi')->orderBy('id_konsultasi'),
            'jadwal_terjauh' => $query->orderByDesc('jadwal_konsultasi')->orderByDesc('id_konsultasi'),
            'pengajuan_terbaru' => $query->orderByDesc('tanggal_pengajuan')->orderByDesc('id_konsultasi'),
            default => $query
                ->orderByRaw("CASE status_konsultasi WHEN 'berlangsung' THEN 0 WHEN 'menunggu' THEN 1 WHEN 'selesai' THEN 2 ELSE 3 END")
                ->orderByDesc('jadwal_konsultasi')
                ->orderByDesc('id_konsultasi'),
        };
    }

    /* -------------------------------- Helpers --------------------------------- */

    /** Konsultasi sudah selesai atau dibatalkan. */
    public function isClosed(): bool
    {
        return $this->status_konsultasi?->isClosed() ?? false;
    }

    /** Ruang chat masih bisa dipakai. */
    public function isChatOpen(): bool
    {
        return ! $this->isClosed();
    }

    /** Contoh: "10.00–10.30" (durasi sesuai config bk.slot_minutes). */
    public function rentangJam(): ?string
    {
        if (! $this->jadwal_konsultasi) {
            return null;
        }

        $end = $this->jadwal_konsultasi->copy()->addMinutes((int) config('bk.slot_minutes', 30));

        return $this->jadwal_konsultasi->format('H.i').'–'.$end->format('H.i');
    }
}
