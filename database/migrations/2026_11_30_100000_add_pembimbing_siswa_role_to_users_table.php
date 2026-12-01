<?php
// Berkas 2026_11_30_100000_add_pembimbing_siswa_role_to_users_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: menambah peran "pembimbing_siswa" (Pembimbing Siswa / pembimbing rayon) pada kolom users.role.
 */
return new class extends Migration
{
    /** Menjalankan migrasi (membuat/mengubah tabel). */
    public function up(): void
    {
        $this->setRoles(['siswa', 'guru_bk', 'pembimbing_siswa']);
    }

    /** Membatalkan migrasi: akun Pembimbing Siswa dihapus agar nilai ENUM lama tetap valid. */
    public function down(): void
    {
        DB::table('users')->where('role', 'pembimbing_siswa')->delete();

        $this->setRoles(['siswa', 'guru_bk']);
    }

    /**
     * Mengubah daftar nilai ENUM users.role (MySQL/MariaDB langsung diubah; SQLite lewat pembuatan ulang tabel).
     *
     * @param  list<string>  $roles
     */
    /**
     * Menjalankan proses set roles.
     */
    private function setRoles(array $roles): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $list = implode(', ', array_map(fn (string $role) => "'{$role}'", $roles));
            DB::statement("ALTER TABLE users MODIFY role ENUM({$list}) NOT NULL");

            return;
        }

        Schema::table('users', function (Blueprint $table) use ($roles) {
            $table->enum('role', $roles)->change();
        });
    }
};
