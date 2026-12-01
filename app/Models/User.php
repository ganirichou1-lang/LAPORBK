<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * Tabel users: akun masuk untuk siswa, Guru BK, dan Pembimbing Siswa.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    /** Relasi Eloquent: memiliki satu Siswa (hasOne). */
    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class, 'user_id');
    }

    /** Relasi Eloquent: memiliki satu GuruBk (hasOne). */
    public function guruBk(): HasOne
    {
        return $this->hasOne(GuruBk::class, 'user_id');
    }

    /** Relasi Eloquent: memiliki satu profil Pembimbing Siswa (hasOne). */
    public function pembimbing(): HasOne
    {
        return $this->hasOne(Pembimbing::class, 'user_id');
    }

    /** Akun berperan siswa. */
    public function isSiswa(): bool
    {
        return $this->role === Role::Siswa;
    }

    /** Akun berperan Guru BK. */
    public function isGuruBk(): bool
    {
        return $this->role === Role::GuruBk;
    }

    /** Akun berperan Pembimbing Siswa (pembimbing rayon). */
    public function isPembimbing(): bool
    {
        return $this->role === Role::PembimbingSiswa;
    }

    /** Akun sudah tertaut ke data profil sesuai perannya (siswa, Guru BK, atau Pembimbing Siswa). */
    public function hasLinkedProfile(): bool
    {
        return match ($this->role) {
            Role::Siswa => $this->siswa !== null,
            Role::GuruBk => $this->guruBk !== null,
            Role::PembimbingSiswa => $this->pembimbing !== null,
            default => false,
        };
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
