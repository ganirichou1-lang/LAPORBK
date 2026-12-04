<?php

namespace App\Http\Controllers;

use App\Enums\StatusTindakLanjut;
use App\Http\Requests\FollowUp\StoreFollowUpRequest;
use App\Http\Requests\FollowUp\UpdateFollowUpRequest;
use App\Models\LaporanBk;
use App\Models\Siswa;
use App\Models\TindakLanjut;
use App\Services\CaseService;
use App\Services\SuratPanggilanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Linimasa tindak lanjut sebuah laporan: lihat, tambah tindakan, dan catat hasil.
 */
class FollowUpController extends Controller
{
    /** Linimasa tindak lanjut sebuah laporan. */
    public function index(LaporanBk $report, SuratPanggilanService $letters): View
    {
        Gate::authorize('view', $report);

        $report->load(['siswa.pembimbing', 'terlapor.pembimbing', 'guruBk', 'tindakLanjut', 'suratPanggilan.siswa', 'suratPanggilan.rujukan.pembimbing']);

        $done = $report->tindakLanjut->filter(fn (TindakLanjut $t) => $t->status() === StatusTindakLanjut::Terlaksana)->count();
        $canManage = Gate::allows('manage', $report);

        return view('reports.followups', [
            'report' => $report,
            'doneCount' => $done,
            'totalCount' => $report->tindakLanjut->count(),
            // Formulir surat panggilan: pilihan siswa yang orang tuanya dipanggil (bawaan: siswa terlapor).
            'letterStudents' => $canManage
                ? Siswa::query()->with('pembimbing')->orderBy('nama_siswa')->get()
                : collect(),
            'defaultLetterNis' => $canManage ? $letters->defaultStudent($report)?->nis : null,
        ]);
    }

    /** Menambah tindakan baru. */
    public function store(StoreFollowUpRequest $request, LaporanBk $report, CaseService $cases): RedirectResponse
    {
        Gate::authorize('manage', $report);

        $cases->addFollowUp($report, $request->validated());

        return redirect()->route('reports.followups.index', $report)->with('status', 'Tindakan baru ditambahkan ke linimasa.');
    }

    /** Mencatat hasil sebuah tindakan. */
    public function update(UpdateFollowUpRequest $request, LaporanBk $report, TindakLanjut $followUp, CaseService $cases): RedirectResponse
    {
        Gate::authorize('manage', $report);
        abort_unless((int) $followUp->id_laporan === (int) $report->id_laporan, 404);

        $cases->recordFollowUpResult($followUp, $request->validated('hasil_tindak_lanjut'));

        return redirect()->route('reports.followups.index', $report)->with('status', 'Hasil tindak lanjut dicatat.');
    }
}
