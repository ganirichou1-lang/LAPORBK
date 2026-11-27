<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Services\ProfileService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Lupa kata sandi: kirim tautan atur ulang lewat email dan simpan kata sandi baru.
 */
class PasswordResetController extends Controller
{
    /** Formulir lupa kata sandi. */
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    /** Mengirim tautan atur ulang ke email. */
    public function email(ForgotPasswordRequest $request): RedirectResponse
    {
        Password::sendResetLink($request->safe()->only('email'));

        // Pesan yang sama untuk semua kasus agar email terdaftar tidak dapat ditebak.
        return back()->with('status', 'Jika email terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim. Periksa kotak masuk emailmu.');
    }

    /** Formulir kata sandi baru dari tautan email. */
    public function reset(string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => request()->query('email')]);
    }

    /** Menyimpan kata sandi baru. */
    public function update(ResetPasswordRequest $request, ProfileService $profiles): RedirectResponse
    {
        $status = Password::reset(
            $request->safe()->only('email', 'password', 'token'),
            function (User $user, string $password) use ($profiles): void {
                $profiles->changePassword($user, $password);
                $user->setRememberToken(Str::random(60));
                $user->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Tautan atur ulang tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
        }

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }
}
