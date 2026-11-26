<?php

namespace App\Http\Controllers;

use App\Enums\StatusTindakLanjut;
use App\Http\Requests\FollowUp\StoreFollowUpRequest;
use App\Http\Requests\FollowUp\UpdateFollowUpRequest;
use App\Models\LaporanBk;
use App\Models\TindakLanjut;
use App\Services\CaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FollowUpController extends Controller
{
    public function index(LaporanBk $report): View
    {
        Gate::authorize('view', $report);

        $report->load(['siswa', 'guruBk', 'tindakLanjut']);

        $done = $report->tindakLanjut->filter(fn (TindakLanjut $t) => $t->status() === StatusTindakLanjut::Terlaksana)->count();

        return view('reports.followups', [
            'report' => $report,
            'doneCount' => $done,
            'totalCount' => $report->tindakLanjut->count(),
        ]);
    }

    public function store(StoreFollowUpRequest $request, LaporanBk $report, CaseService $cases): RedirectResponse
    {
        Gate::authorize('manage', $report);

        $cases->addFollowUp($report, $request->validated());

        return redirect()->route('reports.followups.index', $report)->with('status', 'Tindakan baru ditambahkan ke linimasa.');
    }

    public function update(UpdateFollowUpRequest $request, LaporanBk $report, TindakLanjut $followUp, CaseService $cases): RedirectResponse
    {
        Gate::authorize('manage', $report);
        abort_unless((int) $followUp->id_laporan === (int) $report->id_laporan, 404);

        $cases->recordFollowUpResult($followUp, $request->validated('hasil_tindak_lanjut'));

        return redirect()->route('reports.followups.index', $report)->with('status', 'Hasil tindak lanjut dicatat.');
    }
}
