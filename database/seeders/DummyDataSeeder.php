<?php

namespace Database\Seeders;

use App\Enums\StatusKasus;
use App\Models\GuruBk;
use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use App\Models\Siswa;
use Illuminate\Database\Seeder;

/**
 * Data dummy tambahan (dibuat dengan factory) agar daftar, pencarian, pengurutan,
 * grafik dashboard, dan ekspor laporan memiliki cukup data untuk dicoba.
 * Semua akun dummy memakai kata sandi "password".
 */
/**
 * Mendefinisikan DummyDataSeeder beserta aturan dan perilakunya.
 */
class DummyDataSeeder extends Seeder
{
    private const TARGET_STUDENTS = 15;

    /** Membuat siswa & laporan dummy sampai jumlah target tercapai. */
    public function run(): void
    {
        $existing = Siswa::query()->count();

        if ($existing >= self::TARGET_STUDENTS) {
            $this->command?->info('Data dummy siswa sudah tersedia, dilewati.');

            return;
        }

        $teachers = GuruBk::query()->get();

        if ($teachers->isEmpty()) {
            $teachers = GuruBk::factory()->count(2)->create();
        }

        $categoryIds = KategoriMasalah::query()->pluck('id_kategori');

        Siswa::factory()
            ->count(self::TARGET_STUDENTS - $existing)
            ->create()
            ->each(function (Siswa $student) use ($teachers, $categoryIds): void {
                LaporanBk::factory()
                    ->count(fake()->numberBetween(1, 2))
                    ->for($student, 'siswa')
                    ->for($teachers->random(), 'guruBk')
                    ->create()
                    ->each(function (LaporanBk $report) use ($categoryIds): void {
                        foreach ($categoryIds->random(min(2, $categoryIds->count())) as $categoryId) {
                            $report->detail()->create(['id_kategori' => $categoryId]);
                        }

                        if ($report->status_kasus !== StatusKasus::Baru) {
                            $report->tindakLanjut()->create([
                                'tanggal_tindak_lanjut' => now()->subDays(fake()->numberBetween(1, 20)),
                                'bentuk_tindakan' => fake()->randomElement(['Konseling individual', 'Pemanggilan orang tua', 'Pemantauan kebiasaan']),
                                'hasil_tindak_lanjut' => $report->status_kasus === StatusKasus::Selesai ? 'Siswa menunjukkan perkembangan positif.' : null,
                            ]);
                        }
                    });
            });
    }
}
