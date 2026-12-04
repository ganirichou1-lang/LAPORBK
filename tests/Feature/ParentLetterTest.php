<?php

namespace Tests\Feature;

use App\Enums\StatusRujukan;
use App\Models\GuruBk;
use App\Models\LaporanBk;
use App\Models\Pembimbing;
use App\Models\Rujukan;
use App\Models\Siswa;
use App\Models\SuratPanggilan;
use App\Models\User;
use App\Notifications\RujukanBaruNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test surat panggilan orang tua. */
class ParentLetterTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    private LaporanBk $report;

    private Pembimbing $mentor;

    /** Menyiapkan akun, Pembimbing Siswa siswa, dan laporan contoh sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
        $this->mentor = $this->makeMentor();

        $this->report = LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => now(),
            'isi_laporan' => 'Sering membolos pada jam pelajaran terakhir.', 'status_kasus' => 'diproses', 'sumber_laporan' => 'siswa',
        ]);
    }

    /**
     * Data formulir surat panggilan yang valid.
     *
     * @return array<string, string>
     */
    /**
     * Menjalankan proses payload.
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'nama_orang_tua' => 'Ahmad Santoso',
            'hubungan' => 'Ayah',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam' => '09:30',
            'tempat' => 'Ruang BK SMK Wikrama Bogor',
            'keperluan' => 'membicarakan kehadiran siswa di kelas',
        ];
    }

    /**
     * Menjalankan proses test teacher creates letter which is logged as follow up and downloads pdf.
     */
    public function test_teacher_creates_letter_which_is_logged_as_follow_up_and_downloads_pdf(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('reports.letters.store', $this->report), $this->payload())
            ->assertRedirect(route('reports.followups.index', $this->report))
            ->assertSessionHas('status');

        $letter = SuratPanggilan::firstOrFail();
        $this->assertMatchesRegularExpression('#^001/BK/SMK-WK/[IVX]+/\d{4}$#', $letter->nomor_surat);
        $this->assertSame('Bapak Ahmad Santoso', $letter->sapaan());

        // Surat dititipkan dulu ke Pembimbing Siswa siswa tersebut, bukan langsung ke orang tua.
        $referral = $letter->rujukan;
        $this->assertNotNull($referral);
        $this->assertSame($this->mentor->id_pembimbing, (int) $referral->id_pembimbing);
        $this->assertSame(StatusRujukan::Menunggu, $referral->status_rujukan);
        $this->assertSame($letter->keperluan, $referral->keperluan);
        $this->assertTrue($referral->tanggal_panggilan->equalTo($letter->waktu_pertemuan));
        $this->assertSame(1, $this->mentor->user->notifications()->where('type', RujukanBaruNotification::class)->count());

        $followUp = $letter->tindakLanjut;
        $this->assertNotNull($followUp);
        // Laporan tanpa siswa terlapor: yang dipanggil orang tua siswa laporan itu sendiri.
        $this->assertSame(123456, (int) $letter->nis);
        $this->assertStringContainsString('Pemanggilan orang tua Siswa Satu (Ayah – Ahmad Santoso)', $followUp->bentuk_tindakan);
        $this->assertSame(now()->addDays(3)->toDateString().' 09:30', $followUp->tanggal_tindak_lanjut->format('Y-m-d H:i'));

        $this->actingAs($this->teacherUser)->get(route('reports.followups.index', $this->report))
            ->assertOk()->assertSee($letter->nomor_surat)->assertSee('Surat panggilan orang tua')
            ->assertSee('Menunggu PS')->assertSee('Lewat Pak Pembimbing');

        $response = $this->actingAs($this->teacherUser)->get(route('reports.letters.pdf', [$this->report, $letter]));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));

        $this->actingAs($this->teacherUser)->post(route('reports.letters.store', $this->report), $this->payload(['hubungan' => 'Ibu']));
        $this->assertStringStartsWith('002/BK/SMK-WK/', SuratPanggilan::query()->orderByDesc('id_surat')->value('nomor_surat'));
    }

    /**
     * Menjalankan proses test letter validation and access rules.
     */
    public function test_letter_validation_and_access_rules(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('reports.letters.store', $this->report), $this->payload(['tanggal' => now()->subDay()->toDateString(), 'keperluan' => 'x']))
            ->assertSessionHasErrors(['tanggal', 'keperluan']);

        $this->actingAs($this->studentUser)
            ->post(route('reports.letters.store', $this->report), $this->payload())
            ->assertForbidden();

        $otherTeacherUser = User::create(['name' => 'Guru Lain', 'email' => 'gl@example.test', 'password' => 'password-rahasia', 'role' => 'guru_bk']);
        GuruBk::create(['user_id' => $otherTeacherUser->id, 'nama_guru' => 'Guru Lain']);

        $this->actingAs($otherTeacherUser)
            ->post(route('reports.letters.store', $this->report), $this->payload())
            ->assertForbidden();

        $this->report->update(['status_kasus' => 'selesai']);
        $this->actingAs($this->teacherUser)
            ->post(route('reports.letters.store', $this->report), $this->payload())
            ->assertForbidden();

        $this->assertSame(0, SuratPanggilan::count());
        $this->assertSame(0, $this->report->tindakLanjut()->count());
    }

    /**
     * Menjalankan proses test letter is refused while the student has no mentor.
     */
    public function test_letter_is_refused_while_the_student_has_no_mentor(): void
    {
        Siswa::query()->whereKey(123456)->update(['id_pembimbing' => null, 'rayon' => null]);

        $this->actingAs($this->teacherUser)->get(route('reports.followups.index', $this->report))
            ->assertOk()->assertSee('Siswa ini belum memiliki Pembimbing Siswa');

        $this->actingAs($this->teacherUser)
            ->post(route('reports.letters.store', $this->report), $this->payload())
            ->assertSessionHasErrors('pembimbing');

        $this->assertSame(0, SuratPanggilan::count());
        $this->assertSame(0, Rujukan::count());
        $this->assertSame(0, $this->report->tindakLanjut()->count());
    }
}
