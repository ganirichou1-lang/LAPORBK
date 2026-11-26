<?php

namespace App\Http\Controllers;

use App\Enums\StatusOnline;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdatePresenceRequest;
use App\Models\LaporanBk;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load(['siswa', 'guruBk']);
        $kasusList = collect();

        if ($user->isSiswa() && $user->siswa) {
            $kasusList = LaporanBk::query()
                ->milikSiswa($user->siswa->nis)
                ->with(['detail.kategori', 'guruBk', 'tindakLanjut'])
                ->latest('tanggal_laporan')
                ->get();
        } elseif ($user->isGuruBk() && $user->guruBk) {
            $kasusList = LaporanBk::query()
                ->where('id_guru_bk', $user->guruBk->id_guru_bk)
                ->with(['siswa', 'detail.kategori', 'tindakLanjut'])
                ->latest('tanggal_laporan')
                ->limit(10)
                ->get();
        }

        return view('profile.show', [
            'user' => $user,
            'kasusList' => $kasusList,
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request, ProfileService $profiles): RedirectResponse
    {
        $profiles->changePassword($request->user(), $request->validated('password'));

        return redirect()->route('profile.show')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    public function updatePresence(UpdatePresenceRequest $request, ProfileService $profiles): RedirectResponse
    {
        $status = StatusOnline::from($request->validated('status_online'));
        $profiles->setPresence($request->user(), $status);

        return back()->with('status', $status === StatusOnline::Online
            ? 'Kamu sekarang online dan siap mendampingi.'
            : 'Status diubah menjadi offline.');
    }
}
