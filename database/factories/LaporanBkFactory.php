<?php

namespace Database\Factories;

use App\Enums\StatusKasus;
use App\Enums\SumberLaporan;
use App\Models\GuruBk;
use App\Models\LaporanBk;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pabrik data palsu laporan BK untuk testing & seeder.
 *
 * @extends Factory<LaporanBk>
 */
/**
 * Mendefinisikan LaporanBkFactory beserta aturan dan perilakunya.
 */
class LaporanBkFactory extends Factory
{
    /**
     * Nilai bawaan laporan BK palsu.
     *
     * @return array<string, mixed>
     */
    /**
     * Menjalankan proses definition.
     */
    public function definition(): array
    {
        return [
            'nis' => Siswa::factory(),
            'id_guru_bk' => GuruBk::factory(),
            'tanggal_laporan' => fake()->dateTimeBetween('-60 days', 'now'),
            'isi_laporan' => fake()->randomElement([
                'Sering terlambat masuk kelas dan terlihat kurang fokus saat pelajaran.',
                'Merasa cemas menjelang ujian sehingga sulit tidur.',
                'Mengalami kesulitan bergaul dengan teman satu kelompok.',
                'Mendapat ejekan dari beberapa teman di media sosial.',
                'Bingung menentukan pilihan tempat PKL dan rencana setelah lulus.',
                'Nilai beberapa mata pelajaran menurun dibanding semester lalu.',
                'Ada masalah di rumah yang membuat sulit berkonsentrasi belajar.',
            ]),
            'status_kasus' => fake()->randomElement(StatusKasus::cases()),
            'sumber_laporan' => fake()->randomElement(SumberLaporan::cases()),
        ];
    }

    /** State: laporan berstatus baru. */
    public function baru(): static
    {
        return $this->state(fn (array $attributes) => ['status_kasus' => StatusKasus::Baru]);
    }

    /** State: laporan berstatus selesai. */
    public function selesai(): static
    {
        return $this->state(fn (array $attributes) => ['status_kasus' => StatusKasus::Selesai]);
    }
}
