<?php

namespace App\Services;

use App\Enums\StatusKonsultasi;
use App\Models\GuruBk;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\User;

/**
 * Menyusun data ringkasan untuk beranda siswa dan dashboard Guru BK.
 */
class DashboardService
{
    /** @return array<string, mixed> */
    public function forStudent(User $user): array
    {
        $nis = $user->siswa?->nis;

        return [
            'siswa' => $user->siswa,
            'teachers' => GuruBk::query()
                ->orderByRaw("CASE WHEN status_online = 'online' THEN 0 ELSE 1 END")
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

    /** @return array<string, mixed> */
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
            'queue' => (clone $queue)->limit(3)->get(),
            'reports' => LaporanBk::query()->untukGuru($teacherId)
                ->with(['siswa', 'detail.kategori'])->latest('tanggal_laporan')->limit(4)->get(),
        ];
    }
}
