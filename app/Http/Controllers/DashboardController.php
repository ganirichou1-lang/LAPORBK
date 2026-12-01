<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman beranda setelah masuk (siswa, Guru BK, atau Pembimbing Siswa).
 */
class DashboardController extends Controller
{
    /** Menampilkan dashboard sesuai peran. */
    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        $user = $request->user();

        return match (true) {
            $user->isGuruBk() => view('dashboard.guru', $dashboard->forTeacher($user)),
            $user->isPembimbing() => view('dashboard.pembimbing', $dashboard->forMentor($user)),
            default => view('dashboard.siswa', $dashboard->forStudent($user)),
        };
    }
}
