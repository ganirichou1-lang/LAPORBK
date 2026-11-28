<?php

namespace App\Http\Controllers;

use App\Enums\StatusKasus;
use App\Http\Requests\Report\StoreLampiranRequest;
use App\Models\LampiranLaporan;
use App\Models\LaporanBk;
use App\Services\LampiranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Lampiran bukti laporan: tambah, buka/unduh (hanya pihak yang boleh melihat laporan), dan hapus oleh pengunggah.
 */
class LampiranController extends Controller
{
    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly LampiranService $attachments) {}

    /** Menambah lampiran bukti susulan. */
    public function store(StoreLampiranRequest $request, LaporanBk $report): RedirectResponse
    {
        $saved = $this->attachments->store($report, $request->file('lampiran', []), $request->user());

        return back()->with('status', count($saved).' lampiran berhasil ditambahkan.');
    }

    /** Membuka/mengunduh lampiran (hanya pihak terkait). */
    public function show(LaporanBk $report, LampiranLaporan $attachment): StreamedResponse
    {
        Gate::authorize('view', $report);
        abort_unless((int) $attachment->id_laporan === (int) $report->id_laporan, 404);
        abort_unless(Storage::disk(LampiranService::DISK)->exists($attachment->path), 404);

        // Gambar & PDF dibuka langsung di browser; nama berkas asli tetap dipakai saat disimpan.
        return Storage::disk(LampiranService::DISK)->response($attachment->path, $attachment->nama_file, [
            'Content-Type' => $attachment->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Menghapus lampiran (hanya pengunggah, sebelum laporan selesai). */
    public function destroy(Request $request, LaporanBk $report, LampiranLaporan $attachment): RedirectResponse
    {
        Gate::authorize('view', $report);
        abort_unless((int) $attachment->id_laporan === (int) $report->id_laporan, 404);
        abort_unless((int) $attachment->user_id === (int) $request->user()->id, 403, 'Hanya pengunggah yang dapat menghapus lampiran ini.');
        abort_if($report->status_kasus === StatusKasus::Selesai, 403, 'Lampiran pada laporan yang selesai tidak dapat dihapus.');

        $this->attachments->delete($attachment);

        return back()->with('status', 'Lampiran dihapus.');
    }
}
