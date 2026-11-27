<?php

namespace Database\Seeders;

use App\Models\KategoriMasalah;
use Illuminate\Database\Seeder;

/**
 * Mengisi kategori masalah bawaan.
 */
class KategoriMasalahSeeder extends Seeder
{
    /** Menambah kategori bawaan (aman dijalankan berulang). */
    public function run(): void
    {
        foreach (['Akademik', 'Kecemasan', 'Pribadi', 'Sosial', 'Perundungan', 'Keluarga', 'Karier'] as $category) {
            KategoriMasalah::firstOrCreate(['nama_kategori' => $category]);
        }
    }
}
