<?php

namespace App\Http\Controllers;

use App\Enums\StatusKonsultasi;
use App\Http\Requests\Consultation\SlotsRequest;
use App\Http\Requests\Consultation\StoreConsultationRequest;
use App\Http\Requests\Consultation\UpdateConsultationRequest;
use App\Models\GuruBk;
use App\Models\JadwalBlokir;
use App\Models\Konsultasi;
use App\Models\Siswa;
use App\Services\CounselingService;
use App\Services\ScheduleService;
use App\Support\MonthCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Konsultasi: daftar/jadwal, pengajuan oleh siswa, penjadwalan oleh Guru BK, ruang chat, dan slot jam kosong.
 */
class ConsultationController extends Controller
{
    /** @var array<string, string> */
    public const SORTS = [
        'prioritas' => 'Prioritas status',
        'jadwal_terdekat' => 'Jadwal terdekat',
        'jadwal_terjauh' => 'Jadwal terjauh',
        'pengajuan_terbaru' => 'Pengajuan terbaru',
    ];

    /** Dependensi: layanan konsultasi & jadwal. */
    public function __construct(
        private readonly CounselingService $counseling,
        private readonly ScheduleService $schedule,
    ) {}

    /** Siswa: daftar jadwal & status. Guru BK: halaman "Atur jadwal". */
    public function index(Request $request): View
    {
        return $request->user()->isGuruBk()
            ? $this->teacherSchedule($request)
            : $this->studentList($request);
    }

    /** Guru BK: halaman "Pengajuan konsultasi" (antrean pengajuan siswa yang menunggu ditinjau). */
    public function requests(Request $request): View
    {
        $teacherId = (int) $request->user()->guruBk->id_guru_bk;

        return view('consultations.requests', [
            'pending' => $this->pendingFor($teacherId),
        ]);
    }

    /** Formulir pengajuan konsultasi (siswa). */
    public function create(): View
    {
        Gate::authorize('create', Konsultasi::class);

        return view('consultations.create', [
            'teachers' => GuruBk::query()
                ->onlineDulu()
                ->orderBy('nama_guru')->get(),
            'minDate' => now()->toDateString(),
            'maxDate' => now()->addDays((int) config('bk.booking_window_days', 45))->toDateString(),
            'workingDays' => array_values((array) config('bk.working_days', [1, 2, 3, 4, 5])),
        ]);
    }

    /** Menyimpan pengajuan konsultasi siswa. */
    public function store(StoreConsultationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Konsultasi::class);

        $consultation = $this->counseling->createConsultation($request->user(), $request->validated());

