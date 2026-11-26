<?php

namespace App\Http\Controllers;

use App\Http\Requests\Consultation\StoreConsultationResultRequest;
use App\Models\Konsultasi;
use App\Services\CounselingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConsultationResultController extends Controller
{
    public function show(Konsultasi $consultation): View
    {
        Gate::authorize('view', $consultation);

        $consultation->load(['siswa', 'guruBk', 'hasil']);

        return view('consultations.result', ['consultation' => $consultation]);
    }

    public function create(Konsultasi $consultation): View
    {
        Gate::authorize('writeResult', $consultation);

        $consultation->load(['siswa', 'guruBk', 'hasil']);

        return view('consultations.result-form', ['consultation' => $consultation]);
    }

    public function store(StoreConsultationResultRequest $request, Konsultasi $consultation, CounselingService $service): RedirectResponse
    {
        Gate::authorize('writeResult', $consultation);

        $service->completeConsultation($consultation, $request->validated());

        return redirect()->route('consultations.result', $consultation)
            ->with('status', 'Hasil konsultasi tersimpan dan sesi ditandai selesai.');
    }

    public function download(Konsultasi $consultation): StreamedResponse
    {
        Gate::authorize('view', $consultation);

        $consultation->load(['siswa', 'guruBk', 'hasil']);
        abort_unless($consultation->hasil, 404);

        $result = $consultation->hasil;
        $lines = [
            'CATATAN KONSULTASI — RUANG BK SMK WIKRAMA BOGOR',
            str_repeat('=', 48),
            'Topik        : '.$consultation->topik_konsultasi,
            'Siswa        : '.$consultation->siswa?->nama_siswa.' ('.$consultation->siswa?->rombel.')',
            'Guru BK      : '.$consultation->guruBk?->nama_guru,
            'Selesai      : '.$result->tanggal_selesai?->translatedFormat('d F Y'),
            'Evaluasi     : '.($result->tanggal_evaluasi?->translatedFormat('d F Y') ?? '-'),
            '',
            'YANG KITA BICARAKAN',
            $result->rangkuman_masalah,
            '',
            'LANGKAH YANG BISA DICOBA',
            ...$result->langkah()->map(fn (string $step, int $i) => ($i + 1).'. '.$step)->all(),
            '',
            'Catatan ini bersifat pribadi. Jangan dibagikan tanpa persetujuanmu.',
        ];

        $filename = 'catatan-konsultasi-'.$consultation->id_konsultasi.'.txt';

        return response()->streamDownload(function () use ($lines): void {
            echo implode("\r\n", $lines);
        }, $filename, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
