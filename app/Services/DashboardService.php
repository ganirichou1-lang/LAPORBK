<?php

namespace App\Services;

use App\Enums\StatusKonsultasi;
use App\Enums\StatusOnline;
use App\Enums\StatusRujukan;
use App\Models\CatatanPembimbing;
use App\Models\GuruBk;
use App\Models\HasilKonsultasi;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\Rujukan;
use App\Models\Siswa;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun data ringkasan untuk beranda siswa, dashboard Guru BK, dan dashboard Pembimbing Siswa.
 */
class DashboardService
{
    /**
     * Data dashboard untuk siswa.
     *
     * @return array<string, mixed>
     */
    /**
     * Menjalankan proses for student.
     */
    public function forStudent(User $user): array
    {
        $nis = $user->siswa?->nis;

        return [
            'siswa' => $user->siswa,
            // SQL mentah (dulu ORM: GuruBk::query()->onlineDulu()->orderBy('nama_guru')->get()).
            // fromQuery() menjalankan SQL apa adanya lalu membungkus hasilnya menjadi model GuruBk.
            'teachers' => GuruBk::fromQuery(
                'SELECT id_guru_bk, nama_guru, status_online, terakhir_aktif, user_id
                 FROM tb_guru_bk
                 ORDER BY CASE WHEN status_online = ? AND terakhir_aktif >= ? THEN 0 ELSE 1 END,
                          nama_guru ASC',
                [StatusOnline::Online->value, now()->subSeconds(PresenceService::WINDOW_SECONDS)->toDateTimeString()]
            ),
            'todaySessions' => Konsultasi::query()
                ->milikSiswa($nis)->aktif()->jadwalPada(now())
                ->with('guruBk')->orderBy('jadwal_konsultasi')->get(),
            'upcoming' => Konsultasi::query()
                ->milikSiswa($nis)->aktif()
                ->where('jadwal_konsultasi', '>', now()->endOfDay())
                ->with('guruBk')->orderBy('jadwal_konsultasi')->limit(3)->get(),
            'reports' => LaporanBk::query()
                ->milikSiswa($nis)->with(['guruBk', 'detail.kategori', 'tindakLanjut'])
                ->latest('tanggal_laporan')->limit(3)->get(),
        ];
    }

    /**
     * Data dashboard untuk Guru BK.
     *
     * @return array<string, mixed>
     */
    /**
     * Menjalankan proses for teacher.
     */
    public function forTeacher(User $user): array
    {
        $teacherId = $user->guruBk?->id_guru_bk;
        $consultations = fn () => Konsultasi::query()->untukGuru($teacherId);

        $queue = $consultations()->berstatus(StatusKonsultasi::Menunggu)
            ->with('siswa')->orderBy('tanggal_pengajuan');

        return [
            'teacher' => $user->guruBk,
            'activeCases' => LaporanBk::query()->untukGuru($teacherId)->aktif()->count(),
            'todaySessions' => $consultations()->aktif()->jadwalPada(now())->count(),
            'completedThisMonth' => $consultations()->berstatus(StatusKonsultasi::Selesai)
                ->whereHas('hasil', fn ($q) => $q->whereBetween('tanggal_selesai', [now()->startOfMonth(), now()->endOfMonth()]))
                ->count(),
            'queueCount' => (clone $queue)->count(),
            'overdueFollowUps' => TindakLanjut::query()->untukGuru($teacherId)->terlambat()->count(),
            'overdueEvaluations' => HasilKonsultasi::query()->untukGuru($teacherId)->evaluasi('terlewat')->count(),
            'queue' => (clone $queue)->limit(3)->get(),
            'reports' => LaporanBk::query()->untukGuru($teacherId)
                ->with(['siswa', 'detail.kategori'])->latest('tanggal_laporan')->limit(4)->get(),
            'charts' => [
                'monthly' => $this->monthlyReports($teacherId),
                'categories' => $this->reportsPerCategory($teacherId),
            ],
        ];
    }

