<?php

namespace App\Services;

use App\Enums\StatusKonsultasi;
use App\Enums\StatusOnline;
use App\Models\GuruBk;
use App\Models\HasilKonsultasi;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun data ringkasan untuk beranda siswa dan dashboard Guru BK.
 */
class DashboardService
{
    /**
     * Data dashboard untuk siswa.
     *
     * @return array<string, mixed>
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
     * Jumlah laporan per bulan selama 6 bulan terakhir (termasuk bulan berjalan; bulan kosong bernilai 0).
     *
     * @return array{labels: list<string>, values: list<int>}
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
