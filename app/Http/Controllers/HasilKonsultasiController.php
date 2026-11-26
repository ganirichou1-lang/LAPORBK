<?php

namespace App\Http\Controllers;

use App\Http\Requests\HasilKonsultasi\StoreHasilKonsultasiRequest;
use App\Models\HasilKonsultasi;
use App\Models\Konsultasi;
use App\Services\CounselingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HasilKonsultasiController extends Controller
{
    public function show(Konsultasi $consultation, CounselingService $service): View
    {
        abort_unless($service->canAccessConsultation(request()->user(), $consultation), 403);
        $consultation->load(['siswa', 'guruBk', 'hasil']);

        return view('consultations.hasil', compact('consultation'));
    }

    public function store(StoreHasilKonsultasiRequest $request, Konsultasi $consultation, CounselingService $service): RedirectResponse
    {
        abort_unless($service->canAccessConsultation($request->user(), $consultation), 403);

        HasilKonsultasi::updateOrCreate(
            ['id_konsultasi' => $consultation->id_konsultasi],
            array_merge($request->validated(), ['tanggal_selesai' => now()])
        );

        $consultation->update(['status_konsultasi' => 'selesai']);

        return redirect()->route('hasil.show', $consultation)
            ->with('status', 'Hasil konsultasi berhasil disimpan.');
    }
}