    /**
     * Data dashboard untuk Pembimbing Siswa (pembimbing rayon).
     *
     * @return array<string, mixed>
     */
    /**
     * Menjalankan proses for mentor.
     */
    public function forMentor(User $user): array
    {
        $mentor = $user->pembimbing;
        $mentorId = $mentor?->id_pembimbing;
        $students = fn () => Siswa::query()->where('id_pembimbing', $mentorId ?? -1);
        $referrals = fn () => Rujukan::query()->untukPembimbing($mentorId);

        return [
            'mentor' => $mentor,
            'studentCount' => $students()->count(),
            'rombelCount' => $students()->distinct()->count('rombel'),
            'waitingCount' => $referrals()->berstatus(StatusRujukan::Menunggu)->count(),
            'undeliveredCount' => $referrals()->berstatus(StatusRujukan::Diterima)->count(),
            'overdueCount' => $referrals()->belumDiserahkan()->where('tanggal_panggilan', '<', now())->count(),
            'deliveredThisMonth' => $referrals()->berstatus(StatusRujukan::Diserahkan)
                ->whereBetween('tanggal_diserahkan', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
            'activeCaseStudents' => $students()->whereHas('laporan', fn ($q) => $q->aktif())->count(),
            // Surat yang belum sampai ke orang tua: yang baru masuk dulu, lalu tanggal panggilan terdekat.
            'referrals' => $referrals()->belumDiserahkan()
                ->with(['laporan.siswa', 'laporan.guruBk', 'surat'])
                ->orderByRaw("CASE status_rujukan WHEN 'menunggu' THEN 0 ELSE 1 END")
                ->orderBy('tanggal_panggilan')
                ->limit(5)
                ->get(),
            // Siswa bimbingan yang sedang ditangani Guru BK (laporan belum selesai).
            'attention' => $students()
                ->whereHas('laporan', fn ($q) => $q->aktif())
                ->withCount(['laporan as laporan_aktif_count' => fn ($q) => $q->aktif()])
                ->orderByDesc('laporan_aktif_count')
                ->orderBy('nama_siswa')
                ->limit(5)
                ->get(),
            'notes' => CatatanPembimbing::query()
                ->where('id_pembimbing', $mentorId ?? -1)
                ->with('siswa')
                ->orderByDesc('tanggal_catatan')
                ->orderByDesc('id_catatan')
                ->limit(4)
                ->get(),
        ];
    }

    /**
     * Jumlah laporan per bulan selama 6 bulan terakhir (termasuk bulan berjalan; bulan kosong bernilai 0).
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    /**
     * Menjalankan proses monthly reports.
     */
    private function monthlyReports(?int $teacherId): array
    {
        $start = now()->startOfMonth()->subMonths(5);

        $counts = LaporanBk::query()
            ->untukGuru($teacherId)
            ->where('tanggal_laporan', '>=', $start)
            ->pluck('tanggal_laporan')
            ->countBy(fn ($date) => $date->format('Y-m'));

        $months = collect(range(0, 5))->map(fn (int $offset) => $start->copy()->addMonths($offset));

        return [
            'labels' => $months->map(fn ($month) => $month->translatedFormat('M Y'))->all(),
            'values' => $months->map(fn ($month) => (int) $counts->get($month->format('Y-m'), 0))->all(),
        ];
    }

    /**
     * Jumlah laporan per kategori masalah milik Guru BK ini, dari yang terbanyak.
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    /**
     * Menjalankan proses reports per category.
     */
    private function reportsPerCategory(?int $teacherId): array
    {
        // SQL mentah (dulu ORM: withCount('detailLaporan') + whereHas('laporan') + filter total > 0).
        // COUNT + GROUP BY menghitung per kategori; HAVING membuang kategori yang tidak dipakai.
        $categories = collect(DB::select(
            'SELECT tb_kategori_masalah.id_kategori,
                    tb_kategori_masalah.nama_kategori,
                    COUNT(tb_detail_laporan.id_detail_laporan) AS total
             FROM tb_kategori_masalah
             INNER JOIN tb_detail_laporan ON tb_detail_laporan.id_kategori = tb_kategori_masalah.id_kategori
             INNER JOIN tb_laporan_bk     ON tb_laporan_bk.id_laporan     = tb_detail_laporan.id_laporan
             WHERE tb_laporan_bk.id_guru_bk = ?
             GROUP BY tb_kategori_masalah.id_kategori, tb_kategori_masalah.nama_kategori
             HAVING COUNT(tb_detail_laporan.id_detail_laporan) > ?
             ORDER BY total DESC, tb_kategori_masalah.nama_kategori ASC',
            [$teacherId ?? -1, 0]
        ));

        return [
            'labels' => $categories->pluck('nama_kategori')->all(),
            'values' => $categories->pluck('total')->map(fn ($total) => (int) $total)->all(),
        ];
    }
}
