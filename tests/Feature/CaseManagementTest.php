<?php

namespace Tests\Feature;

use App\Enums\StatusKasus;
use App\Enums\SumberLaporan;
use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test pengelolaan kasus (laporan BK) oleh Guru BK. */
class CaseManagementTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    private KategoriMasalah $akademik;

    private KategoriMasalah $kecemasan;

    /** Menyiapkan akun dan kategori sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();

        $this->akademik = KategoriMasalah::create(['nama_kategori' => 'Akademik']);
        $this->kecemasan = KategoriMasalah::create(['nama_kategori' => 'Kecemasan']);
    }

    /** Membuat laporan BK contoh. */
    private function makeReport(int $nis = 123456): LaporanBk
    {
        return LaporanBk::create([
            'nis' => $nis, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => now(),
            'isi_laporan' => 'Cemas menjelang ujian dan sulit tidur beberapa hari ini.', 'status_kasus' => 'baru',
        ]);
    }

    /**
     * Menjalankan proses test student submits a report with categories.
     */
    public function test_student_submits_a_report_with_categories(): void
    {
        $this->otherStudent();

        $this->actingAs($this->studentUser)
            ->post(route('reports.store'), [
                'id_guru_bk' => $this->teacher->id_guru_bk,
                'nis' => 654321,
                'sumber_laporan' => 'guru_bk',
                'isi_laporan' => 'Saya merasa cemas setiap kali ujian dimulai.',
                'category_ids' => [$this->akademik->id_kategori, $this->kecemasan->id_kategori],
                'catatan_spesifik' => 'Mulai sejak minggu lalu',
            ])
            ->assertRedirect();

        $report = LaporanBk::firstOrFail();
        $this->assertSame(StatusKasus::Baru, $report->status_kasus);
        $this->assertSame(SumberLaporan::Siswa, $report->sumber_laporan);
        $this->assertSame(123456, $report->nis);
        $this->assertCount(2, $report->detail);
        $this->assertSame('BK-'.str_pad((string) $report->id_laporan, 3, '0', STR_PAD_LEFT), $report->kode());

        $this->actingAs($this->studentUser)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee($report->kode())
            ->assertSee('Saya merasa cemas setiap kali ujian dimulai.');

        $this->actingAs($this->teacherUser)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee($report->kode())
            ->assertSee('Saya merasa cemas setiap kali ujian dimulai.');
    }

    /**
     * Menjalankan proses test teacher updates case status categories and note.
     */
    public function test_teacher_updates_case_status_categories_and_note(): void
    {
        $report = $this->makeReport();
        $report->update(['sumber_laporan' => 'guru_bk']);
        $report->detail()->create(['id_kategori' => $this->akademik->id_kategori]);

        $this->actingAs($this->teacherUser)
            ->patch(route('reports.update', $report), [
                'status_kasus' => 'diproses',
                'category_ids' => [$this->kecemasan->id_kategori],
                'catatan_spesifik' => 'Fokus regulasi emosi.',
            ])
            ->assertRedirect();

        $report->refresh()->load('detail');
        $this->assertSame(StatusKasus::Diproses, $report->status_kasus);
        $this->assertSame([$this->kecemasan->id_kategori], $report->detail->pluck('id_kategori')->map(fn ($v) => (int) $v)->all());
        $this->assertSame('Fokus regulasi emosi.', $report->catatanSpesifik());
    }

    /**
     * Menjalankan proses test student cannot modify or view other students cases.
     */
    public function test_student_cannot_modify_or_view_other_students_cases(): void
    {
        $report = $this->makeReport();
        $other = $this->otherStudent();

        $this->actingAs($other)->get(route('reports.show', $report))->assertForbidden();
        $this->actingAs($other)->get(route('reports.followups.index', $report))->assertForbidden();
        $this->actingAs($this->studentUser)
            ->patch(route('reports.update', $report), ['status_kasus' => 'selesai', 'category_ids' => [$this->akademik->id_kategori]])
            ->assertForbidden();
    }

    /**
     * Menjalankan proses test follow up timeline flow.
     */
    public function test_follow_up_timeline_flow(): void
    {
        $report = $this->makeReport();

        $this->actingAs($this->teacherUser)
            ->post(route('reports.followups.store', $report), [
                'tanggal_tindak_lanjut' => now()->addDays(3)->toDateString(),
                'bentuk_tindakan' => 'Konseling individual',
            ])
            ->assertRedirect(route('reports.followups.index', $report));

        $followUp = $report->tindakLanjut()->firstOrFail();
        $this->assertSame(StatusKasus::Diproses, $report->fresh()->status_kasus);
        $this->assertSame('terjadwal', $followUp->status()->value);

        $this->actingAs($this->teacherUser)
            ->patch(route('reports.followups.update', [$report, $followUp]), ['hasil_tindak_lanjut' => 'Siswa mengenali pemicu cemasnya.'])
            ->assertRedirect();

        $this->assertSame('terlaksana', $followUp->fresh()->status()->value);

        $this->actingAs($this->studentUser)
            ->get(route('reports.followups.index', $report))
            ->assertOk()
            ->assertSee('Siswa mengenali pemicu cemasnya.')
            ->assertSee('1 dari 1 terlaksana');

        $this->actingAs($this->studentUser)
            ->post(route('reports.followups.store', $report), ['tanggal_tindak_lanjut' => now()->toDateString(), 'bentuk_tindakan' => 'Coba'])
            ->assertForbidden();
    }

    /**
     * Menjalankan proses test follow up must belong to the report in the url.
     */
    public function test_follow_up_must_belong_to_the_report_in_the_url(): void
    {
        $report = $this->makeReport();
        $other = $this->makeReport();
        $foreign = $other->tindakLanjut()->create(['tanggal_tindak_lanjut' => now(), 'bentuk_tindakan' => 'Tindakan lain']);

        $this->actingAs($this->teacherUser)
            ->patch(route('reports.followups.update', [$report, $foreign]), ['hasil_tindak_lanjut' => 'Tidak boleh'])
            ->assertNotFound();
    }

    /**
     * Menjalankan proses test report pages render for both roles.
     */
    public function test_report_pages_render_for_both_roles(): void
    {
        $report = $this->makeReport();
        $report->detail()->create(['id_kategori' => $this->akademik->id_kategori, 'catatan_spesifik' => 'Catatan']);

        $this->actingAs($this->teacherUser)->get(route('reports.show', $report))
            ->assertOk()->assertSee('Detail laporan')->assertSee('Lanjutkan proses')->assertDontSee('Simpan detail laporan');
        $this->actingAs($this->teacherUser)->get(route('reports.followups.index', $report))
            ->assertOk()->assertSee('Tambah tindakan');
        $this->actingAs($this->studentUser)->get(route('reports.show', $report))
            ->assertOk()->assertSee('Detail laporan');
    }

    /**
     * Menjalankan proses test teacher can manage master categories.
     */
    public function test_teacher_can_manage_master_categories(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('categories.store'), ['nama_kategori' => 'Karier'])
            ->assertRedirect(route('categories.index'));

        $category = KategoriMasalah::where('nama_kategori', 'Karier')->firstOrFail();

        $this->actingAs($this->teacherUser)
            ->patch(route('categories.update', $category), ['nama_kategori' => 'Persiapan Karier'])
            ->assertRedirect(route('categories.index'));

        $this->assertSame('Persiapan Karier', $category->fresh()->nama_kategori);

        $this->actingAs($this->teacherUser)
            ->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'));

        $this->assertModelMissing($category);
    }

    /**
     * Menjalankan proses test student cannot manage master categories.
     */
    public function test_student_cannot_manage_master_categories(): void
    {
        $this->actingAs($this->studentUser)
            ->get(route('categories.index'))
            ->assertForbidden();

        $this->actingAs($this->studentUser)
            ->post(route('categories.store'), ['nama_kategori' => 'Tidak Berhak'])
            ->assertForbidden();
    }

    /**
     * Menjalankan proses test category cannot be deleted when still used by a report.
     */
    public function test_category_cannot_be_deleted_when_still_used_by_a_report(): void
    {
        $report = $this->makeReport();
        $report->detail()->create(['id_kategori' => $this->akademik->id_kategori]);

        $this->actingAs($this->teacherUser)
            ->delete(route('categories.destroy', $this->akademik))
            ->assertRedirect();

        $this->assertModelExists($this->akademik);
    }

    /**
     * Menjalankan proses test teacher can download excel and pdf reports.
     */
    public function test_teacher_can_download_excel_and_pdf_reports(): void
    {
        $this->makeReport();

        $this->actingAs($this->teacherUser)
            ->get(route('reports.export.excel'))
            ->assertOk()
            ->assertDownload('laporan-bk.xlsx');

        $this->actingAs($this->teacherUser)
            ->get(route('reports.export.pdf'))
            ->assertOk()
            ->assertDownload('laporan-bk.pdf');
    }

    /**
     * Menjalankan proses test follow up trigger updates report status.
     */
    public function test_follow_up_trigger_updates_report_status(): void
    {
        $report = $this->makeReport();

        $report->tindakLanjut()->create([
            'tanggal_tindak_lanjut' => now()->toDateString(),
            'bentuk_tindakan' => 'Konseling individual',
        ]);

        $this->assertSame(StatusKasus::Diproses, $report->fresh()->status_kasus);
    }
}
