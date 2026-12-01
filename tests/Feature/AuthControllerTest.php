<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\GuruBk;
use App\Models\User;
use Database\Seeders\GuruBkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Test registrasi siswa dan login. */
class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Menjalankan proses test registration creates a student even if a teacher role is submitted.
     */
    public function test_registration_creates_a_student_even_if_a_teacher_role_is_submitted(): void
    {
        $response = $this->post(route('register.store'), [
            'nis' => 123456,
            'name' => 'Siswa Wikrama',
            'rombel' => 'XII PPLG 1',
            'email' => 'Siswa@Example.Test',
            'password' => 'password-rahasia',
            'password_confirmation' => 'password-rahasia',
            'role' => 'guru_bk',
        ]);

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user = User::where('email', 'siswa@example.test')->firstOrFail();
        $this->assertSame(Role::Siswa, $user->role);
        $this->assertTrue(Hash::check('password-rahasia', $user->password));
        $this->assertDatabaseHas('tb_siswa', [
            'nis' => 123456,
            'user_id' => $user->id,
            'nama_siswa' => 'Siswa Wikrama',
            'rombel' => 'XII PPLG 1',
        ]);
        $this->assertDatabaseCount('tb_guru_bk', 0);
    }

    /**
     * Menjalankan proses test registration rejects missing student details.
     */
    public function test_registration_rejects_missing_student_details(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), []);

        $response
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['nis', 'name', 'rombel', 'email', 'password']);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('tb_siswa', 0);
    }

    /**
     * Menjalankan proses test registered users can sign in with their email.
     */
    public function test_registered_users_can_sign_in_with_their_email(): void
    {
        User::create([
            'name' => 'Siswa Wikrama',
            'email' => 'siswa@example.test',
            'password' => 'password-rahasia',
            'role' => 'siswa',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'siswa@example.test',
            'password' => 'password-rahasia',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    /**
     * Menjalankan proses test teacher account is created only by the seeder.
     */
    public function test_teacher_account_is_created_only_by_the_seeder(): void
    {
        config([
            'bk.teacher.name' => 'Guru Bimbingan',
            'bk.teacher.email' => 'guru@example.test',
            'bk.teacher.password' => 'kata-sandi-rahasia',
        ]);

        $this->seed(GuruBkSeeder::class);

        $user = User::where('email', 'guru@example.test')->firstOrFail();
        $this->assertSame(Role::GuruBk, $user->role);
        $this->assertTrue(Hash::check('kata-sandi-rahasia', $user->password));
        $this->assertDatabaseHas('tb_guru_bk', [
            'user_id' => $user->id,
            'nama_guru' => 'Guru Bimbingan',
            'status_online' => 'offline',
        ]);
        $this->assertInstanceOf(GuruBk::class, $user->guruBk);

        $response = $this->post(route('login.store'), [
            'email' => 'GURU@example.test',
            'password' => 'kata-sandi-rahasia',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }
}
