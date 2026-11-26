<?php

namespace App\Http\Controllers;

use App\Http\Requests\TindakLanjut\StoreTindakLanjutRequest;
use App\Models\LaporanBk;
use App\Models\TindakLanjut;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TindakLanjutController extends Controller
{
    public function show(LaporanBk $report): View
    {
        $user = request()->user();
        $allowed = $user->isSiswa()
            ? (int) $report->nis === (int) $user->siswa?->nis
            : (int) $report->id_guru_bk === (int) $user->guruBk?->id_guru_bk;

        abort_unless($allowed, 403);
        $report->load(['siswa', 'guruBk', 'tindakLanjut']);

        return view('tindak-lanjut.index', compact('report'));
    }

    public function store(StoreTindakLanjutRequest $request, LaporanBk $report): RedirectResponse
    {
        abort_unless(
            (int) $report->id_guru_bk === (int) $request->user()->guruBk?->id_guru_bk,
            403
        );

        TindakLanjut::create(array_merge(
            $request->validated(),
            ['id_laporan' => $report->id_laporan, 'tanggal_tindak_lanjut' => now()]
        ));

        return redirect()->route('tindak-lanjut.show', $report)
            ->with('status', 'Tindak lanjut berhasil ditambahkan.');
    }
}
