<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Models\LaporanBk;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Halaman profil: data akun, ganti kata sandi, dan sinyal kehadiran Guru BK.
 */
class ProfileController extends Controller
{
    /** Halaman profil beserta daftar laporan terkait. */
    public function show(Request $request): View
    {
        $user = $request->user()->load(['siswa', 'guruBk', 'pembimbing' => fn ($query) => $query->withCount('siswa')]);
        $kasusList = collect();
        $laporanTentangSaya = collect();

        if ($user->isSiswa() && $user->siswa) {
            $kasusList = LaporanBk::query()
                ->milikSiswa($user->siswa->nis)
                ->with(['detail.kategori', 'guruBk', 'tindakLanjut'])
                ->latest('tanggal_laporan')
                ->get();

            // Catatan laporan saat siswa ini dilaporkan siswa lain. Data pelapor hanya dimuat untuk
            // menyamarkan namanya di teks tindak lanjut; nama pelapor tidak pernah ditampilkan.
            $laporanTentangSaya = LaporanBk::query()
                ->where('nis_terlapor', $user->siswa->nis)
                ->with(['siswa', 'terlapor', 'detail.kategori', 'guruBk', 'tindakLanjut.suratPanggilan'])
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
            'laporanTentangSaya' => $laporanTentangSaya,
        ]);
    }

    /** Mengganti kata sandi. */
    public function updatePassword(UpdatePasswordRequest $request, ProfileService $profiles): RedirectResponse
    {
        $profiles->changePassword($request->user(), $request->validated('password'));

        return redirect()->route('profile.show')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * Sinyal "masih membuka website" dari browser Guru BK (setiap 45 detik).
     * Pencatatan waktunya dilakukan middleware TrackTeacherPresence.
     */
    public function heartbeat(): Response
    {
        return response()->noContent();
    }
}
