<?php

namespace App\Models;

use App\Enums\StatusRujukan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel tb_rujukan: surat panggilan orang tua yang dititipkan Guru BK ke Pembimbing Siswa
 * sebelum sampai ke orang tua, beserta status penyerahannya.
 */
/**
 * Mendefinisikan Rujukan beserta aturan dan perilakunya.
 */
class Rujukan extends Model
{
    protected $table = 'tb_rujukan';

    protected $primaryKey = 'id_rujukan';

    protected $fillable = [
        'id_laporan', 'id_surat', 'id_pembimbing', 'tanggal_panggilan', 'keperluan',
        'status_rujukan', 'tanggal_diterima', 'tanggal_diserahkan', 'catatan_penyerahan',
    ];

    protected $attributes = [
        'status_rujukan' => 'menunggu',
    ];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return [
            'tanggal_panggilan' => 'datetime',
            'tanggal_diterima' => 'datetime',
            'tanggal_diserahkan' => 'datetime',
            'status_rujukan' => StatusRujukan::class,
        ];
    }

    /** Relasi Eloquent: milik satu LaporanBk (belongsTo). */
    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanBk::class, 'id_laporan', 'id_laporan');
    }

    /** Relasi Eloquent: surat panggilan yang dititipkan (belongsTo). */
    public function surat(): BelongsTo
    {
        return $this->belongsTo(SuratPanggilan::class, 'id_surat', 'id_surat');
    }

    /** Relasi Eloquent: Pembimbing Siswa penerima (belongsTo). */
    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(Pembimbing::class, 'id_pembimbing', 'id_pembimbing');
    }

    /** Siswa yang orang tuanya dipanggil lewat surat titipan ini (siswa bimbingan Pembimbing Siswa penerima). */
    public function siswaDipanggil(): ?Siswa
    {
        return $this->surat?->siswaDipanggil() ?? $this->laporan?->siswa;
    }

    /** Query scope: rujukan untuk surat panggilan orang tua siswa tertentu. */
    public function scopeUntukSiswa(Builder $query, int $nis): Builder
    {
        return $query->whereHas('surat', fn (Builder $surat) => $surat->where('nis', $nis));
    }

    /** Query scope: rujukan untuk Pembimbing Siswa tertentu. */
    public function scopeUntukPembimbing(Builder $query, ?int $idPembimbing): Builder
    {
        return $query->where('id_pembimbing', $idPembimbing ?? -1);
    }

    /** Query scope: rujukan dengan status tertentu. */
    public function scopeBerstatus(Builder $query, StatusRujukan $status): Builder
    {
        return $query->where('status_rujukan', $status->value);
    }

    /** Query scope: surat yang belum sampai ke orang tua (menunggu atau sudah diterima PS). */
    public function scopeBelumDiserahkan(Builder $query): Builder
    {
        return $query->whereIn('status_rujukan', StatusRujukan::belumSelesaiValues());
    }

    /** Sudah diserahkan ke orang tua. */
    public function sudahDiserahkan(): bool
    {
        return $this->status_rujukan === StatusRujukan::Diserahkan;
    }
}
