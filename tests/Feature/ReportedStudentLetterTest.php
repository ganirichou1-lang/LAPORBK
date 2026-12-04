<?php

namespace Tests\Feature;

use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use App\Models\Pembimbing;
use App\Models\Rujukan;
use App\Models\Siswa;
use App\Models\SuratPanggilan;
use App\Notifications\RujukanBaruNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/**
 * Siswa melaporkan siswa lain: Guru BK memanggil orang tua siswa yang dilaporkan (terlapor),
 * bukan orang tua siswa pelapor.
 */
class ReportedStudentLetterTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    private Pembimbing $reporterMentor;

    private Pembimbing $reportedMentor;

    /** Pelapor (Siswa Satu) dan terlapor (Siswa Lain) punya Pembimbing Siswa yang berbeda. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
        $this->otherStudent();

        $this->reporterMentor = $this->makeMentor('ps-pelapor@example.test', 'Cicurug 1', 123456);
        $this->reportedMentor = $this->makeMentor('ps-terlapor@example.test', 'Ciawi 2', 654321);
        $this->reportedMentor->update(['nama_pembimbing' => 'Bu Rayon Ciawi']);
    }

    /** Siswa pelapor membuat aduan tentang Siswa Lain lewat formulir. */
    private function reportAboutOtherStudent(): LaporanBk
    {
        $category = KategoriMasalah::create(['nama_kategori' => 'Perundungan']);

        $this->actingAs($this->studentUser)->get(route('reports.create'))
            ->assertOk()->assertSee('Siswa yang kamu laporkan')->assertSee('Siswa Lain');

        $this->actingAs($this->studentUser)->post(route('reports.store'), [
            'id_guru_bk' => $this->teacher->id_guru_bk,
            'nis_terlapor' => 654321,
            'isi_laporan' => 'Siswa Lain sering mengejek dan mengambil barang saya di kelas.',
            'category_ids' => [$category->id_kategori],
        ])->assertSessionHasNoErrors();

        return LaporanBk::query()->latest('id_laporan')->firstOrFail();
    }

    /** Data formulir surat panggilan yang valid. */
    private function letterPayload(array $overrides = []): array
    {
        return $overrides + [
            'nama_orang_tua' => 'Budi Hartono',
            'hubungan' => 'Ayah',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam' => '10:00',
            'tempat' => 'Ruang BK',
            'keperluan' => 'membicarakan perilaku siswa terhadap teman sekelas',
        ];
    }

    public function test_student_can_name_the_reported_student_but_not_themself(): void
    {
        $report = $this->reportAboutOtherStudent();

        $this->assertSame(123456, (int) $report->nis);
        $this->assertSame(654321, (int) $report->nis_terlapor);

        $this->actingAs($this->teacherUser)->get(route('reports.show', $report))
            ->assertOk()->assertSee('Siswa yang dilaporkan')->assertSee('Siswa Lain');
        $this->actingAs($this->studentUser)->get(route('reports.show', $report))
            ->assertOk()->assertSee('Siswa yang kamu laporkan');

        // Siswa terlapor tidak dapat membuka laporan tentang dirinya.
        $this->actingAs(Siswa::findOrFail(654321)->user)->get(route('reports.show', $report))->assertForbidden();

        $this->actingAs($this->studentUser)->post(route('reports.store'), [
            'id_guru_bk' => $this->teacher->id_guru_bk,
            'nis_terlapor' => 123456,
            'isi_laporan' => 'Mencoba melaporkan diri sendiri sebagai terlapor.',
            'category_ids' => [KategoriMasalah::firstOrFail()->id_kategori],
        ])->assertSessionHasErrors('nis_terlapor');
    }

    public function test_letter_defaults_to_the_reported_students_parents_and_mentor(): void
    {
        $report = $this->reportAboutOtherStudent();

        $this->actingAs($this->teacherUser)->get(route('reports.followups.index', $report))
            ->assertOk()
            ->assertSee('Panggil orang tua dari')
            ->assertSee('siswa yang dilaporkan')
            ->assertSee('Bu Rayon Ciawi');

        $this->actingAs($this->teacherUser)
            ->post(route('reports.letters.store', $report), $this->letterPayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('reports.followups.index', $report));

        $letter = SuratPanggilan::firstOrFail();
        $this->assertSame(654321, (int) $letter->nis);
        $this->assertSame((int) $this->reportedMentor->id_pembimbing, (int) $letter->rujukan->id_pembimbing);
        $this->assertStringContainsString('Pemanggilan orang tua Siswa Lain', $letter->tindakLanjut->bentuk_tindakan);

        // Hanya Pembimbing Siswa milik siswa terlapor yang menerima surat.
        $this->assertSame(1, $this->reportedMentor->user->notifications()->where('type', RujukanBaruNotification::class)->count());
        $this->assertSame(0, $this->reporterMentor->user->notifications()->count());

        $this->actingAs($this->reportedMentor->user)->get(route('referrals.index'))
            ->assertOk()->assertSee('Siswa Lain')->assertSee('NIS 654321')->assertDontSee('Siswa Satu');
        $this->actingAs($this->reportedMentor->user)->get(route('mentees.show', 654321))
            ->assertOk()->assertSee($letter->nomor_surat);
        $this->actingAs($this->reporterMentor->user)->get(route('referrals.index'))
            ->assertOk()->assertDontSee($letter->nomor_surat);

        // Isi PDF menyebut siswa terlapor, bukan pelapor.
        $html = view('letters.pdf', [
            'letter' => $letter, 'report' => $report, 'student' => $letter->siswa, 'school' => config('bk.school'),
        ])->render();
        $this->assertStringContainsString('Orang tua dari Siswa Lain', $html);
        $this->assertStringContainsString('654321', $html);

        $this->actingAs($this->reportedMentor->user)
            ->get(route('referrals.letter', $letter->rujukan))->assertOk();
    }

    public function test_teacher_can_still_choose_the_reporters_parents(): void
    {
        $report = $this->reportAboutOtherStudent();

        $this->actingAs($this->teacherUser)
            ->post(route('reports.letters.store', $report), $this->letterPayload(['nis' => 123456]))
            ->assertSessionHasNoErrors();

        $this->assertSame(123456, (int) SuratPanggilan::firstOrFail()->nis);
        $this->assertSame((int) $this->reporterMentor->id_pembimbing, (int) Rujukan::firstOrFail()->id_pembimbing);
    }

    public function test_reported_student_without_mentor_is_refused(): void
    {
        $report = $this->reportAboutOtherStudent();
        Siswa::query()->whereKey(654321)->update(['id_pembimbing' => null, 'rayon' => null]);

        $this->actingAs($this->teacherUser)
            ->post(route('reports.letters.store', $report), $this->letterPayload())
            ->assertSessionHasErrors('pembimbing');

        $this->assertSame(0, SuratPanggilan::count());
        $this->assertSame(0, Rujukan::count());
    }

    public function test_reported_student_sees_the_case_record_without_the_reporters_identity(): void
    {
        $report = $this->reportAboutOtherStudent();

        // Guru BK menulis tindak lanjut yang (tidak sengaja) menyebut nama & NIS pelapor.
        $this->actingAs($this->teacherUser)->post(route('reports.followups.store', $report), [
            'tanggal_tindak_lanjut' => now()->toDateString(),
            'bentuk_tindakan' => 'Mediasi bersama Siswa Satu',
            'hasil_tindak_lanjut' => 'Satu (NIS 123456) merasa lebih tenang setelah mediasi.',
        ])->assertSessionHasNoErrors();

        // Surat untuk orang tua terlapor (keperluan menyebut pelapor) dan untuk orang tua pelapor.
        $this->actingAs($this->teacherUser)->post(route('reports.letters.store', $report), $this->letterPayload([
            'keperluan' => 'membahas perlakuan anak Bapak terhadap Siswa Satu di kelas',
        ]))->assertSessionHasNoErrors();
        $this->actingAs($this->teacherUser)->post(route('reports.letters.store', $report), $this->letterPayload([
            'nis' => 123456, 'nama_orang_tua' => 'Ahmad Santoso',
        ]))->assertSessionHasNoErrors();

        $this->actingAs($this->teacherUser)->patch(route('reports.complete', $report), [
            'kesimpulan_laporan' => 'Siswa Satu dan Siswa Lain sudah berdamai.',
        ])->assertSessionHasNoErrors();

        // Siswa terlapor: catatan laporan ada, tetapi tanpa nama, NIS, isi laporan, atau orang tua pelapor.
        $this->actingAs(Siswa::findOrFail(654321)->user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Catatan laporan tentang saya')
            ->assertSee($report->kode())
            ->assertSee('Dirahasiakan')
            ->assertSee('Perundungan')
            ->assertSee('Mediasi bersama [dirahasiakan]', false)
            ->assertSee('Pemanggilan orang tua Siswa Lain')
            ->assertSee('[dirahasiakan] dan Siswa Lain sudah berdamai.', false)
            ->assertDontSee('Siswa Satu')
            ->assertDontSee('123456')
            ->assertDontSee('Ahmad Santoso')
            ->assertDontSee('mengambil barang saya');

        // Pembimbing Siswa terlapor & isi surat untuk orang tua terlapor juga tanpa nama pelapor.
        $this->actingAs($this->reportedMentor->user)->get(route('referrals.index'))
            ->assertOk()->assertSee('perlakuan anak Bapak terhadap [dirahasiakan] di kelas', false)->assertDontSee('Siswa Satu');
        $this->actingAs($this->reportedMentor->user)->get(route('mentees.show', 654321))
            ->assertOk()->assertSee($report->kode())->assertSee('pelapor dirahasiakan')->assertDontSee('Siswa Satu');

        // Buku kasus siswa terlapor (bisa dicetak): pelapor tidak dicantumkan.
        $this->actingAs($this->teacherUser)->get(route('students.casebook', 654321))
            ->assertOk()->assertSee($report->kode())->assertSee('pelapor dirahasiakan')->assertDontSee('Siswa Satu');

        // Nama pelapor tetap ada di catatan laporan milik Guru BK.
        $this->actingAs($this->teacherUser)->get(route('reports.show', ['report' => $report, 'detail' => 1]))
            ->assertOk()->assertSee('Siswa Satu')->assertSee('Siswa yang dilaporkan');

        // Pelapor tidak melihat bagian "tentang saya" untuk laporan yang ia buat.
        $this->actingAs($this->studentUser)->get(route('profile.show'))
            ->assertOk()->assertDontSee('Catatan laporan tentang saya');
    }

    public function test_reporter_name_masking_keeps_the_reported_students_own_name(): void
    {
        $report = $this->reportAboutOtherStudent();
        $report->load(['siswa', 'terlapor']);

        $this->assertSame(
            '[dirahasiakan] ([dirahasiakan]) bertemu Siswa Lain; [dirahasiakan] tenang.',
            $report->samarkanPelapor('Siswa Satu (123456) bertemu Siswa Lain; satu tenang.'),
        );
        $this->assertSame('Tidak ada nama.', $report->samarkanPelapor('Tidak ada nama.'));
    }

    public function test_reported_student_cannot_be_deleted_from_master_data(): void
    {
        $this->reportAboutOtherStudent();

        $this->actingAs($this->teacherUser)
            ->delete(route('students.destroy', 654321))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertNotNull(Siswa::find(654321));
    }
}
