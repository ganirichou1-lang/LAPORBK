<?php

namespace App\Http\Controllers;

use App\Enums\StatusTindakLanjut;
use App\Exports\FollowUpAgendaExport;
use App\Http\Requests\FollowUp\UpdateFollowUpRequest;
use App\Http\Requests\TindakLanjut\StoreTindakLanjutRequest;
use App\Models\LaporanBk;
use App\Models\TindakLanjut;
use App\Services\CaseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Agenda tindak lanjut Guru BK: semua tindak lanjut dari seluruh kasus yang ditangani,
 * dikelompokkan menjadi terlambat, terjadwal, dan terlaksana.
 * Linimasa per kasus tetap ditangani FollowUpController.
 */
/**
 * Mendefinisikan TindakLanjutController beserta aturan dan perilakunya.
 */
class TindakLanjutController extends Controller
{
    /** @var array<string, string> */
    public const TABS = [
        'terlambat' => 'Terlambat',
        'terjadwal' => 'Terjadwal',
        'terlaksana' => 'Terlaksana',
        'semua' => 'Semua',
    ];

    /** @var array<string, string> */
    public const SORTS = [
        'tanggal_terdekat' => 'Tanggal terdekat',
        'tanggal_terbaru' => 'Tanggal terbaru',
    ];

    /** Agenda tindak lanjut (tab terlambat/terjadwal/terlaksana). */
    public function index(Request $request): View
    {
        $teacherId = $this->teacherId($request);
        $filters = $this->filters($request);

        $base = fn () => TindakLanjut::query()->untukGuru($teacherId);

        return view('followups.agenda', [
            'followUps' => $this->query($teacherId, $filters)->paginate(12)->withQueryString(),
            'counts' => [
                'terlambat' => $base()->terlambat()->count(),
                'terjadwal' => $base()->terjadwal()->count(),
                'terlaksana' => $base()->terlaksana()->count(),
                'semua' => $base()->count(),
            ],
            'tabs' => self::TABS,
            'sorts' => self::SORTS,
            ...$filters,
        ]);
    }

    /** Mencatat hasil tindak lanjut langsung dari agenda. */
    public function recordResult(UpdateFollowUpRequest $request, TindakLanjut $followUp, CaseService $cases): RedirectResponse
    {
        Gate::authorize('manage', $followUp->laporan);

        $cases->recordFollowUpResult($followUp, $request->validated('hasil_tindak_lanjut'));

        return back()->with('status', 'Hasil tindak lanjut untuk '.$followUp->laporan->kode().' berhasil dicatat.');
    }

    /** Unduh agenda (mengikuti tab, pencarian, dan urutan yang sedang aktif) sebagai Excel. */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $this->filters($request);

        return Excel::download(
            new FollowUpAgendaExport($this->query($this->teacherId($request), $filters)->get()),
            'agenda-tindak-lanjut-'.$filters['tab'].'.xlsx',
        );
    }

    /** Versi lama: linimasa tindak lanjut (tidak didaftarkan di route). */
    public function show(LaporanBk $report): View
    {
        Gate::authorize('view', $report);
        $report->load(['siswa', 'guruBk', 'tindakLanjut']);

        return view('reports.followups', [
            'report' => $report,
            'doneCount' => $report->tindakLanjut->filter(fn (TindakLanjut $t) => $t->status() === StatusTindakLanjut::Terlaksana)->count(),
            'totalCount' => $report->tindakLanjut->count(),
        ]);
    }

    /** Versi lama: menambah tindak lanjut (tidak didaftarkan di route). */
    public function store(StoreTindakLanjutRequest $request, LaporanBk $report, CaseService $cases): RedirectResponse
    {
        Gate::authorize('manage', $report);

        $cases->addFollowUp($report, $request->validated() + ['tanggal_tindak_lanjut' => now()->toDateTimeString()]);

        return redirect()->route('reports.followups.index', $report)
            ->with('status', 'Tindak lanjut berhasil ditambahkan.');
    }

    /** ID Guru BK yang sedang masuk (403 bila akun belum tertaut). */
    private function teacherId(Request $request): int
    {
        $teacherId = $request->user()->guruBk?->id_guru_bk;
        abort_if($teacherId === null, 403);

        return (int) $teacherId;
    }

    /**
     * Membaca & menormalkan filter dari query string (pencarian, tab, urutan).
     *
     * @return array{search: string, tab: string, sort: string}
     */
    /**
     * Menjalankan proses filters.
     */
    private function filters(Request $request): array
    {
        $tab = (string) $request->query('tab');
        $sort = (string) $request->query('sort');

        return [
            'search' => trim((string) $request->query('q')),
            'tab' => array_key_exists($tab, self::TABS) ? $tab : 'terlambat',
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'tanggal_terdekat',
        ];
    }

    /**
     * Query agenda tindak lanjut milik Guru BK sesuai tab, pencarian, dan urutan.
     *
     * @param  array{search: string, tab: string, sort: string}  $filters
     * @return Builder<TindakLanjut>
     */
    /**
     * Menjalankan proses query.
     */
    private function query(int $teacherId, array $filters): Builder
    {
        return TindakLanjut::query()
            ->untukGuru($teacherId)
            ->with(['laporan.siswa'])
            ->when($filters['tab'] === 'terlambat', fn (Builder $query) => $query->terlambat())
            ->when($filters['tab'] === 'terjadwal', fn (Builder $query) => $query->terjadwal())
            ->when($filters['tab'] === 'terlaksana', fn (Builder $query) => $query->terlaksana())
            ->when($filters['search'] !== '', fn (Builder $query) => $query->cari($filters['search']))
            ->when(
                $filters['sort'] === 'tanggal_terbaru',
                fn (Builder $query) => $query->orderByDesc('tanggal_tindak_lanjut')->orderByDesc('id_tindak_lanjut'),
                fn (Builder $query) => $query->orderBy('tanggal_tindak_lanjut')->orderBy('id_tindak_lanjut'),
            );
    }
}
