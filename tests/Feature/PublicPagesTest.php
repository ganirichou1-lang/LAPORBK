<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Test halaman publik (tanpa login). */
class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_page_shows_the_school_branding_and_student_registration_link(): void
    {
        $response = $this->withoutVite()->get(route('welcome'));

        $response
            ->assertOk()
            ->assertSee('SMK Wikrama Bogor')
            ->assertSee('smk-wikrama-logo.png')
            ->assertSee(route('register'));
    }

    public function test_registration_page_offers_student_registration_without_a_role_selector(): void
    {
        $response = $this->withoutVite()->get(route('register'));

        $response
            ->assertOk()
            ->assertSee('Daftar sebagai siswa')
            ->assertSee('Akun Guru BK dibuat oleh admin sekolah')
            ->assertDontSee('name="role"');
    }

    public function test_login_page_matches_the_design_and_links_to_password_reset(): void
    {
        $response = $this->withoutVite()->get(route('login'));

        $response
            ->assertOk()
            ->assertSee('Ruang aman untuk setiap ceritamu.')
            ->assertSee('Satu akun, akses yang tepat')
            ->assertSee(route('password.request'));
    }
}
