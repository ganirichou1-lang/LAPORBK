<?php

namespace Tests\Feature;

use App\Models\LaporanBk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/**
 * Tidak ada tombol ganda (profil, keluar, pesan, surat masuk) dan
 * halaman "Pengajuan konsultasi" Guru BK terpisah dari halaman jadwal.
 */
class NavigationAndRequestsPageTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    public function test_profile_and_logout_buttons_appear_only_once_for_every_role(): void
    {
        $mentor = $this->makeMentor();

        foreach ([$this->studentUser, $this->teacherUser, $mentor->user] as $user) {
            foreach (['notifications.index', 'profile.show'] as $page) {
                $html = $this->actingAs($user)->get(route($page))->assertOk()->getContent();

                $this->assertSame(1, substr_count($html, 'href="'.route('profile.show').'"'), "Tautan profil ganda di {$page} ({$user->role->value})");
                $this->assertSame(1, substr_count($html, 'action="'.route('logout').'"'), "Tombol keluar ganda di {$page} ({$user->role->value})");
            }
        }

        // "Pesan" hanya di menu samping (dan bilah bawah ponsel), tidak lagi di menu akun.
        $html = $this->actingAs($this->teacherUser)->get(route('notifications.index'))->getContent();
        $this->assertSame(2, substr_count($html, 'href="'.route('messages.index').'"'));
    }

    public function test_mentor_reaches_letters_only_from_the_letters_menu(): void
    {
        $mentor = $this->makeMentor();
        LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => now(),
            'isi_laporan' => 'Laporan aktif untuk siswa bimbingan.', 'status_kasus' => 'diproses', 'sumber_laporan' => 'siswa',
        ]);

        $this->actingAs($mentor->user);

        foreach (['dashboard', 'profile.show', 'mentees.index', 'notifications.index'] as $page) {
            $html = $this->get(route($page))->assertOk()->getContent();

            // Menu "Surat" di sidebar + bilah bawah ponsel = satu menu yang sama, tanpa pintasan tambahan.
            $this->assertSame(2, substr_count($html, 'href="'.route('referrals.index').'"'), "Tombol surat ganda di {$page}");
            $this->assertStringNotContainsString('Lihat surat masuk', $html);
        }
    }

    public function test_teacher_has_a_separate_consultation_requests_page(): void
    {
        $consultation = $this->makeConsultation(['topik_konsultasi' => 'Bingung memilih jurusan kuliah']);

        $this->actingAs($this->teacherUser)->get(route('consultations.requests'))
            ->assertOk()
            ->assertSee('Pengajuan konsultasi')
            ->assertSee('Bingung memilih jurusan kuliah')
            ->assertSee('pengajuan-'.$consultation->id_konsultasi)
            ->assertSee('Ubah waktu');

        // Halaman jadwal: blokir jadwal di samping kalender, antrean pengajuan tidak lagi di sini.
        $this->actingAs($this->teacherUser)->get(route('consultations.index'))
            ->assertOk()
            ->assertSee('Atur jadwal')
            ->assertSee('Blokir jadwal')
            ->assertDontSee('Bingung memilih jurusan kuliah')
            ->assertDontSee('pengajuan-title', false);

        // Menu "Pengajuan" dengan lencana jumlah pengajuan menunggu.
        $this->actingAs($this->teacherUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('consultations.requests'))
            ->assertSee('1 menunggu tindakan');

        // Menerima pengajuan dari halaman pengajuan kembali ke halaman yang sama.
        $this->actingAs($this->teacherUser)
            ->from(route('consultations.requests'))
            ->patch(route('consultations.update', $consultation), ['status_konsultasi' => 'berlangsung'])
            ->assertRedirect(route('consultations.requests'));

        $this->actingAs($this->teacherUser)->get(route('consultations.requests'))
            ->assertOk()->assertSee('Tidak ada pengajuan menunggu');

        $this->actingAs($this->studentUser)->get(route('consultations.requests'))->assertForbidden();
    }
}
