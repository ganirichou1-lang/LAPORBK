<?php

namespace App\Http\Controllers;

use App\Enums\StatusKasus;
use App\Exports\CaseReportExport;
use App\Http\Requests\Report\CompleteReportRequest;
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

/**
 * Laporan BK: daftar, buat, detail, proses, selesaikan, hasil, dan ekspor Excel/PDF.
 */
class ReportController extends Controller
{
    /** @var array<string, string> */
    public const SORTS = [
        'terbaru' => 'Terbaru',
        'terlama' => 'Terlama',
        'status' => 'Status (baru → selesai)',
    ];

    /** Siswa: "Laporan saya". Guru BK: daftar kasus. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = StatusKasus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('q'));
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS) ? (string) $request->query('sort') : 'terbaru';

        $query = LaporanBk::query()
            ->with(['siswa', 'guruBk', 'detail.kategori'])
            ->when($filter, fn ($q) => $q->where('status_kasus', $filter->value))
            ->when($search !== '', fn ($q) => $q->cari($search))
            ->urutkan($sort);

        $user->isSiswa()
            ? $query->milikSiswa($user->siswa?->nis)
            : $query->untukGuru($user->guruBk?->id_guru_bk);

        return view('reports.index', [
            'reports' => $query->paginate(10)->withQueryString(),
            'filter' => $filter,
            'search' => $search,
            'sort' => $sort,
            'sorts' => self::SORTS,
        ]);
    }

    /** Formulir buat laporan (siswa memilih Guru BK, Guru BK memilih siswa). */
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

    /** Menyimpan laporan baru beserta kategori & lampiran. */
    public function store(StoreReportRequest $request, CounselingService $service): RedirectResponse
    {
        Gate::authorize('create', LaporanBk::class);

        $report = $service->createReport($request->user(), $request->validated());

        return redirect()->route('reports.show', $report)
            ->with('status', $request->user()->isGuruBk()
                ? 'Laporan berhasil dibuat dan dapat dilihat siswa terkait serta Guru BK yang ditugaskan.'
                : 'Laporan berhasil dikirim dan dapat dilihat olehmu serta Guru BK yang kamu pilih.');
    }

    /**
     * Siswa: ringkasan laporan. Guru BK: "Detail kasus".
     * Aduan siswa yang baru dibuka Guru BK yang dituju berubah menjadi "Dibaca";
     * laporan berstatus "Diproses" langsung diarahkan ke halaman tindak lanjut (kecuali ?detail=1).
     */
    public function show(Request $request, LaporanBk $report, CaseService $cases): View|RedirectResponse
    {
        Gate::authorize('view', $report);

        if (Gate::allows('manage', $report)) {
            $cases->markAsRead($report);

            if ($report->status_kasus === StatusKasus::Diproses && ! $request->boolean('detail')) {
                return redirect()->route('reports.followups.index', $report);
            }
        }

        $report->load(['siswa', 'guruBk', 'detail.kategori', 'tindakLanjut', 'riwayatStatus', 'lampiran']);

        return view('reports.show', [
            'report' => $report,
            'canEdit' => Gate::allows('edit', $report),
            'categories' => KategoriMasalah::query()->orderBy('id_kategori')->get(),
        ]);
    }

    /** Menyimpan detail laporan buatan Guru BK, lalu mengarahkan sesuai status. */
    public function update(UpdateReportRequest $request, LaporanBk $report, CaseService $cases): RedirectResponse
    {
        Gate::authorize('edit', $report);

        $cases->updateCase($report, $request->validated());

        return match ($report->status_kasus) {
            StatusKasus::Diproses => redirect()->route('reports.followups.index', $report)
                ->with('status', 'Laporan diproses. Catat tindak lanjutnya di sini.'),
            StatusKasus::Selesai => redirect()->route('reports.result', $report)
                ->with('status', 'Laporan selesai. Berikut hasil laporannya.'),
            default => back()->with('status', 'Detail kasus berhasil disimpan.'),
        };
    }

    /** Tombol "Lanjutkan proses": laporan menjadi "diproses" lalu langsung ke halaman tindak lanjut. */
    public function process(LaporanBk $report, CaseService $cases): RedirectResponse
    {
        Gate::authorize('process', $report);

        $cases->processCase($report);

        return redirect()->route('reports.followups.index', $report)
            ->with('status', 'Laporan diproses. Catat tindak lanjutnya di sini.');
    }

    /** Menyelesaikan laporan dari halaman tindak lanjut (oleh Guru BK yang dituju). */
    public function complete(CompleteReportRequest $request, LaporanBk $report, CaseService $cases): RedirectResponse
    {
        Gate::authorize('manage', $report);
        abort_if($report->status_kasus === StatusKasus::Selesai, 409, 'Laporan sudah selesai.');

        $cases->completeCase($report, $request->validated('kesimpulan_laporan'));

        return redirect()->route('reports.result', $report)
            ->with('status', 'Laporan selesai. Berikut hasil laporannya.');
    }

    /** Hasil laporan: ringkasan akhir laporan yang sudah selesai (siswa terkait & Guru BK). */
    public function result(LaporanBk $report): View|RedirectResponse
    {
        Gate::authorize('view', $report);

        if ($report->status_kasus !== StatusKasus::Selesai) {
            return redirect()->route('reports.show', $report)
                ->with('warning', 'Hasil laporan tersedia setelah laporan berstatus Selesai.');
        }

        $report->load(['siswa', 'guruBk', 'detail.kategori', 'tindakLanjut', 'riwayatStatus', 'lampiran']);

        return view('reports.result', ['report' => $report]);
    }

    /** Ekspor daftar laporan ke Excel. */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        Gate::authorize('viewAny', LaporanBk::class);

        return Excel::download(
            new CaseReportExport($user->guruBk?->id_guru_bk),
            'laporan-bk.xlsx'
        );
    }

    /** Ekspor daftar laporan ke PDF. */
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
