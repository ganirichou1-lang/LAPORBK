<?php

namespace App\Services;

use App\Imports\StudentsImport;
use App\Models\Pembimbing;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Impor siswa dari Excel/CSV secara "semua atau tidak sama sekali":
 * seluruh baris divalidasi lebih dulu; bila ada satu kesalahan, tidak ada data yang disimpan.
 */
/**
 * Mendefinisikan StudentImportService beserta aturan dan perilakunya.
 */
class StudentImportService
{
    public const MAX_ROWS = 500;

    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly MasterDataService $master) {}

    /**
     * Mengimpor siswa dari file Excel/CSV; semua baris divalidasi dulu sebelum disimpan.
     *
     * @return array{imported: int, errors: list<string>}
     */
    /**
     * Menjalankan proses import.
     */
    public function import(UploadedFile $file, string $defaultPassword): array
    {
        $rows = $this->readRows($file);

        if ($rows->isEmpty()) {
            return ['imported' => 0, 'errors' => ['File tidak berisi data siswa. Pastikan baris pertama adalah judul kolom.']];
        }

        if ($rows->count() > self::MAX_ROWS) {
            return ['imported' => 0, 'errors' => ['Maksimal '.self::MAX_ROWS.' siswa per impor. File berisi '.$rows->count().' baris.']];
        }

        // Kolom "rayon" (opsional) dicocokkan dengan rayon Pembimbing Siswa, tanpa membedakan huruf besar/kecil.
        $mentorsByRayon = Pembimbing::query()->pluck('id_pembimbing', 'rayon')
            ->mapWithKeys(fn ($id, $rayon) => [Str::lower($rayon) => (int) $id]);

        $errors = $this->validateRows($rows, $mentorsByRayon);

        if ($errors !== []) {
            return ['imported' => 0, 'errors' => $errors];
        }

        // Kata sandi awal di-hash sekali saja; cast "hashed" pada User tidak meng-hash ulang nilai yang sudah ter-hash.
        $defaultHash = Hash::make($defaultPassword);

        DB::transaction(function () use ($rows, $defaultHash, $mentorsByRayon): void {
            foreach ($rows as $row) {
                $this->master->createStudent([
                    'nis' => $row['nis'],
                    'nama_siswa' => $row['nama_siswa'],
                    'rombel' => $row['rombel'],
                    'email' => $row['email'],
                    'password' => $row['password'] !== '' ? $row['password'] : $defaultHash,
                    'id_pembimbing' => $mentorsByRayon->get(Str::lower($row['rayon'])),
                ]);
            }
        });

        return ['imported' => $rows->count(), 'errors' => []];
    }

    /**
     * Membaca sheet pertama dan menormalkan setiap baris. Baris kosong dilewati.
     * Kunci "line" menyimpan nomor baris di Excel (judul kolom = baris 1).
     *
     * @return Collection<int, array{line: int, nis: string, nama_siswa: string, rombel: string, email: string, password: string, rayon: string}>
     */
    /**
     * Menjalankan proses read rows.
     */
    private function readRows(UploadedFile $file): Collection
    {
        $sheet = Excel::toCollection(new StudentsImport, $file)->first() ?? collect();

        return $sheet
            ->map(function ($row, int $index): array {
                $row = collect($row);
                $nis = $row->get('nis');

                return [
                    'line' => $index + 2,
                    'nis' => is_numeric($nis) ? (string) (int) $nis : trim((string) $nis),
                    'nama_siswa' => trim((string) ($row->get('nama_siswa') ?? $row->get('nama'))),
                    'rombel' => Str::upper(trim((string) $row->get('rombel'))),
                    'email' => Str::lower(trim((string) $row->get('email'))),
                    'password' => trim((string) $row->get('password')),
                    'rayon' => Str::squish((string) $row->get('rayon')),
                ];
            })
            ->reject(fn (array $row): bool => $row['nis'] === '' && $row['nama_siswa'] === '' && $row['email'] === '')
            ->values();
    }

    /**
     * Memvalidasi setiap baris (format, duplikat di dalam file, dan duplikat di database).
     *
     * @param  Collection<int, array{line: int, nis: string, nama_siswa: string, rombel: string, email: string, password: string, rayon: string}>  $rows
     * @param  Collection<string, int>  $mentorsByRayon  rayon (huruf kecil) => id Pembimbing Siswa
     * @return list<string>
     */
    /**
     * Menjalankan proses validate rows.
     */
    private function validateRows(Collection $rows, Collection $mentorsByRayon): array
    {
        $errors = [];
        $existingNis = Siswa::query()->whereIn('nis', $rows->pluck('nis')->filter(fn ($nis) => ctype_digit($nis)))->pluck('nis')->map(fn ($nis) => (string) $nis)->all();
        $existingEmails = User::query()->whereIn('email', $rows->pluck('email')->filter())->pluck('email')->all();
        $seenNis = [];
        $seenEmails = [];

        foreach ($rows as $row) {
            $validator = Validator::make($row, [
                'nis' => ['required', 'integer', 'min:1', 'max:2147483647'],
                'nama_siswa' => ['required', 'string', 'min:3', 'max:100'],
                'rombel' => ['required', 'string', 'max:20'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['nullable', 'string', 'min:8', 'max:255'],
            ], [
                'nis.required' => 'NIS kosong',
                'nis.integer' => 'NIS harus berupa angka',
                'nama_siswa.required' => 'nama siswa kosong',
                'nama_siswa.min' => 'nama siswa terlalu pendek',
                'rombel.required' => 'rombel kosong',
                'email.required' => 'email kosong',
                'email.email' => 'format email tidak valid',
                'password.min' => 'password minimal 8 karakter',
            ]);

            $messages = $validator->errors()->all();

            if (in_array($row['nis'], $existingNis, true)) {
                $messages[] = 'NIS '.$row['nis'].' sudah terdaftar';
            } elseif ($row['nis'] !== '' && isset($seenNis[$row['nis']])) {
                $messages[] = 'NIS '.$row['nis'].' sama dengan baris '.$seenNis[$row['nis']];
            }

            if (in_array($row['email'], $existingEmails, true)) {
                $messages[] = 'email '.$row['email'].' sudah digunakan';
            } elseif ($row['email'] !== '' && isset($seenEmails[$row['email']])) {
                $messages[] = 'email sama dengan baris '.$seenEmails[$row['email']];
            }

            if ($row['rayon'] !== '' && ! $mentorsByRayon->has(Str::lower($row['rayon']))) {
                $messages[] = 'rayon '.$row['rayon'].' belum memiliki Pembimbing Siswa';
            }

            $seenNis[$row['nis']] ??= $row['line'];
            $seenEmails[$row['email']] ??= $row['line'];

            if ($messages !== []) {
                $errors[] = 'Baris '.$row['line'].': '.implode(', ', $messages).'.';
            }
        }

        return $errors;
    }
}
