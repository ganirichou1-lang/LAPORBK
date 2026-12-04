<?php

namespace App\Services;

use App\Enums\StatusKasus;
use App\Enums\StatusKonsultasi;
use App\Models\GuruBk;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\Siswa;
use App\Models\TindakLanjut;

/**
 * Menyusun "Buku Kasus" seorang siswa: seluruh laporan, konsultasi, hasil, dan tindak lanjut
 * yang ditangani Guru BK tertentu, beserta ringkasan angkanya.
 * Data milik Guru BK lain hanya ditampilkan sebagai jumlah agar kerahasiaan tetap terjaga.
 */
/**
 * Mendefinisikan CaseBookService beserta aturan dan perilakunya.
 */
class CaseBookService
{
    /**
     * Menyusun data buku kasus siswa (laporan, tindak lanjut, ringkasan) untuk Guru BK tertentu.
     *
     * @return array<string, mixed>
     */
    /**
     * Menjalankan proses build.
     */
    public function build(Siswa $student, GuruBk $teacher): array
    {
        $teacherId = (int) $teacher->id_guru_bk;
        $nis = (int) $student->nis;

        // Termasuk laporan saat siswa ini dilaporkan siswa lain (nama pelapor tidak ditampilkan di buku kasus).
        $reports = LaporanBk::query()
            ->terkaitSiswa($nis)
            ->untukGuru($teacherId)
            ->with(['siswa', 'terlapor', 'detail.kategori', 'tindakLanjut.suratPanggilan'])
            ->orderByDesc('tanggal_laporan')
            ->orderByDesc('id_laporan')
            ->get();

        $consultations = Konsultasi::query()
            ->milikSiswa($nis)
            ->untukGuru($teacherId)
            ->with('hasil')
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_konsultasi')
            ->get();

        $followUps = $reports->flatMap->tindakLanjut;
        $today = now()->startOfDay();

        return [
            'student' => $student->loadMissing(['user', 'pembimbing']),
            'teacher' => $teacher,
            // Catatan pendampingan dari Pembimbing Siswa (rayon), terbaru dulu.
            'mentorNotes' => $student->catatanPembimbing()->with('pembimbing')->limit(10)->get(),
            'reports' => $reports,
            'consultations' => $consultations,
            'stats' => [
                'laporan' => $reports->count(),
                'laporan_aktif' => $reports->filter(fn (LaporanBk $r) => in_array($r->status_kasus?->value, StatusKasus::aktifValues(), true))->count(),
                'laporan_selesai' => $reports->where('status_kasus', StatusKasus::Selesai)->count(),
                'konsultasi' => $consultations->count(),
                'konsultasi_selesai' => $consultations->where('status_konsultasi', StatusKonsultasi::Selesai)->count(),
                'tindak_lanjut' => $followUps->count(),
                'tindak_lanjut_terlaksana' => $followUps->filter(fn (TindakLanjut $t) => $t->hasil_tindak_lanjut !== null)->count(),
                'tindak_lanjut_terlambat' => $followUps->filter(fn (TindakLanjut $t) => $t->hasil_tindak_lanjut === null
                    && $t->tanggal_tindak_lanjut?->lt($today))->count(),
            ],
            'topCategories' => $reports->flatMap->detail
                ->pluck('kategori.nama_kategori')
                ->filter()
                ->countBy()
                ->sortDesc()
                ->take(5),
            'otherTeachers' => [
                'laporan' => LaporanBk::query()->terkaitSiswa($nis)->where('id_guru_bk', '!=', $teacherId)->count(),
                'konsultasi' => Konsultasi::query()->milikSiswa($nis)->where('id_guru_bk', '!=', $teacherId)->count(),
            ],
        ];
    }
}
