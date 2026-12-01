<?php

namespace App\Http\Controllers;

use App\Http\Requests\HasilKonsultasi\StoreHasilKonsultasiRequest;
use App\Models\HasilKonsultasi;
use App\Models\Konsultasi;
use App\Models\User;
use App\Services\CounselingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Rekap seluruh hasil konsultasi (lintas sesi), lengkap dengan pencarian, filter evaluasi, dan ekspor PDF.
 * Detail per sesi tetap ditangani ConsultationResultController.
 */
/**
 * Mendefinisikan HasilKonsultasiController beserta aturan dan perilakunya.
 */
class HasilKonsultasiController extends Controller
{
    /** @var array<string, string> */
    public const SORTS = [
        'selesai_terbaru' => 'Selesai terbaru',
        'selesai_terlama' => 'Selesai terlama',
        'evaluasi_terdekat' => 'Evaluasi terdekat',
    ];

    /** @var array<string, string> */
    public const EVALUATION_FILTERS = [
        '' => 'Semua',
        'terlewat' => 'Evaluasi terlewat',
        'minggu_ini' => '7 hari ke depan',
        'akan_datang' => 'Akan datang',
    ];

    /** Siswa: hasil konsultasinya sendiri. Guru BK: hasil semua sesi yang ia tangani. */
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('results.index', [
            'results' => $this->query($request->user(), $filters)->paginate(10)->withQueryString(),
            'overdueCount' => $this->scoped($request->user())->evaluasi('terlewat')->count(),
            'sorts' => self::SORTS,
            'evaluationFilters' => self::EVALUATION_FILTERS,
            ...$filters,
        ]);
    }

    /** Guru BK: unduh rekap hasil konsultasi (mengikuti pencarian & filter yang sedang aktif) sebagai PDF. */
    public function exportPdf(Request $request): Response
    {
        abort_unless($request->user()->isGuruBk() && $request->user()->guruBk !== null, 403);

        $filters = $this->filters($request);

        return Pdf::loadView('results.pdf', [
            'results' => $this->query($request->user(), $filters)->get(),
            'teacher' => $request->user()->guruBk,
            'evaluationLabel' => self::EVALUATION_FILTERS[$filters['evaluasi']] ?? 'Semua',
            'search' => $filters['search'],
            'exportedAt' => now(),
        ])->setPaper('a4', 'landscape')->download('rekap-hasil-konsultasi.pdf');
    }

    /** Versi lama: menampilkan hasil konsultasi (tidak didaftarkan di route). */
    public function show(Konsultasi $consultation): View
    {
        Gate::authorize('view', $consultation);
        $consultation->load(['siswa', 'guruBk', 'hasil']);

        return view('consultations.result', compact('consultation'));
    }

    /** Versi lama: menyimpan hasil konsultasi (tidak didaftarkan di route). */
    public function store(StoreHasilKonsultasiRequest $request, Konsultasi $consultation, CounselingService $service): RedirectResponse
    {
        Gate::authorize('writeResult', $consultation);

        $service->completeConsultation($consultation, $request->validated());

        return redirect()->route('consultations.result', $consultation)
            ->with('status', 'Hasil konsultasi berhasil disimpan.');
    }

    /**
     * Membaca & menormalkan filter dari query string (pencarian, evaluasi, urutan).
     *
     * @return array{search: string, evaluasi: string, sort: string}
     */
    /**
     * Menjalankan proses filters.
     */
    private function filters(Request $request): array
    {
        $evaluation = (string) $request->query('evaluasi');
        $sort = (string) $request->query('sort');

        return [
            'search' => trim((string) $request->query('q')),
            'evaluasi' => array_key_exists($evaluation, self::EVALUATION_FILTERS) ? $evaluation : '',
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'selesai_terbaru',
        ];
    }

    /**
     * Query hasil konsultasi yang sudah dibatasi sesuai pengguna dan diberi filter.
     *
     * @param  array{search: string, evaluasi: string, sort: string}  $filters
     * @return Builder<HasilKonsultasi>
     */
    /**
     * Menjalankan proses query.
     */
    private function query(User $user, array $filters): Builder
    {
        return $this->scoped($user)
            ->with(['konsultasi.siswa', 'konsultasi.guruBk'])
            ->when($filters['search'] !== '', fn (Builder $query) => $query->cari($filters['search']))
            ->evaluasi($filters['evaluasi'])
            ->urutkan($filters['sort']);
    }

    /**
     * Membatasi data: Guru BK melihat miliknya, siswa melihat miliknya sendiri.
     *
     * @return Builder<HasilKonsultasi>
     */
    /**
     * Menjalankan proses scoped.
     */
    private function scoped(User $user): Builder
    {
        return $user->isGuruBk()
            ? HasilKonsultasi::query()->untukGuru($user->guruBk?->id_guru_bk)
            : HasilKonsultasi::query()->milikSiswa($user->siswa?->nis);
    }
}
