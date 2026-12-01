<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\DetailLaporan;
use App\Models\GuruBk;
use App\Models\KategoriMasalah;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\Pembimbing;
use App\Models\Siswa;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RayonSiswaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Test seeder database mengisi data contoh. */
class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Menjalankan proses test default seeder fills dummy data for every main table.
     */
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

    /**
     * Menjalankan proses test seeder creates a mentor account that can log in.
     */
    public function test_seeder_creates_a_mentor_account_that_can_log_in(): void
    {
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $mentor = Pembimbing::query()->where('rayon', 'Cicurug 1')->firstOrFail();
        $this->assertSame(4, Pembimbing::count());
        $this->assertSame('pembimbing@smkwikrama.test', $mentor->user->email);
        $this->assertSame(Role::PembimbingSiswa, $mentor->user->role);

        // Setiap siswa punya rayon & Pembimbing Siswa; Nandio Pratama di Cicurug 1 (Pak Dedi).
        $this->assertSame(0, Siswa::query()->whereNull('id_pembimbing')->orWhereNull('rayon')->count());
        $nandio = Siswa::findOrFail(RayonSiswaSeeder::NANDIO_NIS);
        $this->assertSame('Nandio Pratama', $nandio->nama_siswa);
        $this->assertSame($mentor->id_pembimbing, $nandio->id_pembimbing);
        $this->assertSame('Cicurug 1', $nandio->rayon);

        $this->post(route('login.store'), ['email' => 'pembimbing@smkwikrama.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertSee('Ruang pembimbing');
    }

    /**
     * Menjalankan proses test seeder can run twice without duplicating dummy students.
     */
    public function test_seeder_can_run_twice_without_duplicating_dummy_students(): void
    {
        $this->seed(DatabaseSeeder::class);
        $students = Siswa::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($students, Siswa::count());
        $this->assertSame(4, Pembimbing::count());
    }
}
