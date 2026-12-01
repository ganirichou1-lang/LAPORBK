<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder utama (`php artisan db:seed`).
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Data inti (kategori, akun Guru BK & Pembimbing Siswa) selalu diisi. Data dummy hanya diisi di luar production.
     */
    public function run(): void
    {
        $this->call([
            KategoriMasalahSeeder::class,
            GuruBkSeeder::class,
            PembimbingSeeder::class,
        ]);

        if (app()->environment('production')) {
            return;
        }

        $this->call([
            DemoSeeder::class,
            DummyDataSeeder::class,
            RayonSiswaSeeder::class,
        ]);
    }
}
