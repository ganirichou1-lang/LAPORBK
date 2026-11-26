<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        $user = $request->user();

        return $user->isGuruBk()
            ? view('dashboard.guru', $dashboard->forTeacher($user))
            : view('dashboard.siswa', $dashboard->forStudent($user));
    }
}
