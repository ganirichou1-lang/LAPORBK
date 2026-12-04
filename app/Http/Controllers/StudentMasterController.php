<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\StoreStudentRequest;
use App\Http\Requests\Master\UpdateStudentRequest;
use App\Models\Pembimbing;
use App\Models\Siswa;
use App\Services\MasterDataService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * CRUD master data siswa beserta akun masuknya (khusus Guru BK).
 */
class StudentMasterController extends Controller
{
    /** @var array<string, string> */
    public const SORTS = [
        'nama_asc' => 'Nama A–Z',
        'nama_desc' => 'Nama Z–A',
        'nis_asc' => 'NIS terkecil',
        'nis_desc' => 'NIS terbesar',
        'rombel_asc' => 'Rombel',
        'laporan_desc' => 'Laporan terbanyak',
    ];

    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly MasterDataService $master) {}

    /** Daftar siswa (cari, filter rombel, urutkan). */
    public function index(Request $request): View
    {
        Gate::authorize('manageMasterData');

        $search = trim((string) $request->query('q'));
        $rombel = trim((string) $request->query('rombel'));
        $mentor = trim((string) $request->query('ps')); // id Pembimbing Siswa, atau "tanpa"
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS) ? (string) $request->query('sort') : 'nama_asc';

        $students = Siswa::query()
            ->with(['user', 'pembimbing'])
            ->withCount(['laporan', 'laporanTerlapor', 'konsultasi'])
            ->when($mentor === 'tanpa', fn (Builder $query) => $query->whereNull('id_pembimbing'))
            ->when(ctype_digit($mentor), fn (Builder $query) => $query->where('id_pembimbing', (int) $mentor))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('nama_siswa', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'like', "%{$search}%"));
                });
            })
            ->when($rombel !== '', fn (Builder $query) => $query->where('rombel', $rombel))
            ->tap(fn (Builder $query) => match ($sort) {
                'nama_desc' => $query->orderByDesc('nama_siswa'),
                'nis_asc' => $query->orderBy('nis'),
                'nis_desc' => $query->orderByDesc('nis'),
                'rombel_asc' => $query->orderBy('rombel')->orderBy('nama_siswa'),
                'laporan_desc' => $query->orderByDesc('laporan_count')->orderBy('nama_siswa'),
                default => $query->orderBy('nama_siswa'),
            })
            ->paginate(10)
            ->withQueryString();

        return view('master.students', [
            'students' => $students,
            'rombels' => Siswa::query()->distinct()->orderBy('rombel')->pluck('rombel'),
            'mentors' => Pembimbing::query()->orderBy('rayon')->get(),
            'sorts' => self::SORTS,
            'search' => $search,
            'rombel' => $rombel,
            'mentor' => $mentor,
            'sort' => $sort,
        ]);
    }

    /** Menambah siswa beserta akunnya. */
    public function store(StoreStudentRequest $request): RedirectResponse
    {
        Gate::authorize('manageMasterData');

        $student = $this->master->createStudent($request->validated());

        return redirect()->route('students.index')
            ->with('status', "Siswa {$student->nama_siswa} berhasil ditambahkan dan sudah dapat masuk.");
    }

    /** Mengubah data siswa & akunnya. */
    public function update(UpdateStudentRequest $request, Siswa $student): RedirectResponse
    {
        Gate::authorize('manageMasterData');

        $this->master->updateStudent($student, $request->validated());

        return back()->with('status', 'Data siswa berhasil diperbarui.');
    }

    /** Menghapus siswa yang belum punya riwayat BK. */
    public function destroy(Siswa $student): RedirectResponse
    {
        Gate::authorize('manageMasterData');

        try {
            $this->master->deleteStudent($student);
        } catch (ValidationException $exception) {
            return back()->with('warning', collect($exception->errors())->flatten()->first());
        }

        return back()->with('status', 'Data siswa berhasil dihapus.');
    }
}
