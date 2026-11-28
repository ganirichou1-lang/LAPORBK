<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\UpdateCaseNoteRequest;
use App\Models\Siswa;
use App\Services\CaseBookService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Buku Kasus Siswa untuk Guru BK: riwayat penanganan lengkap seorang siswa + ekspor PDF.
 */
class StudentCaseBookController extends Controller
{
    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly CaseBookService $caseBook) {}

    /** Halaman Buku Kasus seorang siswa. */
    public function show(Request $request, Siswa $student): View
    {
        Gate::authorize('manageMasterData');

        return view('casebook.show', $this->caseBook->build($student, $request->user()->guruBk));
    }

    /** Mengunduh Buku Kasus sebagai PDF. */
    public function pdf(Request $request, Siswa $student): Response
    {
        Gate::authorize('manageMasterData');

        return Pdf::loadView('casebook.pdf', $this->caseBook->build($student, $request->user()->guruBk) + [
            'exportedAt' => now(),
        ])->setPaper('a4')->download('buku-kasus-'.$student->nis.'-'.Str::slug($student->nama_siswa).'.pdf');
    }

    /** Catatan umum Guru BK tentang siswa (kolom tb_siswa.riwayat_kasus). */
    public function updateNote(UpdateCaseNoteRequest $request, Siswa $student): RedirectResponse
    {
        $note = $request->validated('riwayat_kasus');
        $student->update(['riwayat_kasus' => filled($note) ? trim($note) : null]);

        return back()->with('status', 'Catatan riwayat kasus disimpan.');
    }
}
