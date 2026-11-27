<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterStudentRequest;
use App\Services\PresenceService;
use App\Services\StudentRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Masuk, daftar akun siswa, dan keluar.
 */
class AuthController extends Controller
{
    /** Halaman masuk. */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /** Halaman daftar akun siswa. */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /** Menyimpan pendaftaran siswa lalu mengarahkan ke halaman masuk. */
    public function register(RegisterStudentRequest $request, StudentRegistrationService $registration): RedirectResponse
    {
        $registration->register($request->validated());

        return redirect()
            ->route('login')
            ->with('status', 'Pendaftaran berhasil. Silakan masuk dengan akun siswa Anda.');
    }

    /** Memeriksa email & kata sandi, lalu masuk ke dashboard. */
    public function login(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->safe()->only(['email', 'password']), $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** Keluar dari akun (Guru BK otomatis offline). */
    public function logout(Request $request, PresenceService $presence): RedirectResponse
    {
        // Guru BK yang keluar langsung berstatus offline.
        if ($teacher = $request->user()?->guruBk) {
            $presence->goOffline($teacher);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome')->with('status', 'Anda berhasil keluar dari akun.');
    }
}
