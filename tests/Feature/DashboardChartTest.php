<?php

namespace Tests\Feature;

use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test data grafik di dashboard. */
class DashboardChartTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /**
     * Menjalankan proses test teacher dashboard provides chart data for own reports only.
     */
    public function test_teacher_dashboard_provides_chart_data_for_own_reports_only(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 15));
        $akademik = KategoriMasalah::create(['nama_kategori' => 'Akademik']);
        $sosial = KategoriMasalah::create(['nama_kategori' => 'Sosial']);

        $make = fn (string $date, KategoriMasalah $category, ?int $teacherId = null) => LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $teacherId ?? $this->teacher->id_guru_bk, 'tanggal_laporan' => $date,
            'isi_laporan' => 'Isi laporan contoh untuk grafik.', 'status_kasus' => 'baru',
        ])->detail()->create(['id_kategori' => $category->id_kategori]);

        $make('2026-11-03', $akademik);
        $make('2026-11-10', $akademik);
        $make('2026-09-05', $sosial);
        $make('2026-01-05', $sosial);

        $response = $this->actingAs($this->teacherUser)->get(route('dashboard'))->assertOk();

        $charts = $response->viewData('charts');
        $expectedLabels = collect(range(5, 0))
            ->map(fn (int $back) => now()->startOfMonth()->subMonths($back)->translatedFormat('M Y'))
            ->all();
        $this->assertSame($expectedLabels, $charts['monthly']['labels']);
        $this->assertSame([0, 0, 0, 1, 0, 2], $charts['monthly']['values']);
        $this->assertSame(['Akademik', 'Sosial'], $charts['categories']['labels']);
        $this->assertSame([2, 2], $charts['categories']['values']);

        $response->assertSee('data-chart="line"', false)
            ->assertSee('data-chart="bar"', false)
            ->assertSee('js/chart.umd.js', false);
    }

    /**
     * Menjalankan proses test student dashboard does not load charts.
     */
    public function test_student_dashboard_does_not_load_charts(): void
    {
        $this->actingAs($this->studentUser)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('chart.umd.js', false);
    }
}
