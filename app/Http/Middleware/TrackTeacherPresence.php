<?php

namespace App\Http\Middleware;

use App\Services\PresenceService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setiap kali Guru BK membuka halaman (atau browser mengirim sinyal kehadiran),
 * waktu aktivitas terakhirnya dicatat sehingga statusnya otomatis menjadi online.
 */
/**
 * Mendefinisikan TrackTeacherPresence beserta aturan dan perilakunya.
 */
class TrackTeacherPresence
{
    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly PresenceService $presence) {}

    /** Mencatat aktivitas Guru BK sebelum permintaan diproses. */
    public function handle(Request $request, Closure $next): Response
    {
        $teacher = $request->user()?->isGuruBk() ? $request->user()->guruBk : null;

        if ($teacher && ! $request->routeIs('logout')) {
            $this->presence->touch($teacher);
        }

        return $next($request);
    }
}
