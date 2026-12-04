<?php

namespace App\Services;

use App\Enums\StatusKasus;
use App\Enums\StatusKonsultasi;
use App\Enums\SumberLaporan;
use App\Models\HasilKonsultasi;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\Pesan;
use App\Models\Siswa;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika konsultasi, chat, dan pembuatan laporan.
 */
class CounselingService
{
    /** Dependensi: jadwal, notifikasi, dan lampiran. */
    public function __construct(
        private readonly ScheduleService $schedule,
        private readonly NotifikasiService $notifier,
        private readonly LampiranService $attachments,
    ) {}

    /* ------------------------------ Konsultasi ------------------------------ */

    /**
     * Siswa mengajukan konsultasi baru (jadwal dicek dulu agar tidak bentrok).
     *
     * @param  array{id_guru_bk: int, topik_konsultasi: string, metode: string, jadwal_konsultasi?: ?string}  $data
     */
    /**
     * Menjalankan proses create consultation.
     */
    public function createConsultation(User $user, array $data): Konsultasi
    {
        $student = $user->siswa;
        abort_unless($student, 403, 'Profil siswa belum terhubung dengan akun ini.');

        $schedule = isset($data['jadwal_konsultasi']) && $data['jadwal_konsultasi']
            ? CarbonImmutable::parse($data['jadwal_konsultasi'])
            : null;

        if ($schedule) {
            $this->schedule->assertBookable((int) $data['id_guru_bk'], $schedule);
        }

        $consultation = Konsultasi::create([
            'nis' => $student->nis,
            'id_guru_bk' => $data['id_guru_bk'],
            'topik_konsultasi' => $data['topik_konsultasi'],
            'tanggal_pengajuan' => now(),
            'jadwal_konsultasi' => $schedule,
            'status_konsultasi' => StatusKonsultasi::Menunggu,
            'metode' => $data['metode'],
        ]);

        $this->notifier->consultationRequested($consultation);

        return $consultation;
    }

    /**
     * Guru BK mengubah status/jadwal konsultasi (konsultasi yang sudah ditutup tidak bisa dibuka lagi).
     *
     * Jadwal sesi yang sudah diterima pun boleh diubah (mis. ada acara dadakan); siswa diberi tahu beserta alasannya.
     *
     * @param  array{status_konsultasi: string, jadwal_konsultasi?: ?string, alasan_perubahan?: ?string}  $data
     */
    public function updateConsultation(Konsultasi $consultation, array $data): void
    {
        $newStatus = StatusKonsultasi::from($data['status_konsultasi']);

        if ($consultation->status_konsultasi === StatusKonsultasi::Selesai && $newStatus !== StatusKonsultasi::Selesai) {
            throw ValidationException::withMessages(['status_konsultasi' => 'Konsultasi yang sudah selesai tidak dapat dibuka kembali.']);
        }

        if ($consultation->status_konsultasi === StatusKonsultasi::Dibatalkan && $newStatus !== StatusKonsultasi::Dibatalkan) {
            throw ValidationException::withMessages(['status_konsultasi' => 'Konsultasi yang dibatalkan tidak dapat dibuka kembali.']);
        }

        $schedule = ! empty($data['jadwal_konsultasi'])
            ? CarbonImmutable::parse($data['jadwal_konsultasi'])
            : $consultation->jadwal_konsultasi;

        if ($newStatus === StatusKonsultasi::Berlangsung && ! $schedule) {
            throw ValidationException::withMessages(['jadwal_konsultasi' => 'Tentukan jadwal terlebih dahulu sebelum menerima pengajuan.']);
        }

        $scheduleChanged = ! empty($data['jadwal_konsultasi'])
            && ($consultation->jadwal_konsultasi === null
                || ! $schedule->equalTo($consultation->jadwal_konsultasi));

        if (in_array($newStatus, StatusKonsultasi::aktif(), true) && $schedule && ($scheduleChanged || $consultation->status_konsultasi !== $newStatus)) {
            $this->schedule->assertNoConflict((int) $consultation->id_guru_bk, $schedule, $consultation->id_konsultasi);
        }

        $statusChanged = $consultation->status_konsultasi !== $newStatus;

        $consultation->update([
            'status_konsultasi' => $newStatus,
            'jadwal_konsultasi' => $schedule,
        ]);

        if ($statusChanged || $scheduleChanged) {
            $reason = $scheduleChanged && filled($data['alasan_perubahan'] ?? null)
                ? trim((string) $data['alasan_perubahan'])
                : null;

            $this->notifier->consultationUpdated(
                $consultation,
                rescheduled: ! $statusChanged && $scheduleChanged,
                reason: $reason,
            );
        }
    }

    /** Siswa membatalkan pengajuan; Guru BK diberi tahu. */
    public function cancelByStudent(Konsultasi $consultation): void
    {
        $consultation->update(['status_konsultasi' => StatusKonsultasi::Dibatalkan]);
        $this->notifier->consultationRequested($consultation, cancelled: true);
    }

