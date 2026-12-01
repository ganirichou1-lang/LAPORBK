<?php

namespace Tests\Feature;

use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test riwayat perubahan status laporan. */
class StatusHistoryTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /**
     * Menjalankan proses test database trigger history is shown on report pages.
     */
    public function test_database_trigger_history_is_shown_on_report_pages(): void
    {
        $this->setUpActors();
        $category = KategoriMasalah::create(['nama_kategori' => 'Sosial']);
        $report = LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => now(),
            'isi_laporan' => 'Sulit bergaul dengan teman sekelas.', 'status_kasus' => 'baru', 'sumber_laporan' => 'siswa',
        ]);
        $report->detail()->create(['id_kategori' => $category->id_kategori]);

        $this->actingAs($this->teacherUser)->get(route('reports.show', $report));
        $this->actingAs($this->teacherUser)->patch(route('reports.process', $report));
        $this->actingAs($this->teacherUser)->patch(route('reports.complete', $report), ['kesimpulan_laporan' => 'Siswa sudah lebih mudah bergaul.']);

        // Pembaruan yang tidak mengubah status (mis. kesimpulan) tidak boleh muncul sebagai riwayat status.
        $report->fresh()->update(['kesimpulan_laporan' => 'Kesimpulan direvisi tanpa mengubah status.']);

        $history = $report->fresh()->riwayatStatus;
        $this->assertSame(['baru', 'dibaca', 'diproses'], $history->pluck('old_value')->all());
        $this->assertSame(['dibaca', 'diproses', 'selesai'], $history->pluck('new_value')->all());

        $this->actingAs($this->studentUser)->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Riwayat status')
            ->assertSeeInOrder(['Laporan dibuat', 'Baru', 'Dibaca', 'Dibaca', 'Diproses', 'Diproses', 'Selesai']);

        $this->actingAs($this->teacherUser)->get(route('reports.result', $report))
            ->assertOk()->assertSee('Riwayat status');
    }
}
