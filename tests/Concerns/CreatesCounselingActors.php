<?php

namespace Tests\Concerns;

use App\Models\GuruBk;
use App\Models\Konsultasi;
use App\Models\Pembimbing;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;

/** Helper testing: menyiapkan akun siswa & Guru BK beserta data konsultasi contoh. */
trait CreatesCounselingActors
{
    protected User $studentUser;

    protected User $teacherUser;

    protected GuruBk $teacher;

    /** Membuat akun siswa dan Guru BK utama yang dipakai di setiap test. */
    protected function setUpActors(): void
    {
        $this->withoutVite();

        $this->studentUser = User::create([
            'name' => 'Siswa Satu', 'email' => 'siswa@example.test',
            'password' => 'password-rahasia', 'role' => 'siswa',
        ]);

        Siswa::create([
            'nis' => 123456, 'user_id' => $this->studentUser->id,
            'nama_siswa' => 'Siswa Satu', 'rombel' => 'XII PPLG 1', 'password' => 'password-rahasia',
        ]);

        $this->teacherUser = User::create([
            'name' => 'Guru BK', 'email' => 'guru@example.test',
            'password' => 'password-rahasia', 'role' => 'guru_bk',
        ]);

        $this->teacher = GuruBk::create([
            'user_id' => $this->teacherUser->id, 'nama_guru' => 'Guru BK', 'status_online' => 'offline',
        ]);
    }

    /** Membuat akun siswa lain (untuk menguji akses data milik orang lain). */
    protected function otherStudent(int $nis = 654321, string $email = 'lain@example.test'): User
    {
        $user = User::create([
            'name' => 'Siswa Lain', 'email' => $email, 'password' => 'password-rahasia', 'role' => 'siswa',
        ]);

        Siswa::create([
            'nis' => $nis, 'user_id' => $user->id, 'nama_siswa' => 'Siswa Lain',
            'rombel' => 'XI PPLG 2', 'password' => 'password-rahasia',
        ]);

        return $user;
    }

    /**
     * Membuat akun Pembimbing Siswa (pembimbing rayon). Siswa dengan NIS $assignNis langsung menjadi siswa bimbingannya.
     */
    protected function makeMentor(string $email = 'ps@example.test', string $rayon = 'Cicurug 1', ?int $assignNis = 123456): Pembimbing
    {
        $user = User::create([
            'name' => 'Pak Pembimbing', 'email' => $email, 'password' => 'password-rahasia', 'role' => 'pembimbing_siswa',
        ]);

        $mentor = Pembimbing::create(['user_id' => $user->id, 'nama_pembimbing' => 'Pak Pembimbing', 'rayon' => $rayon]);

        if ($assignNis !== null) {
            Siswa::query()->whereKey($assignNis)->update(['id_pembimbing' => $mentor->id_pembimbing, 'rayon' => $rayon]);
        }

        return $mentor;
    }

    /** Hari sekolah terdekat di masa depan. */
    protected function nextSchoolDay(): Carbon
    {
        $date = now()->addDay()->startOfDay();

        while ($date->isWeekend()) {
            $date->addDay();
        }

        return $date;
    }

    /** Membuat konsultasi contoh; kolom bisa ditimpa lewat $overrides. */
    protected function makeConsultation(array $overrides = []): Konsultasi
    {
        return Konsultasi::create($overrides + [
            'nis' => 123456,
            'id_guru_bk' => $this->teacher->id_guru_bk,
            'topik_konsultasi' => 'Konsultasi akademik',
            'tanggal_pengajuan' => now(),
            'jadwal_konsultasi' => $this->nextSchoolDay()->setTime(10, 0),
            'status_konsultasi' => 'menunggu',
            'metode' => 'online',
        ]);
    }
}
