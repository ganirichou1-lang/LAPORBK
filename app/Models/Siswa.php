<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Siswa extends Model
{
    protected $table = 'tb_siswa';

    protected $primaryKey = 'nis';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['nis', 'user_id', 'nama_siswa', 'rombel', 'password'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['nis' => 'integer', 'password' => 'hashed'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function konsultasi(): HasMany
    {
        return $this->hasMany(Konsultasi::class, 'nis', 'nis');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(LaporanBk::class, 'nis', 'nis');
    }

    public function firstName(): string
    {
        return Str::of($this->nama_siswa)->trim()->before(' ')->toString();
    }

    public function initials(): string
    {
        return Str::of($this->nama_siswa)->trim()->explode(' ')->filter()->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))->implode('');
    }
}
