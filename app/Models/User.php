<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class, 'user_id');
    }

    public function guruBk(): HasOne
    {
        return $this->hasOne(GuruBk::class, 'user_id');
    }

    public function isSiswa(): bool
    {
        return $this->role === Role::Siswa;
    }

    public function isGuruBk(): bool
    {
        return $this->role === Role::GuruBk;
    }

    /** Nama depan untuk sapaan, misalnya "Richou" dari "Richou Alberto Gani". */
    public function firstName(): string
    {
        return Str::of($this->name)->trim()->before(' ')->toString();
    }

    /** Dua huruf awal nama, dipakai sebagai avatar. */
    public function initials(): string
    {
        return Str::of($this->name)
            ->trim()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');
    }
}
