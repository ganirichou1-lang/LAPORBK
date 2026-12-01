<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Pembimbing;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Data uji rayon: beberapa Pembimbing Siswa tambahan, lalu SETIAP siswa yang belum punya rayon
 * dibagi rata ke rayon-rayon tersebut. Nandio Pratama selalu di Rayon Cicurug 1 (Pak Dedi).
 * HANYA untuk pengembangan lokal:
 *   php artisan db:seed --class=RayonSiswaSeeder
 * Semua akun Pembimbing Siswa uji memakai kata sandi "password".
 */
/**
 * Mendefinisikan RayonSiswaSeeder beserta aturan dan perilakunya.
 */
class RayonSiswaSeeder extends Seeder
{
    /** NIS Nandio Pratama (siswa demo). */
    public const NANDIO_NIS = 12571335;

    /** Pembimbing Siswa tambahan: [nama, rayon, email]. */
    private const MENTORS = [
        ['Bu Rina Marlina', 'Ciawi 1', 'ps.ciawi1@smkwikrama.test'],
        ['Pak Agus Setiawan', 'Tajur 2', 'ps.tajur2@smkwikrama.test'],
        ['Bu Siti Rahmawati', 'Sukasari 3', 'ps.sukasari3@smkwikrama.test'],
    ];

    /** Membuat Pembimbing Siswa uji dan menempatkan setiap siswa di sebuah rayon (dilarang di production). */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('RayonSiswaSeeder tidak boleh dijalankan di lingkungan production.');
        }

        DB::transaction(function (): void {
            // Pak Dedi (Cicurug 1) dari PembimbingSeeder menjadi rayon pertama.
            $dedi = (new PembimbingSeeder)->seedAccount();
            $mentors = collect([$dedi])->merge(
                collect(self::MENTORS)->map(fn (array $mentor) => $this->mentor(...$mentor)),
            )->values();

            Siswa::query()->whereKey(self::NANDIO_NIS)->update($this->assignment($dedi));

            // Siswa yang belum punya rayon dibagi bergiliran ke setiap Pembimbing Siswa.
            Siswa::query()
                ->whereNull('id_pembimbing')
                ->orderBy('nis')
                ->get()
                ->values()
                ->each(fn (Siswa $student, int $i) => $student->update($this->assignment($mentors[$i % $mentors->count()])));
        });
    }

    /** Akun & profil satu Pembimbing Siswa uji. */
    private function mentor(string $name, string $rayon, string $email): Pembimbing
    {
        $user = User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'role' => Role::PembimbingSiswa],
        );

        return Pembimbing::updateOrCreate(
            ['user_id' => $user->id],
            ['nama_pembimbing' => $name, 'rayon' => $rayon],
        );
    }

    /**
     * Kolom rayon & Pembimbing Siswa untuk tb_siswa (rayon siswa mengikuti rayon PS-nya).
     *
     * @return array{id_pembimbing: int, rayon: string}
     */
    /**
     * Menjalankan proses assignment.
     */
    private function assignment(Pembimbing $mentor): array
    {
        return ['id_pembimbing' => $mentor->id_pembimbing, 'rayon' => $mentor->rayon];
    }
}
