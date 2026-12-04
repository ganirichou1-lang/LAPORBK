<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Tabel tb_surat_panggilan: surat panggilan orang tua yang dibuat dari laporan.
 */
class SuratPanggilan extends Model
{
    protected $table = 'tb_surat_panggilan';

    protected $primaryKey = 'id_surat';

    protected $fillable = [
        'id_laporan', 'nis', 'id_tindak_lanjut', 'nomor_surat', 'nama_orang_tua', 'hubungan', 'waktu_pertemuan', 'tempat', 'keperluan',
    ];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return ['waktu_pertemuan' => 'datetime'];
    }

    /** Relasi Eloquent: milik satu LaporanBk (belongsTo). */
    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanBk::class, 'id_laporan', 'id_laporan');
    }

    /**
     * Relasi Eloquent: siswa yang orang tuanya dipanggil (belongsTo).
     * Bisa berbeda dari siswa pelapor, misalnya orang tua siswa terlapor.
     */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'nis', 'nis');
    }

    /** Siswa yang orang tuanya dipanggil (surat lama tanpa nis memakai siswa laporannya). */
    public function siswaDipanggil(): ?Siswa
    {
        return $this->siswa ?? $this->laporan?->siswa;
    }

    /** Relasi Eloquent: milik satu TindakLanjut (belongsTo). */
    public function tindakLanjut(): BelongsTo
    {
        return $this->belongsTo(TindakLanjut::class, 'id_tindak_lanjut', 'id_tindak_lanjut');
    }

    /** Relasi Eloquent: penitipan surat ini ke Pembimbing Siswa (hasOne). */
    public function rujukan(): HasOne
    {
        return $this->hasOne(Rujukan::class, 'id_surat', 'id_surat');
    }

    /**
     * Keperluan surat untuk dibaca orang tua & Pembimbing Siswa: bila surat ditujukan ke orang tua
     * siswa terlapor, identitas siswa pelapor disamarkan.
     */
    public function keperluanTampil(): string
    {
        $report = $this->laporan;

        return $report !== null && $report->terlaporAdalah($this->nis)
            ? (string) $report->samarkanPelapor($this->keperluan)
            : (string) $this->keperluan;
    }

    /** Sapaan pada surat, misalnya "Bapak Ahmad" atau "Ibu Siti". */
    public function sapaan(): string
    {
        return match ($this->hubungan) {
            'Ayah' => 'Bapak '.$this->nama_orang_tua,
            'Ibu' => 'Ibu '.$this->nama_orang_tua,
            default => 'Bapak/Ibu '.$this->nama_orang_tua,
        };
    }
}
