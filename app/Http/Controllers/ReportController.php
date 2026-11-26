<?php

namespace App\Http\Controllers;

use App\Enums\StatusKasus;
use App\Exports\CaseReportExport;
use App\Http\Requests\Report\StoreReportRequest;
use App\Http\Requests\Report\UpdateReportRequest;
use App\Models\GuruBk;
use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use App\Models\Siswa;
use App\Services\CaseService;
use App\Services\CounselingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    /** Siswa: "Laporan saya". Guru BK: daftar kasus. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = StatusKasus::tryFrom((string) $request->query('status'));

        $query = LaporanBk::query()
            ->with(['siswa', 'guruBk', 'detail.kategori'])
            ->when($filter, fn ($q) => $q->where('status_kasus', $filter->value))
            ->latest('tanggal_laporan');

        $user->isSiswa()
            ? $query->milikSiswa($user->siswa?->nis)
            : $query->untukGuru($user->guruBk?->id_guru_bk);

        return view('reports.index', [
            'reports' => $query->paginate(10)->withQueryString(),
            'filter' => $filter,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', LaporanBk::class);
        $isTeacher = $request->user()->isGuruBk();

        return view('reports.create', [
            'isTeacher' => $isTeacher,
            'teachers' => $isTeacher ? collect() : GuruBk::query()->orderBy('nama_guru')->get(),
            'students' => $isTeacher ? Siswa::query()->orderBy('nama_siswa')->get() : collect(),
            'categories' => KategoriMasalah::query()->orderBy('id_kategori')->get(),
        ]);
    }

    public function store(StoreReportRequest $request, CounselingService $service): RedirectResponse
    {
        Gate::authorize('create', LaporanBk::class);

        $report = $service->createReport($request->user(), $request->validated());

        return redirect()->route('reports.show', $report)
            ->with('status', $request->user()->isGuruBk()
                ? 'Laporan berhasil dibuat dan dapat dilihat siswa terkait serta Guru BK yang ditugaskan.'
                : 'Laporan berhasil dikirim dan dapat dilihat olehmu serta Guru BK yang kamu pilih.');
    }

    /** Siswa: ringkasan laporan. Guru BK: "Detail kasus". */
    public function show(LaporanBk $report): View
    {
        Gate::authorize('view', $report);

        $report->load(['siswa', 'guruBk', 'detail.kategori', 'tindakLanjut']);

        return view('reports.show', [
            'report' => $report,
            'categories' => KategoriMasalah::query()->orderBy('id_kategori')->get(),
        ]);
    }

    public function update(UpdateReportRequest $request, LaporanBk $report, CaseService $cases): RedirectResponse
    {
        Gate::authorize('manage', $report);

        $cases->updateCase($report, $request->validated());

        return back()->with('status', 'Detail kasus berhasil disimpan.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        Gate::authorize('viewAny', LaporanBk::class);

        return Excel::download(
            new CaseReportExport($user->guruBk?->id_guru_bk),
            'laporan-bk.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $user = $request->user();
        Gate::authorize('viewAny', LaporanBk::class);

        $reports = LaporanBk::query()
            ->untukGuru($user->guruBk?->id_guru_bk)
            ->with(['siswa', 'guruBk', 'detail.kategori', 'tindakLanjut'])
            ->latest('tanggal_laporan')
            ->get();

        return Pdf::loadView('reports.pdf', [
            'reports' => $reports,
            'exportedAt' => now(),
        ])->download('laporan-bk.pdf');
    }
}