        return redirect()->route('consultations.index')
            ->with('status', 'Pengajuan konsultasi terkirim. Guru BK akan mengonfirmasi jadwalmu.')
            ->with('highlight', $consultation->id_konsultasi);
    }

    /** Ruang chat. */
    public function show(Request $request, Konsultasi $consultation): View
    {
        Gate::authorize('view', $consultation);

        $consultation->load([
            'siswa', 'guruBk', 'hasil',
            'pesan' => fn ($query) => $query->orderBy('id_pesan'),
        ]);

        $this->counseling->markAsRead($request->user(), $consultation);

        return view('consultations.show', ['consultation' => $consultation]);
    }

    /** Guru BK menerima, menjadwalkan ulang, atau membatalkan konsultasi. */
    public function update(UpdateConsultationRequest $request, Konsultasi $consultation): RedirectResponse
    {
        Gate::authorize('manage', $consultation);

        $before = $consultation->status_konsultasi;
        $this->counseling->updateConsultation($consultation, $request->validated());

        $message = match (true) {
            $consultation->status_konsultasi === StatusKonsultasi::Dibatalkan => 'Pengajuan konsultasi dibatalkan.',
            $before === StatusKonsultasi::Menunggu && $consultation->status_konsultasi === StatusKonsultasi::Berlangsung => 'Pengajuan diterima. Siswa akan melihat jadwalnya.',
            default => 'Jadwal konsultasi berhasil diperbarui.',
        };

        return back()->with('status', $message);
    }

    /** Siswa membatalkan pengajuannya. */
    public function cancel(Konsultasi $consultation): RedirectResponse
    {
        Gate::authorize('cancel', $consultation);

        $this->counseling->cancelByStudent($consultation);

        return redirect()->route('consultations.index')->with('status', 'Pengajuan konsultasi dibatalkan.');
    }

    /** JSON: slot kosong Guru BK pada tanggal tertentu (dipakai kalender di form pengajuan). */
    public function slots(SlotsRequest $request): JsonResponse
    {
        $date = CarbonImmutable::createFromFormat('Y-m-d', $request->validated('tanggal'))->startOfDay();

        $teacherId = (int) $request->validated('id_guru_bk');

        return response()->json([
            'tanggal' => $date->toDateString(),
            'working_day' => $this->schedule->isWorkingDay($date),
            'slots' => $this->schedule->slotsFor($teacherId, $date)->all(),
            'blocked' => $this->schedule->blocksOn($teacherId, $date)
                ->map(fn (JadwalBlokir $block) => $block->rentangLabel().' · '.$block->alasan)
                ->values()
                ->all(),
        ]);
    }

    /** Daftar jadwal milik siswa (dengan filter, cari, urutkan). */
    private function studentList(Request $request): View
    {
        $filter = StatusKonsultasi::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('q'));
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS) ? (string) $request->query('sort') : 'prioritas';

        $consultations = Konsultasi::query()
            ->milikSiswa($request->user()->siswa?->nis)
            ->with('guruBk')
            ->when($filter, fn ($q) => $q->where('status_konsultasi', $filter->value))
            ->when($search !== '', fn ($q) => $q->cari($search))
            ->urutkan($sort)
            ->paginate(10)
            ->withQueryString();

        return view('consultations.index', [
            'consultations' => $consultations,
            'filter' => $filter,
            'search' => $search,
            'sort' => $sort,
            'sorts' => self::SORTS,
        ]);
    }

    /**
     * Halaman "Atur jadwal" Guru BK: kalender, slot kosong, blokir jadwal, dan sesi.
     * Antrean pengajuan konsultasi ada di halaman tersendiri (consultations.requests).
     */
    private function teacherSchedule(Request $request): View
    {
        $teacherId = (int) $request->user()->guruBk->id_guru_bk;

        $date = CarbonImmutable::createFromFormat('Y-m-d', $this->validDate($request->query('tanggal')))->startOfDay();

        $sessions = Konsultasi::query()
            ->untukGuru($teacherId)->berstatus(StatusKonsultasi::Berlangsung)->jadwalPada($date)
            ->with('siswa')->orderBy('jadwal_konsultasi')->get();

        return view('consultations.schedule', [
            'date' => $date,
            'calendar' => MonthCalendar::make($date, $date, $this->schedule->marksForMonth($teacherId, $date)),
            'freeSlots' => $this->schedule->freeSlots($teacherId, $date),
            'sessions' => $sessions,
            'duration' => $this->schedule->durationMinutes(),
            'blocks' => JadwalBlokir::query()
                ->untukGuru($teacherId)
                ->whereDate('tanggal', '>=', now()->toDateString())
                ->orderBy('tanggal')
                ->orderBy('jam_mulai')
                ->limit(20)
                ->get(),
        ]);
    }

    /**
     * Pengajuan konsultasi yang menunggu ditinjau seorang Guru BK (jadwal terdekat dulu).
     *
     * @return Collection<int, Konsultasi>
     */
    private function pendingFor(int $teacherId): Collection
    {
        // SQL mentah (dulu ORM: Konsultasi::untukGuru()->berstatus(Menunggu)->with('siswa')->orderBy(...)->get()).
        // INNER JOIN tb_siswa lewat kolom nis menggantikan with('siswa').
        return Konsultasi::fromQuery(
            'SELECT tb_konsultasi.*,
                    tb_siswa.user_id       AS siswa_user_id,
                    tb_siswa.nama_siswa    AS siswa_nama_siswa,
                    tb_siswa.rombel        AS siswa_rombel,
                    tb_siswa.riwayat_kasus AS siswa_riwayat_kasus
             FROM tb_konsultasi
             INNER JOIN tb_siswa ON tb_siswa.nis = tb_konsultasi.nis
             WHERE tb_konsultasi.id_guru_bk = ?
               AND tb_konsultasi.status_konsultasi IN (?)
             ORDER BY tb_konsultasi.jadwal_konsultasi ASC, tb_konsultasi.tanggal_pengajuan ASC',
            [$teacherId, StatusKonsultasi::Menunggu->value]
        )->each(function (Konsultasi $item): void {
            // Kolom hasil JOIN dipindah menjadi relasi "siswa" agar view tetap bisa memakai $item->siswa->...
            $columns = ['siswa_user_id', 'siswa_nama_siswa', 'siswa_rombel', 'siswa_riwayat_kasus'];
            $row = $item->getAttributes();

            $item->setRelation('siswa', (new Siswa)->newFromBuilder([
                'nis' => $row['nis'],
                'user_id' => $row['siswa_user_id'],
                'nama_siswa' => $row['siswa_nama_siswa'],
                'rombel' => $row['siswa_rombel'],
                'riwayat_kasus' => $row['siswa_riwayat_kasus'],
            ]));
            $item->setRawAttributes(Arr::except($row, $columns), true);
        });
    }

    /** Memastikan parameter tanggal berformat Y-m-d; jika tidak, memakai hari ini. */
    private function validDate(mixed $value): string
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $value);

                if ($parsed->format('Y-m-d') === $value) {
                    return $value;
                }
            } catch (\Throwable) {
                // jatuh ke tanggal hari ini
            }
        }

        return now()->toDateString();
    }
}
