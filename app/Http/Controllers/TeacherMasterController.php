<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\StoreTeacherRequest;
use App\Http\Requests\Master\UpdateTeacherRequest;
use App\Models\GuruBk;
use App\Services\MasterDataService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * CRUD master data Guru BK beserta akun masuknya (khusus Guru BK).
 */
class TeacherMasterController extends Controller
{
    /** @var array<string, string> */
    public const SORTS = [
        'nama_asc' => 'Nama A–Z',
        'nama_desc' => 'Nama Z–A',
        'laporan_desc' => 'Laporan terbanyak',
        'konsultasi_desc' => 'Konsultasi terbanyak',
    ];

    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly MasterDataService $master) {}

    /** Daftar Guru BK (cari & urutkan). */
    public function index(Request $request): View
    {
        Gate::authorize('manageMasterData');

        $search = trim((string) $request->query('q'));
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS) ? (string) $request->query('sort') : 'nama_asc';

        $teachers = GuruBk::query()
            ->with('user')
            ->withCount(['laporan', 'konsultasi'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('nama_guru', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'like', "%{$search}%"));
                });
            })
            ->tap(fn (Builder $query) => match ($sort) {
                'nama_desc' => $query->orderByDesc('nama_guru'),
                'laporan_desc' => $query->orderByDesc('laporan_count')->orderBy('nama_guru'),
                'konsultasi_desc' => $query->orderByDesc('konsultasi_count')->orderBy('nama_guru'),
                default => $query->orderBy('nama_guru'),
            })
            ->paginate(10)
            ->withQueryString();

        return view('master.teachers', [
            'teachers' => $teachers,
            'sorts' => self::SORTS,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    /** Menambah Guru BK beserta akunnya. */
    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        Gate::authorize('manageMasterData');

        $teacher = $this->master->createTeacher($request->validated());

        return redirect()->route('teachers.index')
            ->with('status', "Guru BK {$teacher->nama_guru} berhasil ditambahkan dan sudah dapat masuk.");
    }

    /** Mengubah data Guru BK & akunnya. */
    public function update(UpdateTeacherRequest $request, GuruBk $teacher): RedirectResponse
    {
        Gate::authorize('manageMasterData');

        $this->master->updateTeacher($teacher, $request->validated());

        return back()->with('status', 'Data Guru BK berhasil diperbarui.');
    }

    /** Menghapus Guru BK (bukan diri sendiri dan tanpa riwayat). */
    public function destroy(Request $request, GuruBk $teacher): RedirectResponse
    {
        Gate::authorize('manageMasterData');

        try {
            $this->master->deleteTeacher($teacher, $request->user());
        } catch (ValidationException $exception) {
            return back()->with('warning', collect($exception->errors())->flatten()->first());
        }

        return back()->with('status', 'Data Guru BK berhasil dihapus.');
    }
}
