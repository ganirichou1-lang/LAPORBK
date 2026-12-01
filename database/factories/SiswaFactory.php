<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Pabrik data palsu siswa untuk testing & seeder.
 *
 * @extends Factory<Siswa>
 */
/**
 * Mendefinisikan SiswaFactory beserta aturan dan perilakunya.
 */
class SiswaFactory extends Factory
{
    protected static ?string $password;

    /**
     * Nilai bawaan siswa palsu.
     *
     * @return array<string, mixed>
     */
    /**
     * Menjalankan proses definition.
     */
    public function definition(): array
    {
        return [
            'nis' => fake()->unique()->numberBetween(12500000, 12599999),
            'user_id' => User::factory()->state(['role' => Role::Siswa]),
            'nama_siswa' => fake('id_ID')->name(),
            'rombel' => fake()->randomElement(['X', 'XI', 'XII']).' '.fake()->randomElement(['PPLG', 'TJKT', 'DKV', 'MPLB', 'PMN']).' '.fake()->numberBetween(1, 4),
            'password' => static::$password ??= Hash::make('password'),
        ];
    }

    /**
     * Menyamakan nama akun login dengan nama siswa.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Siswa $siswa): void {
            $siswa->user?->update(['name' => $siswa->nama_siswa]);
        });
    }
}
