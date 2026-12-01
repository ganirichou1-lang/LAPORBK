<?php
// Berkas 2026_11_11_151336_add_user_id_to_siswa_and_guru_bk_tables.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: add user id to siswa and guru bk tables.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tb_siswa', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->cascadeOnDelete();
        });

        Schema::table('tb_guru_bk', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tb_guru_bk', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('tb_siswa', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
