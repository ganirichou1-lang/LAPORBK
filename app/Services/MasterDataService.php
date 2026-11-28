<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\StatusOnline;
use App\Models\GuruBk;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan data master siswa dan Guru BK.
 *
 * Setiap siswa / Guru BK punya akun login di tabel `users`, sehingga simpan dan hapus
 * selalu dijalankan dalam satu transaksi: kedua tabel berhasil, atau tidak ada yang berubah.
 */
class MasterDataService
{
    /**
     * Membuat akun pengguna + data siswa baru.
     *
     * @param  array{nis: int|string, nama_siswa: string, rombel: string, email: string, password: string}  $data
     */
    public function createStudent(array $data): Siswa
    {
        return DB::transaction(function () use ($data): Siswa {
            $user = User::create([
                'name' => $data['nama_siswa'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => Role::Siswa,
            ]);

            return Siswa::create([
                'nis' => (int) $data['nis'],
                'user_id' => $user->id,
                'nama_siswa' => $data['nama_siswa'],
                'rombel' => $data['rombel'],
                'password' => $user->password,
            ]);
        });
    }

    /**
     * Memperbarui data siswa dan akunnya (akun dibuat jika belum ada).
     *
     * @param  array{nama_siswa: string, rombel: string, email: string, password?: ?string}  $data
     */
    public function updateStudent(Siswa $student, array $data): Siswa
    {
        return DB::transaction(function () use ($student, $data): Siswa {
            $user = $student->user ?? User::create([
                'name' => $data['nama_siswa'],
                'email' => $data['email'],
                'password' => $data['password'] ?? $student->password,
                'role' => Role::Siswa,
            ]);

            $user->fill(['name' => $data['nama_siswa'], 'email' => $data['email']]);

            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            }

            $user->save();

            $student->update([
                'user_id' => $user->id,
                'nama_siswa' => $data['nama_siswa'],
                'rombel' => $data['rombel'],
                'password' => $user->password,
            ]);

            return $student->refresh();
        });
    }

    /**
     * Siswa yang sudah punya riwayat konsultasi atau laporan tidak boleh dihapus agar riwayat BK tetap utuh.
     *
     * @throws ValidationException
     */
    public function deleteStudent(Siswa $student): void
    {
        if ($student->konsultasi()->exists() || $student->laporan()->exists()) {
            throw ValidationException::withMessages([
                'student' => 'Siswa tidak dapat dihapus karena masih memiliki riwayat konsultasi atau laporan.',
            ]);
        }

        DB::transaction(function () use ($student): void {
            $user = $student->user;

            $student->delete();
            $user?->delete();
        });
    }

    /**
     * Membuat akun pengguna + data Guru BK baru.
     *
     * @param  array{nama_guru: string, email: string, password: string}  $data
     */
    public function createTeacher(array $data): GuruBk
    {
        return DB::transaction(function () use ($data): GuruBk {
            $user = User::create([
                'name' => $data['nama_guru'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => Role::GuruBk,
            ]);

            return GuruBk::create([
                'user_id' => $user->id,
                'nama_guru' => $data['nama_guru'],
                'status_online' => StatusOnline::Offline,
            ]);
        });
    }

    /**
     * Memperbarui data Guru BK dan akunnya (akun dibuat jika belum ada).
     *
     * @param  array{nama_guru: string, email: string, password?: ?string}  $data
     */
    public function updateTeacher(GuruBk $teacher, array $data): GuruBk
    {
        return DB::transaction(function () use ($teacher, $data): GuruBk {
            if ($teacher->user === null && blank($data['password'] ?? null)) {
                throw ValidationException::withMessages([
                    'password' => 'Guru BK ini belum punya akun. Isi kata sandi untuk membuatkan akun.',
                ]);
            }

            $user = $teacher->user ?? new User(['role' => Role::GuruBk]);
            $user->fill(['name' => $data['nama_guru'], 'email' => $data['email']]);

            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            }

            $user->save();

            $teacher->update(['user_id' => $user->id, 'nama_guru' => $data['nama_guru']]);

            return $teacher->refresh();
        });
    }

    /**
     * Menghapus Guru BK (ditolak jika akun sendiri atau masih punya konsultasi/laporan).
     *
     * @throws ValidationException
     */
    public function deleteTeacher(GuruBk $teacher, User $actor): void
    {
        if ((int) $teacher->user_id === (int) $actor->id) {
            throw ValidationException::withMessages([
                'teacher' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ]);
        }

        if ($teacher->konsultasi()->exists() || $teacher->laporan()->exists()) {
            throw ValidationException::withMessages([
                'teacher' => 'Guru BK tidak dapat dihapus karena masih menangani konsultasi atau laporan.',
            ]);
        }

        DB::transaction(function () use ($teacher): void {
            $user = $teacher->user;

            $teacher->delete();
            $user?->delete();
        });
    }
}
