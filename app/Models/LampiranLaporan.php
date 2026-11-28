<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel tb_lampiran_laporan: metadata lampiran bukti (berkasnya di disk privat).
 */
class LampiranLaporan extends Model
{
    protected $table = 'tb_lampiran_laporan';

    protected $primaryKey = 'id_lampiran';

    protected $fillable = ['id_laporan', 'user_id', 'nama_file', 'path', 'mime', 'ukuran'];

    protected $hidden = ['path'];

    /** Relasi Eloquent: milik satu LaporanBk (belongsTo). */
    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanBk::class, 'id_laporan', 'id_laporan');
    }

    /** Relasi Eloquent: milik satu User (belongsTo). */
    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Lampiran berupa gambar (bukan PDF). */
    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }

    /** Ukuran yang mudah dibaca, misalnya "1,2 MB". */
    public function ukuranLabel(): string
    {
        return $this->ukuran >= 1048576
            ? number_format($this->ukuran / 1048576, 1, ',', '.').' MB'
            : max(1, (int) round($this->ukuran / 1024)).' KB';
    }
}
