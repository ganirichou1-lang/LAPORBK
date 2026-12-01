<?php

namespace App\Services;

use App\Enums\StatusKonsultasi;
use App\Models\JadwalBlokir;
use App\Models\Konsultasi;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Menghitung ketersediaan slot konsultasi Guru BK dan memvalidasi pemesanan jadwal.
 */
class ScheduleService
{
    /** Durasi satu sesi konsultasi (menit). */
    public function durationMinutes(): int
    {
        return (int) config('bk.slot_minutes', 30);
    }

    /** Tanggal termasuk hari sekolah. */
    public function isWorkingDay(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeekIso, (array) config('bk.working_days', [1, 2, 3, 4, 5]), true);
    }

    /**
     * Daftar slot pada satu hari beserta status ketersediaannya.
     *
     * @return Collection<int, array{time: string, label: string, available: bool}>
     */
    /**
     * Menjalankan proses slots for.
     */
    public function slotsFor(int $teacherId, CarbonInterface $date, ?int $ignoreConsultationId = null): Collection
    {
        $day = CarbonImmutable::parse($date->format('Y-m-d'))->startOfDay();
        $workingDay = $this->isWorkingDay($day);
        $bookings = $this->bookingsOn($teacherId, $day, $ignoreConsultationId);
        $blocks = $this->blocksOn($teacherId, $day);
        $duration = $this->durationMinutes();

        return collect((array) config('bk.slots', []))->map(function (string $time) use ($day, $workingDay, $bookings, $blocks, $duration): array {
            $start = CarbonImmutable::parse($day->format('Y-m-d').' '.$time);
            $taken = $bookings->contains(fn (CarbonInterface $b) => abs($b->diffInMinutes($start, false)) < $duration);
            $blocked = $blocks->contains(fn (JadwalBlokir $block) => $block->overlaps($start, $duration));

            return [
                'time' => $time,
                'label' => $start->format('H.i').'–'.$start->addMinutes($duration)->format('H.i'),
                'available' => $workingDay && ! $taken && ! $blocked && $start->isFuture(),
            ];
        });
    }

    /** Slot yang masih kosong (sudah disaring). */
    public function freeSlots(int $teacherId, CarbonInterface $date, ?int $ignoreConsultationId = null): Collection
    {
        return $this->slotsFor($teacherId, $date, $ignoreConsultationId)->where('available', true)->values();
    }

    /**
     * Aturan untuk siswa: harus tepat pada slot resmi, hari kerja, dalam rentang pemesanan, dan kosong.
     */
    public function assertBookable(int $teacherId, CarbonInterface $at, ?int $ignoreConsultationId = null): void
    {
        $day = CarbonImmutable::parse($at->format('Y-m-d'))->startOfDay();
        $window = (int) config('bk.booking_window_days', 45);

        if ($day->lt(now()->startOfDay()) || $day->gt(now()->startOfDay()->addDays($window))) {
            $this->fail('tanggal', "Pilih tanggal dalam {$window} hari ke depan.");
        }

        if (! $this->isWorkingDay($day)) {
            $this->fail('tanggal', 'Konsultasi hanya tersedia pada hari sekolah.');
        }

        if (! in_array($at->format('H:i'), (array) config('bk.slots', []), true)) {
            $this->fail('jam', 'Pilih salah satu jam yang tersedia.');
        }

        if (! $at->isFuture()) {
            $this->fail('jam', 'Jam yang dipilih sudah lewat.');
        }

        $block = $this->blockingFor($teacherId, $at);

        if ($block) {
            $this->fail('jam', 'Guru BK tidak menerima konsultasi pada waktu tersebut ('.$block->alasan.'). Pilih jam atau tanggal lain.');
        }

        $this->assertNoConflict($teacherId, $at, $ignoreConsultationId);
    }

    /**
     * Aturan untuk Guru BK: boleh memilih jam bebas, tetapi tidak boleh bentrok dengan sesi lain.
     */
    public function assertNoConflict(int $teacherId, CarbonInterface $at, ?int $ignoreConsultationId = null): void
    {
        $duration = $this->durationMinutes();
        $at = CarbonImmutable::parse($at->format('Y-m-d H:i:s'));

        $conflict = Konsultasi::query()
            ->where('id_guru_bk', $teacherId)
            ->whereIn('status_konsultasi', StatusKonsultasi::aktifValues())
            ->when($ignoreConsultationId, fn ($q) => $q->where('id_konsultasi', '!=', $ignoreConsultationId))
            ->where('jadwal_konsultasi', '>', $at->subMinutes($duration))
            ->where('jadwal_konsultasi', '<', $at->addMinutes($duration))
            ->exists();

        if ($conflict) {
            $this->fail('jam', 'Jam tersebut sudah terisi. Pilih jam lain yang masih kosong.');
        }
    }

    /**
     * Jumlah sesi aktif per tanggal dalam satu bulan — untuk penanda pada kalender.
     *
     * @return array<string, int>
     */
    /**
     * Menjalankan proses marks for month.
     */
    public function marksForMonth(int $teacherId, CarbonInterface $month): array
    {
        $start = CarbonImmutable::parse($month->format('Y-m-01'))->startOfDay();

        return Konsultasi::query()
            ->where('id_guru_bk', $teacherId)
            ->whereIn('status_konsultasi', StatusKonsultasi::aktifValues())
            ->whereBetween('jadwal_konsultasi', [$start, $start->endOfMonth()])
            ->get(['jadwal_konsultasi'])
            ->groupBy(fn (Konsultasi $c) => $c->jadwal_konsultasi->format('Y-m-d'))
            ->map->count()
            ->all();
    }

    /**
     * Blokir jadwal Guru BK pada satu tanggal.
     *
     * @return Collection<int, JadwalBlokir>
     */
    /**
     * Menjalankan proses blocks on.
     */
    public function blocksOn(int $teacherId, CarbonInterface $day): Collection
    {
        return JadwalBlokir::query()->untukGuru($teacherId)->pada($day)->orderBy('jam_mulai')->get();
    }

    /** Blokir yang bertabrakan dengan sesi yang mulai pada $at, bila ada. */
    public function blockingFor(int $teacherId, CarbonInterface $at): ?JadwalBlokir
    {
        return $this->blocksOn($teacherId, $at)
            ->first(fn (JadwalBlokir $block) => $block->overlaps($at, $this->durationMinutes()));
    }

    /**
     * Jam-jam konsultasi aktif milik Guru BK pada hari tertentu.
     *
     * @return Collection<int, CarbonImmutable>
     */
    /**
     * Menjalankan proses bookings on.
     */
    private function bookingsOn(int $teacherId, CarbonImmutable $day, ?int $ignoreConsultationId): Collection
    {
        return Konsultasi::query()
            ->where('id_guru_bk', $teacherId)
            ->whereIn('status_konsultasi', StatusKonsultasi::aktifValues())
            ->when($ignoreConsultationId, fn ($q) => $q->where('id_konsultasi', '!=', $ignoreConsultationId))
            ->whereBetween('jadwal_konsultasi', [$day, $day->endOfDay()])
            ->pluck('jadwal_konsultasi')
            ->map(fn ($value) => CarbonImmutable::parse($value));
    }

    /** Melempar galat validasi untuk kolom tertentu. */
    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
