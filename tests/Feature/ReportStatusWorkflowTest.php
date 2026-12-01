<?php

namespace Tests\Feature;

use App\Enums\StatusKasus;
use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test alur status laporan: Baru → Dibaca → Diproses → Selesai. */
class ReportStatusWorkflowTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    private KategoriMasalah $category;

    /** Menyiapkan akun dan kategori sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
        $this->category = KategoriMasalah::create(['nama_kategori' => 'Perundungan']);
    }

    /** Membuat laporan contoh dengan sumber dan status tertentu. */
    private function makeReport(string $source, string $status = 'baru'): LaporanBk
    {
        $report = LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => now(),
            'isi_laporan' => 'Saya melihat teman saya di-bully.', 'status_kasus' => $status, 'sumber_laporan' => $source,
        ]);
        $report->detail()->create(['id_kategori' => $this->category->id_kategori]);

        return $report;
    }

    /**
     * Menjalankan proses test student report becomes read when assigned teacher opens it.
     */
    public function test_student_report_becomes_read_when_assigned_teacher_opens_it(): void
    {
        $report = $this->makeReport('siswa');

        $this->actingAs($this->studentUser)->get(route('reports.show', $report))->assertOk();
        $this->assertSame(StatusKasus::Baru, $report->fresh()->status_kasus);

        $this->actingAs($this->teacherUser)->get(route('reports.show', $report))->assertOk();
        $this->assertSame(StatusKasus::Dibaca, $report->fresh()->status_kasus);

        $this->actingAs($this->studentUser)->get(route('reports.index'))->assertOk()->assertSee('Dibaca');
    }

    /**
     * Menjalankan proses test teacher processes a student report without editing its content.
     */
    public function test_teacher_processes_a_student_report_without_editing_its_content(): void
    {
        $report = $this->makeReport('siswa');

        $this->actingAs($this->teacherUser)->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Lanjutkan proses')
            ->assertDontSee('tidak dapat diubah')
            ->assertDontSee('Simpan detail laporan')
            ->assertDontSee('Lihat linimasa tindak lanjut');

        $this->actingAs($this->teacherUser)
            ->patch(route('reports.update', $report), ['status_kasus' => 'diproses', 'category_ids' => [$this->category->id_kategori]])
            ->assertForbidden();

        $this->actingAs($this->teacherUser)
            ->patch(route('reports.process', $report))
            ->assertRedirect(route('reports.followups.index', $report));

        $this->assertSame(StatusKasus::Diproses, $report->fresh()->status_kasus);

        $this->actingAs($this->teacherUser)->get(route('reports.followups.index', $report))
            ->assertOk()->assertSee('Selesaikan laporan')->assertDontSee('Ubah detail laporan');

        $this->actingAs($this->teacherUser)
            ->patch(route('reports.complete', $report), ['kesimpulan_laporan' => 'Aduan sudah ditangani dan siswa merasa aman.'])
            ->assertRedirect(route('reports.result', $report));

        $this->assertSame(StatusKasus::Selesai, $report->fresh()->status_kasus);
    }

    /**
     * Menjalankan proses test only the assigned teacher can process and not twice.
     */
    public function test_only_the_assigned_teacher_can_process_and_not_twice(): void
    {
        $report = $this->makeReport('siswa');

        $this->actingAs($this->studentUser)->patch(route('reports.process', $report))->assertForbidden();

        $this->actingAs($this->teacherUser)->patch(route('reports.process', $report));
        $this->actingAs($this->teacherUser)->patch(route('reports.process', $report))->assertForbidden();

        $this->actingAs($this->teacherUser)->get(route('reports.show', ['report' => $report, 'detail' => 1]))
            ->assertOk()->assertDontSee('Lanjutkan proses')->assertSee('Buka tindak lanjut');
    }

    /**
     * Menjalankan proses test teacher own report stays new and is editable without follow up button.
     */
    public function test_teacher_own_report_stays_new_and_is_editable_without_follow_up_button(): void
    {
        $report = $this->makeReport('guru_bk');

        $this->actingAs($this->teacherUser)->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Simpan detail laporan')
            ->assertSee('Dibaca')
            ->assertDontSee('Lihat linimasa tindak lanjut');

        $this->assertSame(StatusKasus::Baru, $report->fresh()->status_kasus);
    }

    /**
     * Menjalankan proses test setting status to processed goes straight to follow up page.
     */
    public function test_setting_status_to_processed_goes_straight_to_follow_up_page(): void
    {
        $report = $this->makeReport('guru_bk');

        $this->actingAs($this->teacherUser)
            ->patch(route('reports.update', $report), ['status_kasus' => 'diproses', 'category_ids' => [$this->category->id_kategori]])
            ->assertRedirect(route('reports.followups.index', $report));

        $this->actingAs($this->teacherUser)->get(route('reports.show', $report))
            ->assertRedirect(route('reports.followups.index', $report));

        $this->actingAs($this->teacherUser)->get(route('reports.followups.index', $report))
            ->assertOk()->assertSee('Selesaikan laporan')->assertSee('Ubah detail laporan');

        $this->actingAs($this->teacherUser)->get(route('reports.show', ['report' => $report, 'detail' => 1]))
            ->assertOk()->assertSee('Simpan detail laporan');

        $this->actingAs($this->studentUser)->get(route('reports.show', $report))->assertOk();
    }

    /**
     * Menjalankan proses test finishing requires conclusion and opens result page.
     */
    public function test_finishing_requires_conclusion_and_opens_result_page(): void
    {
        $report = $this->makeReport('guru_bk', 'diproses');

        $this->actingAs($this->teacherUser)
            ->patch(route('reports.update', $report), ['status_kasus' => 'selesai', 'category_ids' => [$this->category->id_kategori]])
            ->assertSessionHasErrors('kesimpulan_laporan');

        $this->actingAs($this->teacherUser)
            ->patch(route('reports.update', $report), [
                'status_kasus' => 'selesai',
                'category_ids' => [$this->category->id_kategori],
                'kesimpulan_laporan' => 'Siswa sudah aman dan pelaku telah dibina.',
            ])
            ->assertRedirect(route('reports.result', $report));

        $report->refresh();
        $this->assertSame(StatusKasus::Selesai, $report->status_kasus);
        $this->assertNotNull($report->tanggal_selesai);

        $this->actingAs($this->teacherUser)->get(route('reports.result', $report))
            ->assertOk()->assertSee('Hasil laporan')->assertSee('Siswa sudah aman dan pelaku telah dibina.');

        $this->actingAs($this->studentUser)->get(route('reports.result', $report))
            ->assertOk()->assertSee('Siswa sudah aman dan pelaku telah dibina.');

        $this->actingAs($this->otherStudent())->get(route('reports.result', $report))->assertForbidden();
    }

    /**
     * Menjalankan proses test finishing from follow up page opens result page.
     */
    public function test_finishing_from_follow_up_page_opens_result_page(): void
    {
        $report = $this->makeReport('guru_bk', 'diproses');
        $report->tindakLanjut()->create([
            'tanggal_tindak_lanjut' => now(), 'bentuk_tindakan' => 'Konseling individual', 'hasil_tindak_lanjut' => 'Siswa lebih tenang.',
        ]);

        $this->actingAs($this->teacherUser)
            ->patch(route('reports.complete', $report), ['kesimpulan_laporan' => 'Kasus tuntas setelah dua kali konseling.'])
            ->assertRedirect(route('reports.result', $report));

        $this->actingAs($this->teacherUser)->get(route('reports.result', $report))
            ->assertOk()->assertSee('Kasus tuntas setelah dua kali konseling.')->assertSee('Konseling individual')->assertSee('Siswa lebih tenang.');
    }

    /**
     * Menjalankan proses test result page redirects when report is not finished.
     */
    public function test_result_page_redirects_when_report_is_not_finished(): void
    {
        $report = $this->makeReport('guru_bk');

        $this->actingAs($this->teacherUser)->get(route('reports.result', $report))
            ->assertRedirect(route('reports.show', $report));
    }
}
