<?php

namespace Database\Seeders;

use App\Models\KategoriMasalah;
use Illuminate\Database\Seeder;

class KategoriMasalahSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Akademik', 'Kecemasan', 'Pribadi', 'Sosial', 'Perundungan', 'Keluarga', 'Karier'] as $category) {
            KategoriMasalah::firstOrCreate(['nama_kategori' => $category]);
        }
    }
}
