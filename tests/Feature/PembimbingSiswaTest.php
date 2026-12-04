<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusRujukan;
use App\Models\CatatanPembimbing;
use App\Models\LaporanBk;
use App\Models\Pembimbing;
use App\Models\Rujukan;
use App\Models\Siswa;
use App\Models\User;
use App\Notifications\PengingatNotification;
use App\Notifications\StatusRujukanNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test peran Pembimbing Siswa: dashboard, hak akses, alur surat panggilan lewat PS, catatan, dan data master. */
class PembimbingSiswaTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    private Pembimbing $mentor;

    private LaporanBk $report;

    /** Menyiapkan siswa (dengan Pembimbing Siswa), Guru BK, dan satu laporan aktif. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
        $this->mentor = $this->makeMentor();

        $this->report = LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => now(),
            'isi_laporan' => 'Rahasia: konflik keluarga yang memengaruhi kehadiran.', 'status_kasus' => 'diproses', 'sumber_laporan' => 'siswa',
        ]);
    }

    /** Guru BK membuat surat panggilan untuk laporan contoh, lalu mengembalikan rujukannya. */
    private function sendLetter(): Rujukan
    {
        $this->actingAs($this->teacherUser)->post(route('reports.letters.store', $this->report), [
            'nama_orang_tua' => 'Ahmad Santoso',
            'hubungan' => 'Ayah',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam' => '09:30',
            'tempat' => 'Ruang BK SMK Wikrama Bogor',
            'keperluan' => 'membicarakan kehadiran siswa di kelas',
        ])->assertSessionHasNoErrors();

        return Rujukan::query()->firstOrFail();
    }

    /**
     * Menjalankan proses test mentor dashboard and pages render.
     */
    public function test_mentor_dashboard_and_pages_render(): void
    {
        $this->sendLetter();

        $this->actingAs($this->mentor->user);

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Ruang pembimbing')
            ->assertSee('Pembimbing Siswa Rayon')
            ->assertSee('Cicurug 1')
            ->assertSee('surat panggilan baru')
            ->assertSee('Siswa Satu')
            // Daftar surat hanya ada di halaman Surat, tidak diulang di dashboard.
            ->assertDontSee('Terima surat');
        $this->get(route('referrals.index'))->assertOk()->assertSee('Konfirmasi surat diterima')->assertSee('Ahmad Santoso');
        $this->get(route('mentees.index'))->assertOk()->assertSee('XII PPLG 1')->assertSee('Siswa Satu');
        $this->get(route('mentees.index', ['kasus' => 'aktif']))->assertOk()->assertSee('Siswa Satu');
        $this->get(route('profile.show'))->assertOk()->assertSee('Tugas Pembimbing Siswa');
        $this->get(route('notifications.index'))->assertOk()->assertSee('Surat panggilan orang tua untuk diteruskan');

        // Pembimbing Siswa melihat ringkasan riwayat BK, bukan isi laporan yang rahasia.
        $this->get(route('mentees.show', 123456))->assertOk()
            ->assertSee($this->report->kode())
            ->assertDontSee('konflik keluarga');
    }

    /**
     * Menjalankan proses test mentor only reaches own pages and students.
     */
    public function test_mentor_only_reaches_own_pages_and_students(): void
    {
        $this->actingAs($this->mentor->user);

        foreach (['messages.index', 'consultations.index', 'consultations.create', 'reports.index', 'reports.create', 'results.index', 'students.index', 'mentors.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->get(route('reports.show', $this->report))->assertForbidden();

        // Siswa di rayon lain tidak dapat dibuka.
        $this->otherStudent();
        $this->get(route('mentees.show', 654321))->assertForbidden();
        $this->post(route('mentees.notes.store', 654321), ['isi_catatan' => 'Catatan untuk siswa lain'])->assertForbidden();

        // Siswa & Guru BK tidak dapat membuka halaman Pembimbing Siswa.
        $this->actingAs($this->studentUser)->get(route('referrals.index'))->assertForbidden();
        $this->actingAs($this->teacherUser)->get(route('mentees.index'))->assertForbidden();
    }

    /**
     * Menjalankan proses test letter reaches parents only through the mentor.
     */
    public function test_letter_reaches_parents_only_through_the_mentor(): void
    {
        $referral = $this->sendLetter();
        $mentorUser = $this->mentor->user;

        // PS dapat mengunduh surat untuk dicetak.
        $pdf = $this->actingAs($mentorUser)->get(route('referrals.letter', $referral));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));

        // Belum bisa ditandai diserahkan sebelum dikonfirmasi diterima.
        $this->actingAs($mentorUser)->patch(route('referrals.deliver', $referral))->assertSessionHas('warning');
        $this->assertSame(StatusRujukan::Menunggu, $referral->fresh()->status_rujukan);

        $this->actingAs($mentorUser)->patch(route('referrals.receive', $referral))
            ->assertRedirect(route('referrals.index'))->assertSessionHas('status');
        $referral->refresh();
        $this->assertSame(StatusRujukan::Diterima, $referral->status_rujukan);
        $this->assertNotNull($referral->tanggal_diterima);

        $this->actingAs($mentorUser)->patch(route('referrals.receive', $referral))->assertSessionHas('warning');

        $this->actingAs($mentorUser)
            ->patch(route('referrals.deliver', $referral), ['catatan_penyerahan' => 'Diserahkan langsung ke ayah siswa.'])
            ->assertRedirect(route('referrals.index'));
        $referral->refresh();
        $this->assertSame(StatusRujukan::Diserahkan, $referral->status_rujukan);
        $this->assertNotNull($referral->tanggal_diserahkan);
        $this->assertSame('Diserahkan langsung ke ayah siswa.', $referral->catatan_penyerahan);

        // Guru BK diberi tahu di setiap langkah dan melihat posisi surat di linimasa tindak lanjut.
        $titles = $this->teacherUser->notifications()->where('type', StatusRujukanNotification::class)
            ->get()->pluck('data.judul')->all();
        $this->assertEqualsCanonicalizing(
            ['Surat panggilan diterima Pembimbing Siswa', 'Surat panggilan sudah sampai ke orang tua'],
            $titles,
        );

        $this->actingAs($this->teacherUser)->get(route('reports.followups.index', $this->report))
            ->assertOk()->assertSee('Diserahkan ke ortu')->assertSee('Diserahkan langsung ke ayah siswa.');
    }

    /**
     * Menjalankan proses test other mentor cannot handle someone elses letter.
     */
    public function test_other_mentor_cannot_handle_someone_elses_letter(): void
    {
        $referral = $this->sendLetter();
        $other = $this->makeMentor('ps-lain@example.test', 'Ciawi 2', null);

        $this->actingAs($other->user);
        $this->get(route('referrals.letter', $referral))->assertForbidden();
        $this->patch(route('referrals.receive', $referral))->assertForbidden();
        $this->patch(route('referrals.deliver', $referral))->assertForbidden();
        $this->get(route('referrals.index'))->assertOk()->assertDontSee('Ahmad Santoso');

        $this->assertSame(StatusRujukan::Menunggu, $referral->fresh()->status_rujukan);
    }

    /**
     * Menjalankan proses test mentor writes notes that the teacher can read.
     */
    public function test_mentor_writes_notes_that_the_teacher_can_read(): void
    {
        $this->actingAs($this->mentor->user)
            ->post(route('mentees.notes.store', 123456), ['isi_catatan' => ''])
            ->assertSessionHasErrors('isi_catatan');

        $this->actingAs($this->mentor->user)
            ->post(route('mentees.notes.store', 123456), ['isi_catatan' => 'Sudah rutin masuk kelas pagi seminggu terakhir.'])
            ->assertRedirect(route('mentees.show', 123456));

        $note = CatatanPembimbing::query()->firstOrFail();
        $this->assertSame($this->mentor->id_pembimbing, (int) $note->id_pembimbing);

        $this->actingAs($this->teacherUser)->get(route('students.casebook', 123456))
            ->assertOk()->assertSee('Catatan Pembimbing Siswa')->assertSee('Sudah rutin masuk kelas pagi');

        // Catatan hanya dapat dihapus penulisnya.
        $this->actingAs($this->mentor->user)->delete(route('mentees.notes.destroy', [123456, $note]))->assertRedirect();
        $this->assertSame(0, CatatanPembimbing::count());
    }

    /**
     * Menjalankan proses test teacher manages mentors and assigns students.
     */
    public function test_teacher_manages_mentors_and_assigns_students(): void
    {
        $this->actingAs($this->teacherUser)->get(route('mentors.index'))->assertOk()->assertSee('Cicurug 1');

        $this->actingAs($this->teacherUser)->post(route('mentors.store'), [
            'nama_pembimbing' => 'Bu Rina', 'rayon' => 'Ciawi 1', 'email' => 'RINA@example.test', 'password' => 'password-rahasia',
        ])->assertRedirect(route('mentors.index'));

        $rina = Pembimbing::query()->where('rayon', 'Ciawi 1')->firstOrFail();
        $this->assertSame(Role::PembimbingSiswa, $rina->user->role);
        $this->assertSame('rina@example.test', $rina->user->email);

        // Rayon unik: satu rayon satu Pembimbing Siswa.
        $this->actingAs($this->teacherUser)->post(route('mentors.store'), [
            'nama_pembimbing' => 'Pak Dobel', 'rayon' => 'Ciawi 1', 'email' => 'dobel@example.test', 'password' => 'password-rahasia',
        ])->assertSessionHasErrors('rayon');

        // Siswa dipindahkan ke rayon Bu Rina: rayon siswa ikut berubah.
        $this->actingAs($this->teacherUser)->patch(route('students.update', 123456), [
            'nama_siswa' => 'Siswa Satu', 'rombel' => 'XII PPLG 1', 'email' => 'siswa@example.test', 'id_pembimbing' => $rina->id_pembimbing,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Ciawi 1', Siswa::findOrFail(123456)->rayon);

        // Mengganti nama rayon PS ikut memperbarui rayon siswa bimbingannya.
        $this->actingAs($this->teacherUser)->patch(route('mentors.update', $rina), [
            'nama_pembimbing' => 'Bu Rina', 'rayon' => 'Ciawi 3', 'email' => 'rina@example.test',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Ciawi 3', Siswa::findOrFail(123456)->rayon);

        // PS yang masih punya siswa tidak dapat dihapus.
        $this->actingAs($this->teacherUser)->delete(route('mentors.destroy', $rina))->assertSessionHas('warning');
        $this->assertNotNull($rina->fresh());

        // PS tanpa siswa & riwayat dapat dihapus beserta akunnya.
        $this->actingAs($this->teacherUser)->delete(route('mentors.destroy', $this->mentor))->assertSessionHas('status');
        $this->assertNull(Pembimbing::find($this->mentor->id_pembimbing));
        $this->assertNull(User::find($this->mentor->user_id));

        // Akun baru dapat masuk ke dashboard Pembimbing Siswa.
        $this->actingAs($rina->user->fresh())->get(route('dashboard'))->assertOk()->assertSee('Ruang pembimbing');
    }

    /**
     * Menjalankan proses test reminder goes to mentor when tomorrows letter is not delivered.
     */
    public function test_reminder_goes_to_mentor_when_tomorrows_letter_is_not_delivered(): void
    {
        $referral = $this->sendLetter();
        $referral->update(['tanggal_panggilan' => now()->addDay()->setTime(9, 0)]);

        $this->artisan('bk:kirim-pengingat')->assertSuccessful();
        $this->artisan('bk:kirim-pengingat')->assertSuccessful();

        $reminders = $this->mentor->user->notifications()->where('type', PengingatNotification::class)->get();
        $this->assertCount(1, $reminders);
        $this->assertSame('Surat panggilan besok belum diserahkan', $reminders->first()->data['judul']);
    }
}
