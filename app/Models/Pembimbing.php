<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabel tb_pembimbing: profil Pembimbing Siswa (PS / pembimbing rayon) beserta rayon yang dipegangnya.
 */
class Pembimbing extends Model
{
    protected $table = 'tb_pembimbing';

    protected $primaryKey = 'id_pembimbing';

    public $timestamps = false;

    protected $fillable = ['user_id', 'nama_pembimbing', 'rayon'];

    /** Relasi Eloquent: milik satu User (belongsTo). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Relasi Eloquent: siswa bimbingan di rayon ini (hasMany). */
    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'id_pembimbing', 'id_pembimbing');
    }

    /** Relasi Eloquent: surat panggilan yang dikirim Guru BK lewat PS ini (hasMany). */
    public function rujukan(): HasMany
    {
        return $this->hasMany(Rujukan::class, 'id_pembimbing', 'id_pembimbing');
    }

    /** Relasi Eloquent: catatan pendampingan yang ditulis PS ini (hasMany). */
    public function catatan(): HasMany
    {
        return $this->hasMany(CatatanPembimbing::class, 'id_pembimbing', 'id_pembimbing');
    }

    /** Nama + rayon untuk pilihan di formulir, misalnya "Cicurug 1 — Pak Dedi". */
    public function labelPilihan(): string
    {
        return $this->rayon.' — '.$this->nama_pembimbing;
    }
}
