<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan akun sudah tertaut ke data siswa / Guru BK / Pembimbing Siswa sebelum memakai fitur layanan.
 * Akun tanpa profil diarahkan ke profil dengan penjelasan, bukan menampilkan galat 403 yang membingungkan.
 */
/**
 * Mendefinisikan EnsureProfileLinked beserta aturan dan perilakunya.
 */
class EnsureProfileLinked
{
    /** Mengarahkan ke profil bila akun belum tertaut ke data profil sesuai perannya. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->hasLinkedProfile()) {
            return redirect()
                ->route('profile.show')
                ->with('warning', 'Akunmu belum tertaut ke data '.($user?->role?->label() ?? 'siswa').'. Hubungi admin sekolah.');
        }

        return $next($request);
    }
}
