<?php

namespace Tests\Feature;

use App\Models\GuruBk;
use App\Models\HasilKonsultasi;
use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test buku kasus siswa. */
class StudentCaseBookTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /** Membuat laporan contoh untuk Guru BK tertentu. */
    private function makeReport(int $teacherId, string $text, string $status = 'diproses'): LaporanBk
    {
        return LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $teacherId, 'tanggal_laporan' => now(),
            'isi_laporan' => $text, 'status_kasus' => $status, 'sumber_laporan' => 'siswa',
        ]);
    }

    /**
     * Menjalankan proses test casebook shows own history and hides other teachers content.
     */
    public function test_casebook_shows_own_history_and_hides_other_teachers_content(): void
    {
        $category = KategoriMasalah::create(['nama_kategori' => 'Kecemasan']);
        $own = $this->makeReport($this->teacher->id_guru_bk, 'Cemas berlebihan saat presentasi.');
        $own->detail()->create(['id_kategori' => $category->id_kategori]);
        $own->tindakLanjut()->create(['tanggal_tindak_lanjut' => now()->subDays(3), 'bentuk_tindakan' => 'Konseling individual']);

        $session = $this->makeConsultation(['status_konsultasi' => 'selesai', 'topik_konsultasi' => 'Mengelola rasa cemas']);
        HasilKonsultasi::create([
            'id_konsultasi' => $session->id_konsultasi, 'rangkuman_masalah' => 'Siswa belajar teknik napas.',
            'saran_solusi' => 'Latihan napas', 'tanggal_selesai' => now(),
        ]);

        $otherTeacher = GuruBk::create([
            'user_id' => User::create(['name' => 'Guru Lain', 'email' => 'gl@example.test', 'password' => 'password-rahasia', 'role' => 'guru_bk'])->id,
            'nama_guru' => 'Guru Lain',
        ]);
        $this->makeReport($otherTeacher->id_guru_bk, 'Isi rahasia milik guru lain.');

        $this->actingAs($this->teacherUser)->get(route('students.casebook', 123456))
            ->assertOk()
            ->assertSee('Buku kasus siswa')
            ->assertSee('Cemas berlebihan saat presentasi.')
            ->assertSee('Mengelola rasa cemas')
            ->assertSee('Siswa belajar teknik napas.')
            ->assertSee('Kecemasan')
            ->assertSee('1 laporan dan 0 konsultasi dengan Guru BK lain')
            ->assertDontSee('Isi rahasia milik guru lain.');

        $this->actingAs($this->teacherUser)->get(route('students.index'))
            ->assertOk()->assertSee(route('students.casebook', 123456), false);
    }

    /**
     * Menjalankan proses test casebook pdf and note.
     */
    public function test_casebook_pdf_and_note(): void
    {
        $this->makeReport($this->teacher->id_guru_bk, 'Sering terlambat masuk kelas.');

        $response = $this->actingAs($this->teacherUser)->get(route('students.casebook.pdf', 123456));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('buku-kasus-123456', (string) $response->headers->get('content-disposition'));

        $this->actingAs($this->teacherUser)
            ->patch(route('students.casebook.note', 123456), ['riwayat_kasus' => 'Orang tua bekerja di luar kota.'])
            ->assertRedirect()->assertSessionHas('status');

        $this->assertSame('Orang tua bekerja di luar kota.', $this->studentUser->siswa->fresh()->riwayat_kasus);
    }

    /**
     * Menjalankan proses test students cannot open casebooks.
     */
    public function test_students_cannot_open_casebooks(): void
    {
        $this->actingAs($this->studentUser)->get(route('students.casebook', 123456))->assertForbidden();
        $this->actingAs($this->studentUser)->get(route('students.casebook.pdf', 123456))->assertForbidden();
        $this->actingAs($this->studentUser)->patch(route('students.casebook.note', 123456), ['riwayat_kasus' => 'x'])->assertForbidden();
    }
}
