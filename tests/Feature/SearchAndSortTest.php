<?php

namespace Tests\Feature;

use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test pencarian dan pengurutan laporan serta konsultasi. */
class SearchAndSortTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /** Membuat laporan contoh. */
    private function report(int $nis, string $text, string $status, string $date): LaporanBk
    {
        return LaporanBk::create([
            'nis' => $nis, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => $date,
            'isi_laporan' => $text, 'status_kasus' => $status,
        ]);
    }

    /**
     * Menjalankan proses test teacher searches reports by student text category and code.
     */
    public function test_teacher_searches_reports_by_student_text_category_and_code(): void
    {
        $this->otherStudent();
        $first = $this->report(123456, 'Cemas menjelang ujian akhir.', 'baru', '2026-11-01 08:00');
        $second = $this->report(654321, 'Terlambat masuk kelas setiap Senin.', 'diproses', '2026-11-02 08:00');
        $second->detail()->create(['id_kategori' => KategoriMasalah::create(['nama_kategori' => 'Kedisiplinan'])->id_kategori]);

        $this->actingAs($this->teacherUser)->get(route('reports.index', ['q' => 'Siswa Lain']))
            ->assertOk()->assertSee($second->kode())->assertDontSee($first->kode());

        $this->actingAs($this->teacherUser)->get(route('reports.index', ['q' => 'ujian']))
            ->assertOk()->assertSee($first->kode())->assertDontSee($second->kode());

        $this->actingAs($this->teacherUser)->get(route('reports.index', ['q' => 'Kedisiplinan']))
            ->assertOk()->assertSee($second->kode())->assertDontSee($first->kode());

        $this->actingAs($this->teacherUser)->get(route('reports.index', ['q' => $first->kode()]))
            ->assertOk()->assertSee($first->kode())->assertDontSee($second->kode());

        $this->actingAs($this->teacherUser)->get(route('reports.index', ['q' => 'tidak-ada-yang-cocok']))
            ->assertOk()->assertSee('Laporan tidak ditemukan');
    }

    /**
     * Menjalankan proses test reports can be sorted and combined with status filter.
     */
    public function test_reports_can_be_sorted_and_combined_with_status_filter(): void
    {
        $old = $this->report(123456, 'Laporan paling lama.', 'selesai', '2026-10-01 08:00');
        $new = $this->report(123456, 'Laporan paling baru.', 'diproses', '2026-11-20 08:00');
        $mid = $this->report(123456, 'Laporan baru masuk.', 'baru', '2026-11-10 08:00');

        $this->actingAs($this->teacherUser)->get(route('reports.index'))
            ->assertSeeInOrder([$new->kode(), $mid->kode(), $old->kode()]);

        $this->actingAs($this->teacherUser)->get(route('reports.index', ['sort' => 'terlama']))
            ->assertSeeInOrder([$old->kode(), $mid->kode(), $new->kode()]);

        $this->actingAs($this->teacherUser)->get(route('reports.index', ['sort' => 'status']))
            ->assertSeeInOrder([$mid->kode(), $new->kode(), $old->kode()]);

        $this->actingAs($this->teacherUser)->get(route('reports.index', ['status' => 'selesai', 'sort' => 'terlama']))
            ->assertSee($old->kode())->assertDontSee($new->kode())->assertDontSee($mid->kode());

        $this->actingAs($this->teacherUser)->get(route('reports.index', ['sort' => 'tidak-valid']))
            ->assertOk()->assertSeeInOrder([$new->kode(), $mid->kode(), $old->kode()]);
    }

    /**
     * Menjalankan proses test student search only covers own reports.
     */
    public function test_student_search_only_covers_own_reports(): void
    {
        $this->otherStudent();
        $own = $this->report(123456, 'Masalah pertemanan di kelas.', 'baru', '2026-11-01 08:00');
        $foreign = $this->report(654321, 'Masalah pertemanan di asrama.', 'baru', '2026-11-02 08:00');

        $this->actingAs($this->studentUser)->get(route('reports.index', ['q' => 'pertemanan']))
            ->assertOk()->assertSee($own->kode())->assertDontSee($foreign->kode());
    }

    /**
     * Menjalankan proses test student searches and sorts consultations.
     */
    public function test_student_searches_and_sorts_consultations(): void
    {
        $near = $this->makeConsultation(['topik_konsultasi' => 'Cemas ujian', 'jadwal_konsultasi' => $this->nextSchoolDay()->setTime(9, 0)]);
        $far = $this->makeConsultation(['topik_konsultasi' => 'Pilihan karier', 'jadwal_konsultasi' => $this->nextSchoolDay()->addWeek()->setTime(9, 0)]);

        $this->actingAs($this->studentUser)->get(route('consultations.index', ['q' => 'karier']))
            ->assertOk()->assertSee('Pilihan karier')->assertDontSee('Cemas ujian');

        $this->actingAs($this->studentUser)->get(route('consultations.index', ['q' => 'Guru BK']))
            ->assertOk()->assertSee('Pilihan karier')->assertSee('Cemas ujian');

        $this->actingAs($this->studentUser)->get(route('consultations.index', ['sort' => 'jadwal_terdekat']))
            ->assertSeeInOrder([$near->topik_konsultasi, $far->topik_konsultasi]);

        $this->actingAs($this->studentUser)->get(route('consultations.index', ['sort' => 'jadwal_terjauh']))
            ->assertSeeInOrder([$far->topik_konsultasi, $near->topik_konsultasi]);
    }
}
