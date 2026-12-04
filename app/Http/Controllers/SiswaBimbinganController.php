<?php

namespace App\Http\Controllers;

use App\Enums\StatusKasus;
use App\Enums\StatusKonsultasi;
use App\Http\Requests\Pembimbing\StoreCatatanPembimbingRequest;
use App\Models\CatatanPembimbing;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\Rujukan;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Siswa bimbingan Pembimbing Siswa: daftar per rombel, riwayat BK ringkas, dan catatan pendampingan.
 * Isi laporan, percakapan, dan hasil konseling tetap rahasia antara siswa & Guru BK;
 * Pembimbing Siswa hanya melihat kode, kategori, status, dan tanggalnya.
 */
/**
 * Mendefinisikan SiswaBimbinganController beserta aturan dan perilakunya.
 */
class SiswaBimbinganController extends Controller
{
    /** Daftar siswa bimbingan, dikelompokkan per rombel (cari & filter). */
    public function index(Request $request): View
    {
        $mentorId = $request->user()->pembimbing->id_pembimbing;
        $search = trim((string) $request->query('q'));
        $rombel = trim((string) $request->query('rombel'));
        $onlyActive = $request->query('kasus') === 'aktif';

        $students = Siswa::query()
            ->where('id_pembimbing', $mentorId)
            ->withCount([
                'laporan',
                'laporan as laporan_aktif_count' => fn (Builder $query) => $query->whereIn('status_kasus', StatusKasus::aktifValues()),
                'laporanTerlapor',
                'laporanTerlapor as laporan_terlapor_aktif_count' => fn (Builder $query) => $query->whereIn('status_kasus', StatusKasus::aktifValues()),
                'konsultasi',
            ])
            ->withMax('catatanPembimbing', 'tanggal_catatan')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('nama_siswa', 'like', "%{$search}%")
                ->orWhere('nis', 'like', "%{$search}%")))
            ->when($rombel !== '', fn (Builder $query) => $query->where('rombel', $rombel))
            ->when($onlyActive, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereHas('laporan', fn (Builder $laporan) => $laporan->aktif())
                ->orWhereHas('laporanTerlapor', fn (Builder $laporan) => $laporan->aktif())))
            ->orderBy('rombel')
            ->orderBy('nama_siswa')
            ->get()
            // Jumlah laporan = sebagai pelapor/siswa terkait + sebagai siswa yang dilaporkan.
            ->each(function (Siswa $student): void {
                $student->laporan_count += $student->laporan_terlapor_count;
                $student->laporan_aktif_count += $student->laporan_terlapor_aktif_count;
            });

        return view('mentees.index', [
            'groups' => $students->groupBy('rombel'),
            'total' => $students->count(),
            'rombels' => Siswa::query()->where('id_pembimbing', $mentorId)->distinct()->orderBy('rombel')->pluck('rombel'),
            'search' => $search,
            'rombel' => $rombel,
            'onlyActive' => $onlyActive,
        ]);
    }

    /** Riwayat BK ringkas seorang siswa bimbingan + catatan pendampingan. */
    public function show(Request $request, Siswa $student): View
    {
        Gate::authorize('mentorStudent', $student);

        $mentorId = $request->user()->pembimbing->id_pembimbing;
        $nis = (int) $student->nis;

        // Termasuk laporan saat siswa ini dilaporkan siswa lain (tanpa nama pelapor).
        $reports = LaporanBk::query()
            ->terkaitSiswa($nis)
            ->with(['guruBk', 'detail.kategori'])
            ->withCount('tindakLanjut')
            ->orderByDesc('tanggal_laporan')
            ->orderByDesc('id_laporan')
            ->get();

        $consultations = Konsultasi::query()
            ->milikSiswa($nis)
            ->with(['guruBk', 'hasil'])
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_konsultasi')
            ->get();

        return view('mentees.show', [
            'student' => $student->load(['user', 'pembimbing']),
            'reports' => $reports,
            'consultations' => $consultations,
            'referrals' => Rujukan::query()
                ->untukPembimbing($mentorId)
                ->untukSiswa($nis) // surat untuk orang tua siswa ini (termasuk saat ia menjadi siswa terlapor)
                ->with('surat')
                ->orderByDesc('tanggal_panggilan')
                ->get(),
            'notes' => $student->catatanPembimbing()->with('pembimbing')->get(),
            'mentorId' => $mentorId,
            'stats' => [
                'laporan' => $reports->count(),
                'laporan_aktif' => $reports->filter(fn (LaporanBk $r) => in_array($r->status_kasus?->value, StatusKasus::aktifValues(), true))->count(),
                'konsultasi' => $consultations->count(),
                'konsultasi_selesai' => $consultations->where('status_konsultasi', StatusKonsultasi::Selesai)->count(),
            ],
        ]);
    }

    /** Menambah catatan pendampingan. */
    public function storeNote(StoreCatatanPembimbingRequest $request, Siswa $student): RedirectResponse
    {
        CatatanPembimbing::create([
            'nis' => $student->nis,
            'id_pembimbing' => $request->user()->pembimbing->id_pembimbing,
            'tanggal_catatan' => now(),
            'isi_catatan' => trim($request->validated('isi_catatan')),
        ]);

        return redirect()->route('mentees.show', $student)->with('status', 'Catatan pendampingan disimpan.');
    }

    /** Menghapus catatan pendampingan milik sendiri. */
    public function destroyNote(Request $request, Siswa $student, CatatanPembimbing $note): RedirectResponse
    {
        Gate::authorize('mentorStudent', $student);
        abort_unless(
            (int) $note->nis === (int) $student->nis
                && (int) $note->id_pembimbing === (int) $request->user()->pembimbing->id_pembimbing,
            404,
        );

        $note->delete();

        return redirect()->route('mentees.show', $student)->with('status', 'Catatan pendampingan dihapus.');
    }
}