    /**
     * Mengakhiri sesi: menyimpan hasil konsultasi dan menandai konsultasi selesai.
     *
     * @param  array{rangkuman_masalah: string, saran_solusi: string, tanggal_evaluasi?: ?string}  $data
     */
    /**
     * Menjalankan proses complete consultation.
     */
    public function completeConsultation(Konsultasi $consultation, array $data): HasilKonsultasi
    {
        $result = DB::transaction(function () use ($consultation, $data): HasilKonsultasi {
            $evaluation = ! empty($data['tanggal_evaluasi'])
                ? CarbonImmutable::parse($data['tanggal_evaluasi'])
                : now()->addDays((int) config('bk.default_evaluation_days', 7))->toImmutable();

            $result = HasilKonsultasi::updateOrCreate(
                ['id_konsultasi' => $consultation->id_konsultasi],
                [
                    'rangkuman_masalah' => $data['rangkuman_masalah'],
                    'saran_solusi' => $data['saran_solusi'],
                    'tanggal_selesai' => now(),
                    'tanggal_evaluasi' => $evaluation->toDateString(),
                ],
            );

            $consultation->update(['status_konsultasi' => StatusKonsultasi::Selesai]);

            return $result;
        });

        $this->notifier->consultationUpdated($consultation);

        return $result;
    }

    /* --------------------------------- Pesan --------------------------------- */

    /** Menyimpan pesan chat (ditolak bila percakapan sudah ditutup). */
    public function sendMessage(User $user, Konsultasi $consultation, string $message): Pesan
    {
        if ($consultation->isClosed()) {
            throw ValidationException::withMessages(['isi_pesan' => 'Percakapan sudah ditutup.']);
        }

        return $consultation->pesan()->create([
            'pengirim' => $this->senderOf($user),
            'isi_pesan' => trim($message),
            'waktu_kirim' => now(),
            'is_read' => false,
        ]);
    }

    /** Menandai pesan lawan bicara sebagai sudah dibaca. */
    public function markAsRead(User $user, Konsultasi $consultation): void
    {
        $consultation->pesan()
            ->where('pengirim', $this->senderOf($user) === 'siswa' ? 'guru_bk' : 'siswa')
            ->where(fn ($q) => $q->where('is_read', false)->orWhereNull('is_read'))
            ->update(['is_read' => true]);
    }

    /**
     * Pesan baru setelah id tertentu (untuk pembaruan percakapan tanpa muat ulang halaman).
     *
     * @return Collection<int, Pesan>
     */
    /**
     * Menjalankan proses messages after.
     */
    public function messagesAfter(Konsultasi $consultation, int $afterId): Collection
    {
        return $consultation->pesan()->where('id_pesan', '>', $afterId)->orderBy('id_pesan')->get();
    }

    /** Nilai kolom pengirim: "siswa" atau "guru_bk". */
    public function senderOf(User $user): string
    {
        return $user->isGuruBk() ? 'guru_bk' : 'siswa';
    }

    /* -------------------------------- Laporan -------------------------------- */

    /**
     * Laporan, kategori, dan lampiran bukti disimpan dalam satu transaksi.
     *
     * @param  array{id_guru_bk?: int, nis?: int, nis_terlapor?: ?int, isi_laporan: string, category_ids: list<int>, catatan_spesifik?: ?string, lampiran?: array<int, UploadedFile>}  $data
     */
    /**
     * Menjalankan proses create report.
     */
    public function createReport(User $user, array $data): LaporanBk
    {
        if ($user->isSiswa()) {
            $student = $user->siswa;
            abort_unless($student, 403, 'Profil siswa belum terhubung dengan akun ini.');

            $teacherId = (int) $data['id_guru_bk'];
            $source = SumberLaporan::Siswa;
            // Siswa lain yang dilaporkan (opsional): orang tua siswa inilah yang nanti dapat dipanggil Guru BK.
            $reportedNis = filled($data['nis_terlapor'] ?? null) ? (int) $data['nis_terlapor'] : null;
        } else {
            $teacher = $user->guruBk;
            abort_unless($user->isGuruBk() && $teacher, 403, 'Profil Guru BK belum terhubung dengan akun ini.');

            $student = Siswa::query()->findOrFail((int) $data['nis']);
            $teacherId = (int) $teacher->id_guru_bk;
            $source = SumberLaporan::GuruBk;
            $reportedNis = null;
        }

        $report = DB::transaction(function () use ($user, $student, $teacherId, $source, $reportedNis, $data): LaporanBk {
            $report = LaporanBk::create([
                'nis' => $student->nis,
                'nis_terlapor' => $reportedNis,
                'id_guru_bk' => $teacherId,
                'tanggal_laporan' => now(),
                'isi_laporan' => $data['isi_laporan'],
                'status_kasus' => StatusKasus::Baru,
                'sumber_laporan' => $source,
            ]);

            foreach ($data['category_ids'] as $categoryId) {
                $report->detail()->create([
                    'id_kategori' => $categoryId,
                    'catatan_spesifik' => $data['catatan_spesifik'] ?? null,
                ]);
            }

            $this->attachments->store($report, $data['lampiran'] ?? [], $user);

            return $report;
        });

        $this->notifier->reportCreated($report);

        return $report;
    }
}
