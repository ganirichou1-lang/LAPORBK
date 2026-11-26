<?php

namespace App\Models;

use App\Enums\MetodeKonsultasi;
use App\Enums\StatusKonsultasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Konsultasi extends Model
{
    protected $table = 'tb_konsultasi';

    protected $primaryKey = 'id_konsultasi';

    public $timestamps = false;

    protected $fillable = [
        'nis', 'id_guru_bk', 'topik_konsultasi', 'tanggal_pengajuan',
        'jadwal_konsultasi', 'status_konsultasi', 'metode',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'jadwal_konsultasi' => 'datetime',
            'status_konsultasi' => StatusKonsultasi::class,
            'metode' => MetodeKonsultasi::class,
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

    public function pesan(): HasMany
    {
        return $this->hasMany(Pesan::class, 'id_konsultasi', 'id_konsultasi');
    }

    public function pesanTerakhir(): HasOne
    {
        return $this->hasOne(Pesan::class, 'id_konsultasi', 'id_konsultasi')->latestOfMany('id_pesan');
    }

    public function hasil(): HasOne
    {
        return $this->hasOne(HasilKonsultasi::class, 'id_konsultasi', 'id_konsultasi');
    }

    /* ------------------------------ Query scopes ------------------------------ */

    public function scopeMilikSiswa(Builder $query, ?int $nis): Builder
    {
        return $query->where('nis', $nis ?? -1);
    }

    public function scopeUntukGuru(Builder $query, ?int $idGuru): Builder
    {
        return $query->where('id_guru_bk', $idGuru ?? -1);
    }

    public function scopeBerstatus(Builder $query, StatusKonsultasi ...$statuses): Builder
    {
        return $query->whereIn('status_konsultasi', array_map(fn (StatusKonsultasi $s) => $s->value, $statuses));
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status_konsultasi', StatusKonsultasi::aktifValues());
    }

    public function scopeJadwalPada(Builder $query, \DateTimeInterface $date): Builder
    {
        return $query->whereDate('jadwal_konsultasi', $date->format('Y-m-d'));
    }

    /* -------------------------------- Helpers --------------------------------- */

    public function isClosed(): bool
    {
        return $this->status_konsultasi?->isClosed() ?? false;
    }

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
