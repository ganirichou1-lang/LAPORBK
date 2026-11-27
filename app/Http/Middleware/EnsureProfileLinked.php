<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan akun sudah tertaut ke data siswa / Guru BK sebelum memakai fitur layanan.
 * Akun tanpa profil diarahkan ke profil dengan penjelasan, bukan menampilkan galat 403 yang membingungkan.
 */
class EnsureProfileLinked
{
    /** Mengarahkan ke profil bila akun belum tertaut ke data siswa/Guru BK. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $linked = $user && ($user->isSiswa() ? $user->siswa !== null : $user->guruBk !== null);

        if (! $linked) {
            return redirect()
                ->route('profile.show')
                ->with('warning', 'Akunmu belum tertaut ke data '.($user?->isGuruBk() ? 'Guru BK' : 'siswa').'. Hubungi admin sekolah.');
        }

        return $next($request);
    }
}
