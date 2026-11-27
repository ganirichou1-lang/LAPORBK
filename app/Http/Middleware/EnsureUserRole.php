<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatasan akses berdasarkan peran: `role:siswa`, `role:guru_bk` atau gabungan `role:siswa,guru_bk`.
 */
class EnsureUserRole
{
    /** Menolak (403) bila peran pengguna tidak termasuk yang diizinkan. */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless(
            $user && in_array($user->role?->value, $roles, true),
            403,
            'Anda tidak memiliki akses ke halaman ini.',
        );

        return $next($request);
    }
}
