<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\StatusOnline;
use App\Models\GuruBk;
use App\Models\Pembimbing;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan data master siswa, Guru BK, dan Pembimbing Siswa.
 *
 * Setiap siswa / Guru BK / Pembimbing Siswa punya akun login di tabel `users`, sehingga simpan dan hapus
 * selalu dijalankan dalam satu transaksi: kedua tabel berhasil, atau tidak ada yang berubah.
 */
/**
 * Mendefinisikan MasterDataService beserta aturan dan perilakunya.
 */
class MasterDataService
{
    /**
     * Membuat akun pengguna + data siswa baru.
     *
     * @param  array{nis: int|string, nama_siswa: string, rombel: string, email: string, password: string, id_pembimbing?: int|string|null}  $data
     */
    /**
     * Menjalankan proses create student.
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
            ] + $this->mentorAssignment($data['id_pembimbing'] ?? null));
        });
    }

    /**
     * Kolom Pembimbing Siswa untuk tb_siswa: rayon siswa selalu mengikuti rayon Pembimbing Siswa yang dipilih.
     *
     * @return array{id_pembimbing: ?int, rayon: ?string}
     */
    /**
     * Menjalankan proses mentor assignment.
     */
    private function mentorAssignment(int|string|null $mentorId): array
    {
        $mentor = filled($mentorId) ? Pembimbing::query()->find((int) $mentorId) : null;

        return ['id_pembimbing' => $mentor?->id_pembimbing, 'rayon' => $mentor?->rayon];
    }

    /**
     * Memperbarui data siswa dan akunnya (akun dibuat jika belum ada).
     *
     * @param  array{nama_siswa: string, rombel: string, email: string, password?: ?string, id_pembimbing?: int|string|null}  $data
     */
    /**
     * Menjalankan proses update student.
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
            ] + $this->mentorAssignment($data['id_pembimbing'] ?? null));

            return $student->refresh();
        });
    }

    /**
     * Siswa yang sudah punya riwayat konsultasi atau laporan tidak boleh dihapus agar riwayat BK tetap utuh.
     *
     * @throws ValidationException
     */
    /**
     * Menjalankan proses delete student.
     */
    public function deleteStudent(Siswa $student): void
    {
        if ($student->konsultasi()->exists() || $student->laporan()->exists()
            || $student->laporanTerlapor()->exists() || $student->suratPanggilan()->exists()) {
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
    /**
     * Menjalankan proses create teacher.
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
    /**
     * Menjalankan proses update teacher.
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
    /**
     * Menjalankan proses delete teacher.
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

    /**
     * Membuat akun pengguna + data Pembimbing Siswa (pembimbing rayon) baru.
     *
     * @param  array{nama_pembimbing: string, rayon: string, email: string, password: string}  $data
     */
    /**
     * Menjalankan proses create mentor.
     */
    public function createMentor(array $data): Pembimbing
    {
        return DB::transaction(function () use ($data): Pembimbing {
            $user = User::create([
                'name' => $data['nama_pembimbing'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => Role::PembimbingSiswa,
            ]);

            return Pembimbing::create([
                'user_id' => $user->id,
                'nama_pembimbing' => $data['nama_pembimbing'],
                'rayon' => $data['rayon'],
            ]);
        });
    }

    /**
     * Memperbarui data Pembimbing Siswa dan akunnya. Rayon siswa bimbingannya ikut diperbarui.
     *
     * @param  array{nama_pembimbing: string, rayon: string, email: string, password?: ?string}  $data
     */
    /**
     * Menjalankan proses update mentor.
     */
    public function updateMentor(Pembimbing $mentor, array $data): Pembimbing
    {
        return DB::transaction(function () use ($mentor, $data): Pembimbing {
            if ($mentor->user === null && blank($data['password'] ?? null)) {
                throw ValidationException::withMessages([
                    'password' => 'Pembimbing Siswa ini belum punya akun. Isi kata sandi untuk membuatkan akun.',
                ]);
            }

            $user = $mentor->user ?? new User(['role' => Role::PembimbingSiswa]);
            $user->fill(['name' => $data['nama_pembimbing'], 'email' => $data['email']]);

            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            }

            $user->save();

            $mentor->update([
                'user_id' => $user->id,
                'nama_pembimbing' => $data['nama_pembimbing'],
                'rayon' => $data['rayon'],
            ]);

            $mentor->siswa()->update(['rayon' => $data['rayon']]);

            return $mentor->refresh();
        });
    }

    /**
     * Menghapus Pembimbing Siswa yang belum punya siswa bimbingan, surat titipan, maupun catatan.
     *
     * @throws ValidationException
     */
    /**
     * Menjalankan proses delete mentor.
     */
    public function deleteMentor(Pembimbing $mentor): void
    {
        if ($mentor->siswa()->exists()) {
            throw ValidationException::withMessages([
                'mentor' => 'Pembimbing Siswa masih memiliki siswa bimbingan. Pindahkan dulu siswanya ke Pembimbing Siswa lain di Master Siswa.',
            ]);
        }

        if ($mentor->rujukan()->exists() || $mentor->catatan()->exists()) {
            throw ValidationException::withMessages([
                'mentor' => 'Pembimbing Siswa tidak dapat dihapus karena sudah memiliki riwayat surat panggilan atau catatan pendampingan.',
            ]);
        }

        DB::transaction(function () use ($mentor): void {
            $user = $mentor->user;

            $mentor->delete();
            $user?->delete();
        });
    }
}
