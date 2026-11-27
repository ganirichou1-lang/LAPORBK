<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusOnline;
use App\Models\GuruBk;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Membuat akun Guru BK awal dari pengaturan .env (BK_TEACHER_*).
 */
class GuruBkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $name = config('bk.teacher.name') ?: 'Bu Zuri';
        $email = config('bk.teacher.email') ?: 'gurubk@gmail.com';
        $password = config('bk.teacher.password') ?: 'gurubk123';

        DB::transaction(function () use ($name, $email, $password): void {
            // updateOrCreate memastikan data aman dari error duplikasi jika seeder dijalankan berulang kali
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'role' => Role::GuruBk,
                    'password' => Hash::make($password),
                ]
            );

            // Tautkan profil guru ke tb_guru_bk agar akun langsung dapat digunakan untuk melayani siswa
            GuruBk::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_guru' => $name,
                    'status_online' => StatusOnline::Offline->value,
                ]
            );
        });
    }
}
