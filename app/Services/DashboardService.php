<?php

namespace App\Services;

use App\Enums\StatusKonsultasi;
use App\Models\GuruBk;
use App\Models\HasilKonsultasi;
use App\Models\KategoriMasalah;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\TindakLanjut;
use App\Models\User;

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
            'teachers' => GuruBk::query()
                ->onlineDulu()
                ->orderBy('nama_guru')
                ->get(),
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
        $categories = KategoriMasalah::query()
            ->withCount(['detailLaporan as total' => fn ($query) => $query
                ->whereHas('laporan', fn ($laporan) => $laporan->untukGuru($teacherId))])
            ->orderByDesc('total')
            ->orderBy('nama_kategori')
            ->get()
            ->filter(fn (KategoriMasalah $category) => $category->total > 0)
            ->values();

        return [
            'labels' => $categories->pluck('nama_kategori')->all(),
            'values' => $categories->pluck('total')->map(fn ($total) => (int) $total)->all(),
        ];
    }
}
