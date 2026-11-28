<?php

namespace Tests\Feature;

use App\Models\DetailLaporan;
use App\Models\GuruBk;
use App\Models\KategoriMasalah;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\Siswa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Test seeder database mengisi data contoh. */
class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeder_fills_dummy_data_for_every_main_table(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, KategoriMasalah::count());
        $this->assertGreaterThan(0, GuruBk::count());
        $this->assertGreaterThanOrEqual(15, Siswa::count());
        $this->assertGreaterThan(0, Konsultasi::count());
        $this->assertGreaterThanOrEqual(15, LaporanBk::count());
        $this->assertGreaterThan(0, DetailLaporan::count());
        $this->assertSame(0, Siswa::whereNull('user_id')->count(), 'Setiap siswa dummy harus punya akun login.');
    }

    public function test_seeder_can_run_twice_without_duplicating_dummy_students(): void
    {
        $this->seed(DatabaseSeeder::class);
        $students = Siswa::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($students, Siswa::count());
    }
}
