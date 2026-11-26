<?php

namespace App\Models;

use App\Enums\StatusOnline;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class GuruBk extends Model
{
    protected $table = 'tb_guru_bk';

    protected $primaryKey = 'id_guru_bk';

    public $timestamps = false;

    protected $fillable = ['user_id', 'nama_guru', 'status_online'];

    protected function casts(): array
    {
        return ['status_online' => StatusOnline::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function konsultasi(): HasMany
    {
        return $this->hasMany(Konsultasi::class, 'id_guru_bk', 'id_guru_bk');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(LaporanBk::class, 'id_guru_bk', 'id_guru_bk');
    }

    public function isOnline(): bool
    {
        return $this->status_online === StatusOnline::Online;
    }

    public function initials(): string
    {
        return Str::of($this->nama_guru)->trim()->explode(' ')->filter()->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))->implode('');
    }
}
