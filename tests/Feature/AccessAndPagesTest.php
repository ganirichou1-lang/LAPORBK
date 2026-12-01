<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test hak akses halaman, header keamanan, dan ganti kata sandi. */
class AccessAndPagesTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /**
     * Menjalankan proses test guests are redirected to login.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['dashboard', 'consultations.index', 'messages.index', 'reports.index', 'profile.show'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    /**
     * Menjalankan proses test authenticated users are redirected away from login.
     */
    public function test_authenticated_users_are_redirected_away_from_login(): void
    {
        $this->actingAs($this->studentUser)->get(route('login'))->assertRedirect(route('dashboard'));
    }

    /**
     * Menjalankan proses test every main page renders for a student.
     */
    public function test_every_main_page_renders_for_a_student(): void
    {
        $consultation = $this->makeConsultation(['status_konsultasi' => 'berlangsung']);

        $this->actingAs($this->studentUser);

        $this->get(route('dashboard'))->assertOk()->assertSee('Halo, Siswa')->assertSee('Tidak harus dipendam sendiri.');
        $this->get(route('consultations.index'))->assertOk()->assertSee('Jadwal konsultasi');
        $this->get(route('consultations.create'))->assertOk()->assertSee('Kirim pengajuan');
        $this->get(route('consultations.show', $consultation))->assertOk()->assertSee('Percakapan ini bersifat pribadi dan aman');
        $this->get(route('messages.index'))->assertOk();
        $this->get(route('reports.index'))->assertOk();
        $this->get(route('reports.create'))->assertOk();
        $this->get(route('profile.show'))->assertOk()->assertSee('Ubah kata sandi');
    }

    /**
     * Menjalankan proses test every main page renders for a teacher and student only pages are blocked.
     */
    public function test_every_main_page_renders_for_a_teacher_and_student_only_pages_are_blocked(): void
    {
        $consultation = $this->makeConsultation();

        $this->actingAs($this->teacherUser);

        $this->get(route('dashboard'))->assertOk()->assertSee('Ruang guru')->assertSee('Antrean konsultasi baru');
        $this->get(route('consultations.index'))->assertOk()->assertSee('Atur jadwal')->assertSee('Slot jam kosong');
        $this->get(route('consultations.index', ['tanggal' => 'bukan-tanggal']))->assertOk();
        $this->get(route('consultations.show', $consultation))->assertOk();
        $this->get(route('messages.index'))->assertOk();
        $this->get(route('reports.index'))->assertOk();
        $this->get(route('profile.show'))->assertOk();

        $this->get(route('consultations.create'))->assertForbidden();
        $this->get(route('reports.create'))->assertOk()->assertSee('Siswa terkait');
    }

    /**
     * Menjalankan proses test account without a linked profile is sent to the profile page.
     */
    public function test_account_without_a_linked_profile_is_sent_to_the_profile_page(): void
    {
        $orphan = User::create([
            'name' => 'Tanpa Profil', 'email' => 'orphan@example.test', 'password' => 'password-rahasia', 'role' => 'siswa',
        ]);

        $this->actingAs($orphan)->get(route('dashboard'))->assertRedirect(route('profile.show'));
        $this->actingAs($orphan)->get(route('profile.show'))->assertOk();
    }

    /**
     * Menjalankan proses test security headers are sent.
     */
    public function test_security_headers_are_sent(): void
    {
        $this->get(route('welcome'))
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    /**
     * Menjalankan proses test user can change password and student copy stays in sync.
     */
    public function test_user_can_change_password_and_student_copy_stays_in_sync(): void
    {
        $this->actingAs($this->studentUser)
            ->patch(route('profile.password'), [
                'current_password' => 'password-rahasia',
                'password' => 'kata-sandi-baru-1',
                'password_confirmation' => 'kata-sandi-baru-1',
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertTrue(\Hash::check('kata-sandi-baru-1', $this->studentUser->fresh()->password));
        $this->assertTrue(\Hash::check('kata-sandi-baru-1', $this->studentUser->siswa->fresh()->password));

        $this->actingAs($this->studentUser)
            ->patch(route('profile.password'), [
                'current_password' => 'salah-total',
                'password' => 'kata-sandi-baru-2',
                'password_confirmation' => 'kata-sandi-baru-2',
            ])
            ->assertSessionHasErrors('current_password');
    }
}
