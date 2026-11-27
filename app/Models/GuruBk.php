<?php

namespace App\Models;

use App\Enums\StatusOnline;
use App\Services\PresenceService;
use Database\Factories\GuruBkFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Tabel tb_guru_bk: profil Guru BK, termasuk status online otomatis.
 */
class GuruBk extends Model
{
    /** @use HasFactory<GuruBkFactory> */
    use HasFactory;

    protected $table = 'tb_guru_bk';

    protected $primaryKey = 'id_guru_bk';

    public $timestamps = false;

    protected $fillable = ['user_id', 'nama_guru', 'status_online'];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return ['status_online' => StatusOnline::class, 'terakhir_aktif' => 'datetime'];
    }

    /** Relasi Eloquent: milik satu User (belongsTo). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Relasi Eloquent: memiliki banyak Konsultasi (hasMany). */
    public function konsultasi(): HasMany
    {
        return $this->hasMany(Konsultasi::class, 'id_guru_bk', 'id_guru_bk');
    }

    /** Relasi Eloquent: memiliki banyak LaporanBk (hasMany). */
    public function laporan(): HasMany
    {
        return $this->hasMany(LaporanBk::class, 'id_guru_bk', 'id_guru_bk');
    }

    /**
     * Online bila Guru BK membuka website dalam 2 menit terakhir (lihat PresenceService).
     * Dihitung dari waktu aktivitas, sehingga tetap akurat walau scheduler belum sempat berjalan.
     */
    public function isOnline(): bool
    {
        return $this->status_online === StatusOnline::Online
            && ($this->terakhir_aktif?->gte(now()->subSeconds(PresenceService::WINDOW_SECONDS)) ?? false);
    }

    /** Status kehadiran sebagai enum (untuk lencana Online/Offline). */
    public function statusKehadiran(): StatusOnline
    {
        return $this->isOnline() ? StatusOnline::Online : StatusOnline::Offline;
    }

    /** Hanya Guru BK yang sedang online. */
    public function scopeOnline(Builder $query): Builder
    {
        return $query->where('status_online', StatusOnline::Online->value)
            ->where('terakhir_aktif', '>=', now()->subSeconds(PresenceService::WINDOW_SECONDS));
    }

    /** Mengurutkan Guru BK yang sedang online lebih dulu. */
    public function scopeOnlineDulu(Builder $query): Builder
    {
        return $query->orderByRaw(
            "CASE WHEN status_online = 'online' AND terakhir_aktif >= ? THEN 0 ELSE 1 END",
            [now()->subSeconds(PresenceService::WINDOW_SECONDS)->toDateTimeString()],
        );
    }

    /** Inisial nama untuk avatar (mis. "BZ"). */
    public function initials(): string
    {
        return Str::of($this->nama_guru)->trim()->explode(' ')->filter()->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))->implode('');
    }
}
