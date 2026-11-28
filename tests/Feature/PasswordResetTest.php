<?php

namespace Tests\Feature;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test lupa & atur ulang kata sandi. */
class PasswordResetTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    public function test_forgot_password_page_renders(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('Atur ulang kata sandi');
    }

    public function test_response_does_not_reveal_whether_an_email_exists(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'tidak-ada@example.test'])
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_user_can_reset_password_with_a_valid_token(): void
    {
        Notification::fake();
        $token = null;

        $this->post(route('password.email'), ['email' => 'siswa@example.test'])->assertSessionHas('status');

        Notification::assertSentTo($this->studentUser, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'siswa@example.test',
            'password' => 'kata-sandi-baru-9',
            'password_confirmation' => 'kata-sandi-baru-9',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('kata-sandi-baru-9', $this->studentUser->fresh()->password));
        $this->assertTrue(Hash::check('kata-sandi-baru-9', $this->studentUser->siswa->fresh()->password));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->post(route('password.update'), [
            'token' => 'token-palsu',
            'email' => 'siswa@example.test',
            'password' => 'kata-sandi-baru-9',
            'password_confirmation' => 'kata-sandi-baru-9',
        ])->assertSessionHasErrors('email');
    }
}
