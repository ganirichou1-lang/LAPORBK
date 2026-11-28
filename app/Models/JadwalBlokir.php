<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel tb_jadwal_blokir: tanggal/jam saat Guru BK tidak menerima konsultasi.
 */
class JadwalBlokir extends Model
{
    protected $table = 'tb_jadwal_blokir';

    protected $primaryKey = 'id_blokir';

    protected $fillable = ['id_guru_bk', 'tanggal', 'jam_mulai', 'jam_selesai', 'alasan'];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    /** Relasi Eloquent: milik satu GuruBk (belongsTo). */
    public function guruBk(): BelongsTo
    {
        return $this->belongsTo(GuruBk::class, 'id_guru_bk', 'id_guru_bk');
    }

    /** Query scope: blokir milik Guru BK tertentu. */
    public function scopeUntukGuru(Builder $query, ?int $idGuru): Builder
    {
        return $query->where('id_guru_bk', $idGuru ?? -1);
    }

    /** Query scope: blokir pada tanggal tertentu. */
    public function scopePada(Builder $query, CarbonInterface $date): Builder
    {
        return $query->whereDate('tanggal', $date->format('Y-m-d'));
    }

    /** Blokir seharian penuh (tanpa jam). */
    public function isFullDay(): bool
    {
        return $this->jam_mulai === null || $this->jam_selesai === null;
    }

    /** Apakah sesi yang mulai pada $start (selama $minutes menit) bertabrakan dengan blokir ini. */
    public function overlaps(CarbonInterface $start, int $minutes): bool
    {
        if ($start->format('Y-m-d') !== $this->tanggal->format('Y-m-d')) {
            return false;
        }

        if ($this->isFullDay()) {
            return true;
        }

        $date = $this->tanggal->format('Y-m-d');
        $blockStart = CarbonImmutable::parse($date.' '.$this->jam_mulai);
        $blockEnd = CarbonImmutable::parse($date.' '.$this->jam_selesai);
        $sessionStart = CarbonImmutable::parse($start->format('Y-m-d H:i:s'));

        return $sessionStart->lt($blockEnd) && $sessionStart->addMinutes($minutes)->gt($blockStart);
    }

    /** Label waktu, misalnya "Seharian" atau "10.00–12.00". */
    public function rentangLabel(): string
    {
        return $this->isFullDay()
            ? 'Seharian'
            : substr((string) $this->jam_mulai, 0, 5).'–'.substr((string) $this->jam_selesai, 0, 5);
    }
}
