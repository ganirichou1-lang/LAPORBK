<?php

namespace App\Http\Controllers;

use App\Enums\StatusKasus;
use App\Enums\StatusKonsultasi;
use App\Models\GuruBk;
use App\Models\KategoriMasalah;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\Siswa;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Halaman muka (landing page). Angka statistik diambil langsung dari sistem (bukan angka karangan)
 * dan disimpan di cache selama 10 menit agar halaman publik tetap ringan.
 */
/**
 * Mendefinisikan WelcomeController beserta aturan dan perilakunya.
 */
class WelcomeController extends Controller
{
    /** Menampilkan halaman muka beserta statistik dari database. */
    public function __invoke(): View
    {
        $stats = Cache::remember('landing.stats', now()->addMinutes(10), fn (): array => [
            'guru' => GuruBk::query()->count(),
            'siswa' => Siswa::query()->count(),
            'laporan_selesai' => LaporanBk::query()->where('status_kasus', StatusKasus::Selesai->value)->count(),
            'konsultasi_selesai' => Konsultasi::query()->where('status_konsultasi', StatusKonsultasi::Selesai->value)->count(),
        ]);

        $categories = Cache::remember('landing.categories', now()->addMinutes(10), fn (): array => KategoriMasalah::query()
            ->orderBy('nama_kategori')
            ->limit(12)
            ->pluck('nama_kategori')
            ->all());

        // Jumlah Guru BK online tidak di-cache karena berubah setiap menit.
        $stats['guru_online'] = GuruBk::query()->online()->count();

        return view('welcome', [
            'stats' => $stats,
            'categories' => $categories !== [] ? $categories : ['Akademik', 'Karier', 'Keluarga', 'Kecemasan', 'Perundungan', 'Pribadi', 'Sosial'],
        ]);
    }
}
