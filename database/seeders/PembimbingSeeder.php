<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Pembimbing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Membuat akun Pembimbing Siswa (pembimbing rayon) awal dari pengaturan .env (BK_MENTOR_*).
 *   php artisan db:seed --class=PembimbingSeeder
 * Bawaan: pembimbing@smkwikrama.test / password, Pak Dedi, Rayon Cicurug 1.
 */
/**
 * Mendefinisikan PembimbingSeeder beserta aturan dan perilakunya.
 */
class PembimbingSeeder extends Seeder
{
    /** Menjalankan seeder. */
    public function run(): void
    {
        $this->seedAccount();
    }

    /**
     * Membuat (atau memperbarui) akun & profil Pembimbing Siswa. Aman dijalankan berulang kali.
     * Dipakai juga oleh DemoSeeder agar siswa demo ditempatkan di rayon Pembimbing Siswa ini.
     */
    public function seedAccount(): Pembimbing
    {
        $name = config('bk.mentor.name') ?: 'Pak Dedi';
        $email = config('bk.mentor.email') ?: 'pembimbing@smkwikrama.test';
        $password = config('bk.mentor.password') ?: 'password';
        $rayon = config('bk.mentor.rayon') ?: 'Cicurug 1';

        return DB::transaction(function () use ($name, $email, $password, $rayon): Pembimbing {
            // updateOrCreate memastikan data aman dari error duplikasi jika seeder dijalankan berulang kali
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'role' => Role::PembimbingSiswa,
                    'password' => Hash::make($password),
                ]
            );

            // Tautkan profil ke tb_pembimbing agar akun langsung dapat membuka dashboard Pembimbing Siswa
            return Pembimbing::updateOrCreate(
                ['user_id' => $user->id],
                ['nama_pembimbing' => $name, 'rayon' => $rayon]
            );
        });
    }
}
