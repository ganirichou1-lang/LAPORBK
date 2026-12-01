<?php

namespace Tests\Feature;

use App\Models\HasilKonsultasi;
use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test halaman beranda (landing page). */
class LandingPageTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun dan mengosongkan cache sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
        Cache::flush();
    }

    /**
     * Menjalankan proses test landing page renders all sections and guest actions.
     */
    public function test_landing_page_renders_all_sections_and_guest_actions(): void
    {
        $this->get(route('welcome'))
            ->assertOk()
            ->assertSee('data-landing', false)
            ->assertSeeInOrder(['id="tentang"', 'id="layanan"', 'id="peran"', 'id="alur"', 'id="privasi"', 'id="faq"'], false)
            ->assertSee('lp-ring-item', false)
            ->assertSee(route('register'))
            ->assertSee(route('login'))
            ->assertSee('Apakah ceritaku bisa dibaca siswa lain?')
            ->assertDontSee(route('dashboard'));
    }

    /**
     * Menjalankan proses test statistics and categories come from the database.
     */
    public function test_statistics_and_categories_come_from_the_database(): void
    {
        KategoriMasalah::create(['nama_kategori' => 'Perundungan Daring']);
        $this->teacher->forceFill(['status_online' => 'online', 'terakhir_aktif' => now()])->save();

        LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => now(),
            'isi_laporan' => 'Laporan selesai.', 'status_kasus' => 'selesai', 'sumber_laporan' => 'siswa',
        ]);
        $session = $this->makeConsultation(['status_konsultasi' => 'selesai']);
        HasilKonsultasi::create(['id_konsultasi' => $session->id_konsultasi, 'rangkuman_masalah' => 'r', 'saran_solusi' => 's', 'tanggal_selesai' => now()]);

        $response = $this->get(route('welcome'))->assertOk();

        $this->assertEquals(
            ['guru' => 1, 'guru_online' => 1, 'siswa' => 1, 'laporan_selesai' => 1, 'konsultasi_selesai' => 1],
            $response->viewData('stats'),
        );
        $response->assertSee('Perundungan Daring')
            ->assertSee('1 Guru BK sedang online')
            ->assertSee('data-count="1"', false);
    }

    /**
     * Menjalankan proses test logged in users see a dashboard shortcut.
     */
    public function test_logged_in_users_see_a_dashboard_shortcut(): void
    {
        $this->actingAs($this->studentUser)->get(route('welcome'))
            ->assertOk()
            ->assertSee(route('dashboard'))
            ->assertSee('Buka dashboard siswa');
    }
}
