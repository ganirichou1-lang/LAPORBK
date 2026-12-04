<?php

namespace App\Models;

use App\Enums\StatusTindakLanjut;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Tabel tb_tindak_lanjut: tindakan Guru BK pada sebuah laporan beserta hasilnya.
 */
class TindakLanjut extends Model
{
    protected $table = 'tb_tindak_lanjut';

    protected $primaryKey = 'id_tindak_lanjut';

    public $timestamps = false;

    protected $fillable = ['id_laporan', 'tanggal_tindak_lanjut', 'bentuk_tindakan', 'hasil_tindak_lanjut'];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return ['tanggal_tindak_lanjut' => 'datetime'];
    }

    /** Relasi Eloquent: milik satu LaporanBk (belongsTo). */
    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanBk::class, 'id_laporan', 'id_laporan');
    }

    /** Relasi Eloquent: surat panggilan yang tercatat lewat tindak lanjut ini, bila ada (hasOne). */
    public function suratPanggilan(): HasOne
    {
        return $this->hasOne(SuratPanggilan::class, 'id_tindak_lanjut', 'id_tindak_lanjut');
    }

    /**
     * Hanya tindak lanjut dari kasus yang ditangani Guru BK tertentu.
     */
    public function scopeUntukGuru(Builder $query, ?int $idGuru): Builder
    {
        return $query->whereHas('laporan', fn (Builder $laporan) => $laporan->untukGuru($idGuru));
    }

    /** Belum ada hasil dan tanggalnya sudah lewat (sebelum hari ini). */
    public function scopeTerlambat(Builder $query): Builder
    {
        return $query->whereNull('hasil_tindak_lanjut')->where('tanggal_tindak_lanjut', '<', now()->startOfDay());
    }

    /** Belum ada hasil dan dijadwalkan hari ini atau setelahnya (termasuk yang belum bertanggal). */
    public function scopeTerjadwal(Builder $query): Builder
    {
        return $query->whereNull('hasil_tindak_lanjut')->where(fn (Builder $query) => $query
            ->where('tanggal_tindak_lanjut', '>=', now()->startOfDay())
            ->orWhereNull('tanggal_tindak_lanjut'));
    }

    /** Sudah memiliki hasil. */
    public function scopeTerlaksana(Builder $query): Builder
    {
        return $query->whereNotNull('hasil_tindak_lanjut');
    }

    /**
     * Pencarian berdasarkan bentuk tindakan, hasil, kode laporan, atau nama siswa.
     */
    public function scopeCari(Builder $query, string $keyword): Builder
    {
        $like = '%'.$keyword.'%';
        $code = preg_match('/^bk-?0*(\d+)$/i', $keyword, $match) ? (int) $match[1] : null;

        return $query->where(function (Builder $query) use ($like, $code): void {
            $query->where('bentuk_tindakan', 'like', $like)
                ->orWhere('hasil_tindak_lanjut', 'like', $like)
                ->orWhereHas('laporan.siswa', fn (Builder $siswa) => $siswa->where('nama_siswa', 'like', $like))
                ->when($code !== null, fn (Builder $query) => $query->orWhere('id_laporan', $code));
        });
    }

    /** Terlaksana bila hasil sudah dicatat, selain itu terjadwal. */
    public function status(): StatusTindakLanjut
    {
        return filled($this->hasil_tindak_lanjut) ? StatusTindakLanjut::Terlaksana : StatusTindakLanjut::Terjadwal;
    }
}
