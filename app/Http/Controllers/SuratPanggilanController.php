<?php

namespace App\Http\Controllers;

use App\Enums\StatusKasus;
use App\Http\Requests\Report\StoreSuratPanggilanRequest;
use App\Models\LaporanBk;
use App\Models\SuratPanggilan;
use App\Services\SuratPanggilanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Surat panggilan orang tua: buat surat dari laporan dan unduh PDF.
 */
class SuratPanggilanController extends Controller
{
    /** Membuat surat panggilan & mencatatnya sebagai tindak lanjut. */
    public function store(StoreSuratPanggilanRequest $request, LaporanBk $report, SuratPanggilanService $letters): RedirectResponse
    {
        abort_if($report->status_kasus === StatusKasus::Selesai, 403, 'Laporan yang sudah selesai tidak dapat dibuatkan surat panggilan.');

        $letter = $letters->create($report, $request->validated());

        return redirect()->route('reports.followups.index', $report)
            ->with('status', 'Surat panggilan '.$letter->nomor_surat.' dibuat dan dicatat sebagai tindak lanjut.');
    }

    /** Mengunduh surat panggilan sebagai PDF. */
    public function pdf(LaporanBk $report, SuratPanggilan $letter): Response
    {
        Gate::authorize('manage', $report);
        abort_unless((int) $letter->id_laporan === (int) $report->id_laporan, 404);

        $report->loadMissing(['siswa', 'guruBk']);

        return Pdf::loadView('letters.pdf', [
            'letter' => $letter,
            'report' => $report,
            'school' => config('bk.school'),
        ])->setPaper('a4')->download('surat-panggilan-'.Str::slug($letter->nomor_surat).'.pdf');
    }
}
