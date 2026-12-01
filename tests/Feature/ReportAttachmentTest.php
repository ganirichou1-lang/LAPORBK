<?php

namespace Tests\Feature;

use App\Models\KategoriMasalah;
use App\Models\LampiranLaporan;
use App\Models\LaporanBk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test lampiran bukti pada laporan. */
class ReportAttachmentTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    private KategoriMasalah $category;

    /** Menyiapkan akun, penyimpanan palsu, dan kategori sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
        Storage::fake('local');
        $this->category = KategoriMasalah::create(['nama_kategori' => 'Perundungan']);
    }

    /**
     * Siswa mengirim laporan beserta berkas lampiran.
     *
     * @param  list<UploadedFile>  $files
     */
    /**
     * Menjalankan proses submit report.
     */
    private function submitReport(array $files): TestResponse
    {
        return $this->actingAs($this->studentUser)->post(route('reports.store'), [
            'id_guru_bk' => $this->teacher->id_guru_bk,
            'isi_laporan' => 'Ada tangkapan layar pesan ejekan di grup kelas.',
            'category_ids' => [$this->category->id_kategori],
            'lampiran' => $files,
        ]);
    }

    /**
     * Menjalankan proses test student attaches evidence and only related people can open it.
     */
    public function test_student_attaches_evidence_and_only_related_people_can_open_it(): void
    {
        $this->submitReport([
            UploadedFile::fake()->image('bukti-chat.png'),
            UploadedFile::fake()->create('kronologi.pdf', 200, 'application/pdf'),
        ])->assertRedirect();

        $report = LaporanBk::firstOrFail();
        $this->assertCount(2, $report->lampiran);
        $attachment = $report->lampiran->first();
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertStringStartsWith('lampiran-laporan/'.$report->id_laporan.'/', $attachment->path);

        $this->actingAs($this->teacherUser)->get(route('reports.attachments.show', [$report, $attachment]))->assertOk();
        $this->actingAs($this->studentUser)->get(route('reports.attachments.show', [$report, $attachment]))->assertOk();
        $this->actingAs($this->otherStudent())->get(route('reports.attachments.show', [$report, $attachment]))->assertForbidden();

        $this->actingAs($this->teacherUser)->get(route('reports.show', $report))
            ->assertOk()->assertSee('Lampiran bukti')->assertSee('bukti-chat.png');
    }

    /**
     * Menjalankan proses test invalid or too many files are rejected and nothing is saved.
     */
    public function test_invalid_or_too_many_files_are_rejected_and_nothing_is_saved(): void
    {
        $this->submitReport([UploadedFile::fake()->create('virus.exe', 10)])
            ->assertSessionHasErrors('lampiran.0');

        $this->submitReport([
            UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png'),
            UploadedFile::fake()->image('c.png'), UploadedFile::fake()->image('d.png'),
        ])->assertSessionHasErrors('lampiran');

        $this->assertSame(0, LaporanBk::count());
        $this->assertSame(0, LampiranLaporan::count());
    }

    /**
     * Menjalankan proses test reporter adds and deletes attachments but teacher cannot on student report.
     */
    public function test_reporter_adds_and_deletes_attachments_but_teacher_cannot_on_student_report(): void
    {
        $this->submitReport([])->assertRedirect();
        $report = LaporanBk::firstOrFail();

        $this->actingAs($this->studentUser)
            ->post(route('reports.attachments.store', $report), ['lampiran' => [UploadedFile::fake()->image('susulan.jpg')]])
            ->assertRedirect()->assertSessionHas('status');

        $attachment = $report->lampiran()->firstOrFail();

        $this->actingAs($this->teacherUser)
            ->post(route('reports.attachments.store', $report), ['lampiran' => [UploadedFile::fake()->image('guru.jpg')]])
            ->assertForbidden();

        $this->actingAs($this->teacherUser)
            ->delete(route('reports.attachments.destroy', [$report, $attachment]))
            ->assertForbidden();

        $this->actingAs($this->studentUser)
            ->delete(route('reports.attachments.destroy', [$report, $attachment]))
            ->assertRedirect();

        $this->assertSame(0, $report->lampiran()->count());
        Storage::disk('local')->assertMissing($attachment->path);
    }

    /**
     * Menjalankan proses test attachments are locked once the report is finished.
     */
    public function test_attachments_are_locked_once_the_report_is_finished(): void
    {
        $this->submitReport([UploadedFile::fake()->image('bukti.png')])->assertRedirect();
        $report = LaporanBk::firstOrFail();
        $attachment = $report->lampiran()->firstOrFail();
        $report->update(['status_kasus' => 'selesai']);

        $this->actingAs($this->studentUser)
            ->post(route('reports.attachments.store', $report), ['lampiran' => [UploadedFile::fake()->image('baru.png')]])
            ->assertForbidden();

        $this->actingAs($this->studentUser)
            ->delete(route('reports.attachments.destroy', [$report, $attachment]))
            ->assertForbidden();
    }
}
