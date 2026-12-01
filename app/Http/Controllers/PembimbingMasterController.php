<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\StorePembimbingRequest;
use App\Http\Requests\Master\UpdatePembimbingRequest;
use App\Models\Pembimbing;
use App\Services\MasterDataService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * CRUD master data Pembimbing Siswa (pembimbing rayon) beserta akun masuknya (khusus Guru BK).
 */
class PembimbingMasterController extends Controller
{
    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly MasterDataService $master) {}

    /** Daftar Pembimbing Siswa (cari nama, rayon, atau email). */
    public function index(Request $request): View
    {
        Gate::authorize('manageMasterData');

        $search = trim((string) $request->query('q'));

        $mentors = Pembimbing::query()
            ->with('user')
            ->withCount(['siswa', 'rujukan', 'catatan'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('nama_pembimbing', 'like', "%{$search}%")
                ->orWhere('rayon', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'like', "%{$search}%"))))
            ->orderBy('rayon')
            ->paginate(10)
            ->withQueryString();

        return view('master.mentors', [
            'mentors' => $mentors,
            'search' => $search,
        ]);
    }

    /** Menambah Pembimbing Siswa beserta akunnya. */
    public function store(StorePembimbingRequest $request): RedirectResponse
    {
        $mentor = $this->master->createMentor($request->validated());

        return redirect()->route('mentors.index')
            ->with('status', "Pembimbing Siswa {$mentor->nama_pembimbing} (Rayon {$mentor->rayon}) berhasil ditambahkan dan sudah dapat masuk.");
    }

    /** Mengubah data Pembimbing Siswa & akunnya. */
    public function update(UpdatePembimbingRequest $request, Pembimbing $mentor): RedirectResponse
    {
        $this->master->updateMentor($mentor, $request->validated());

        return back()->with('status', 'Data Pembimbing Siswa berhasil diperbarui.');
    }

    /** Menghapus Pembimbing Siswa tanpa siswa bimbingan & riwayat. */
    public function destroy(Pembimbing $mentor): RedirectResponse
    {
        Gate::authorize('manageMasterData');

        try {
            $this->master->deleteMentor($mentor);
        } catch (ValidationException $exception) {
            return back()->with('warning', collect($exception->errors())->flatten()->first());
        }

        return back()->with('status', 'Data Pembimbing Siswa berhasil dihapus.');
    }
}
