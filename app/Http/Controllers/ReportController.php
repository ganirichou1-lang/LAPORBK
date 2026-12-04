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
use Illuminate\Support\Arr;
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

    /**
     * Formulir buat laporan.
     * Siswa memilih Guru BK tujuan dan (opsional) siswa lain yang dilaporkan; Guru BK memilih siswa terkait.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', LaporanBk::class);
        $isTeacher = $request->user()->isGuruBk();

        return view('reports.create', [
            'isTeacher' => $isTeacher,
            'teachers' => $isTeacher ? collect() : GuruBk::query()->orderBy('nama_guru')->get(),
            'students' => Siswa::query()
                ->when(! $isTeacher, fn ($query) => $query->whereKeyNot($request->user()->siswa?->nis))
                ->orderBy('nama_siswa')
                ->get(),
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
    /**
     * Menjalankan proses show.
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

        $report->load(['siswa', 'terlapor', 'guruBk', 'detail.kategori', 'tindakLanjut', 'riwayatStatus', 'lampiran']);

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

        $report->load(['siswa', 'terlapor', 'guruBk', 'detail.kategori', 'tindakLanjut', 'riwayatStatus', 'lampiran']);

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

        // SQL mentah (dulu ORM: LaporanBk::untukGuru()->with(['siswa', 'guruBk', ...])->latest('tanggal_laporan')->get()).
        // Dua INNER JOIN menggantikan with('siswa') (kolom nis) dan with('guruBk') (kolom id_guru_bk).
        $reports = LaporanBk::fromQuery(
            'SELECT tb_laporan_bk.*,
                    tb_siswa.user_id         AS siswa_user_id,
                    tb_siswa.nama_siswa      AS siswa_nama_siswa,
                    tb_siswa.rombel          AS siswa_rombel,
                    tb_siswa.riwayat_kasus   AS siswa_riwayat_kasus,
                    tb_guru_bk.nama_guru     AS guru_nama_guru,
                    tb_guru_bk.status_online AS guru_status_online,
                    tb_guru_bk.user_id       AS guru_user_id,
                    tb_guru_bk.terakhir_aktif AS guru_terakhir_aktif
             FROM tb_laporan_bk
             INNER JOIN tb_siswa   ON tb_siswa.nis = tb_laporan_bk.nis
             INNER JOIN tb_guru_bk ON tb_guru_bk.id_guru_bk = tb_laporan_bk.id_guru_bk
             WHERE tb_laporan_bk.id_guru_bk = ?
             ORDER BY tb_laporan_bk.tanggal_laporan DESC',
            [$user->guruBk?->id_guru_bk ?? -1]
        )->each(function (LaporanBk $report): void {
            // Kolom hasil JOIN dipindah menjadi relasi "siswa" dan "guruBk" agar view PDF tetap sama.
            $row = $report->getAttributes();

            $report->setRelation('siswa', (new Siswa)->newFromBuilder([
                'nis' => $row['nis'],
                'user_id' => $row['siswa_user_id'],
                'nama_siswa' => $row['siswa_nama_siswa'],
                'rombel' => $row['siswa_rombel'],
                'riwayat_kasus' => $row['siswa_riwayat_kasus'],
            ]));
            $report->setRelation('guruBk', (new GuruBk)->newFromBuilder([
                'id_guru_bk' => $row['id_guru_bk'],
                'nama_guru' => $row['guru_nama_guru'],
                'status_online' => $row['guru_status_online'],
                'user_id' => $row['guru_user_id'],
                'terakhir_aktif' => $row['guru_terakhir_aktif'],
            ]));
            $report->setRawAttributes(Arr::except($row, [
                'siswa_user_id', 'siswa_nama_siswa', 'siswa_rombel', 'siswa_riwayat_kasus',
                'guru_nama_guru', 'guru_status_online', 'guru_user_id', 'guru_terakhir_aktif',
            ]), true);
        })->load(['detail.kategori', 'tindakLanjut']); // relasi hasMany tetap dimuat terpisah agar laporan tidak tergandakan

        return Pdf::loadView('reports.pdf', [
            'reports' => $reports,
            'exportedAt' => now(),
        ])->download('laporan-bk.pdf');
    }
}
