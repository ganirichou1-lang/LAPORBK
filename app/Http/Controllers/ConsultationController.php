<?php

namespace App\Http\Controllers;

use App\Enums\StatusKonsultasi;
use App\Http\Requests\Consultation\SlotsRequest;
use App\Http\Requests\Consultation\StoreConsultationRequest;
use App\Http\Requests\Consultation\UpdateConsultationRequest;
use App\Models\GuruBk;
use App\Models\Konsultasi;
use App\Services\CounselingService;
use App\Services\ScheduleService;
use App\Support\MonthCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ConsultationController extends Controller
{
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

    public function create(): View
    {
        Gate::authorize('create', Konsultasi::class);

        return view('consultations.create', [
            'teachers' => GuruBk::query()
                ->orderByRaw("CASE WHEN status_online = 'online' THEN 0 ELSE 1 END")
                ->orderBy('nama_guru')->get(),
            'minDate' => now()->toDateString(),
            'maxDate' => now()->addDays((int) config('bk.booking_window_days', 45))->toDateString(),
            'workingDays' => array_values((array) config('bk.working_days', [1, 2, 3, 4, 5])),
        ]);
    }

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

        return response()->json([
            'tanggal' => $date->toDateString(),
            'working_day' => $this->schedule->isWorkingDay($date),
            'slots' => $this->schedule->slotsFor((int) $request->validated('id_guru_bk'), $date)->all(),
        ]);
    }

    private function studentList(Request $request): View
    {
        $filter = StatusKonsultasi::tryFrom((string) $request->query('status'));

        $consultations = Konsultasi::query()
            ->milikSiswa($request->user()->siswa?->nis)
            ->with('guruBk')
            ->when($filter, fn ($q) => $q->where('status_konsultasi', $filter->value))
            ->orderByRaw("CASE status_konsultasi WHEN 'berlangsung' THEN 0 WHEN 'menunggu' THEN 1 WHEN 'selesai' THEN 2 ELSE 3 END")
            ->orderByDesc('jadwal_konsultasi')
            ->orderByDesc('id_konsultasi')
            ->paginate(10)
            ->withQueryString();

        return view('consultations.index', ['consultations' => $consultations, 'filter' => $filter]);
    }

    private function teacherSchedule(Request $request): View
    {
        $teacherId = (int) $request->user()->guruBk->id_guru_bk;

        $date = CarbonImmutable::createFromFormat('Y-m-d', $this->validDate($request->query('tanggal')))->startOfDay();

        $sessions = Konsultasi::query()
            ->untukGuru($teacherId)->berstatus(StatusKonsultasi::Berlangsung)->jadwalPada($date)
            ->with('siswa')->orderBy('jadwal_konsultasi')->get();

        $pending = Konsultasi::query()
            ->untukGuru($teacherId)->berstatus(StatusKonsultasi::Menunggu)
            ->with('siswa')->orderBy('jadwal_konsultasi')->orderBy('tanggal_pengajuan')->get();

        return view('consultations.schedule', [
            'date' => $date,
            'calendar' => MonthCalendar::make($date, $date, $this->schedule->marksForMonth($teacherId, $date)),
            'freeSlots' => $this->schedule->freeSlots($teacherId, $date),
            'sessions' => $sessions,
            'pending' => $pending,
            'duration' => $this->schedule->durationMinutes(),
        ]);
    }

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
