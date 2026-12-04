<?php

namespace App\Http\Controllers;

use App\Enums\StatusKonsultasi;
use App\Http\Requests\Consultation\StoreJadwalBlokirRequest;
use App\Models\JadwalBlokir;
use App\Models\Konsultasi;
use App\Services\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Guru BK menutup tanggal/jam tertentu (cuti, rapat) agar tidak dapat dipilih siswa.
 */
class JadwalBlokirController extends Controller
{
    /** Menutup tanggal/jam dan memberi peringatan bila ada sesi yang bentrok. */
    public function store(StoreJadwalBlokirRequest $request, ScheduleService $schedule): RedirectResponse
    {
        $teacherId = (int) $request->user()->guruBk->id_guru_bk;
        $data = $request->validated();

        $block = JadwalBlokir::create([
            'id_guru_bk' => $teacherId,
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['seharian'] ? null : $data['jam_mulai'],
            'jam_selesai' => $data['seharian'] ? null : $data['jam_selesai'],
            'alasan' => trim($data['alasan']),
        ]);

        // Sesi aktif yang sudah terlanjur dijadwalkan pada rentang ini tidak dibatalkan otomatis; guru diberi peringatan.
        $clashes = Konsultasi::query()
            ->untukGuru($teacherId)
            ->whereIn('status_konsultasi', StatusKonsultasi::aktifValues())
            ->jadwalPada($block->tanggal)
            ->get()
            ->filter(fn (Konsultasi $c) => $block->overlaps($c->jadwal_konsultasi, $schedule->durationMinutes()))
            ->count();

        $redirect = redirect()->route('consultations.index', ['tanggal' => $block->tanggal->toDateString()])
            ->with('status', 'Jadwal '.$block->tanggal->translatedFormat('j F Y').' ('.$block->rentangLabel().') ditutup untuk pengajuan baru.');

        return $clashes > 0
            ? $redirect->with('warning', $clashes.' sesi yang sudah terjadwal berada di rentang ini. Pindahkan lewat tombol ubah jadwal (ikon jam) pada sesi tersebut bila perlu.')
            : $redirect;
    }

    /** Membuka kembali jadwal yang diblokir. */
    public function destroy(Request $request, JadwalBlokir $block): RedirectResponse
    {
        abort_unless((int) $block->id_guru_bk === (int) $request->user()->guruBk?->id_guru_bk, 403);

        $block->delete();

        return back()->with('status', 'Blokir jadwal dihapus. Slot tersebut kembali dapat dipilih siswa.');
    }
}
