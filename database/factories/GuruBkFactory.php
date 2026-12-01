<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\StatusOnline;
use App\Models\GuruBk;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pabrik data palsu Guru BK untuk testing & seeder.
 *
 * @extends Factory<GuruBk>
 */
/**
 * Mendefinisikan GuruBkFactory beserta aturan dan perilakunya.
 */
class GuruBkFactory extends Factory
{
    /**
     * Nilai bawaan Guru BK palsu.
     *
     * @return array<string, mixed>
     */
    /**
     * Menjalankan proses definition.
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => Role::GuruBk]),
            'nama_guru' => fake('id_ID')->name(),
            'status_online' => StatusOnline::Offline,
        ];
    }

    /** State: Guru BK berstatus online. */
    public function online(): static
    {
        return $this->state(fn (array $attributes) => ['status_online' => StatusOnline::Online]);
    }

    /**
     * Menyamakan nama akun login dengan nama Guru BK.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (GuruBk $guru): void {
            $guru->user?->update(['name' => $guru->nama_guru]);
        });
    }
}
