<?php
// Berkas 2026_11_26_101437_add_sumber_laporan_to_tb_laporan_bk_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: menambah sumber laporan pada tabel tb_laporan_bk.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tb_laporan_bk', function (Blueprint $table) {
            $table->enum('sumber_laporan', ['siswa', 'guru_bk'])->default('siswa');
            $table->index(['nis', 'sumber_laporan'], 'laporan_siswa_sumber_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tb_laporan_bk', function (Blueprint $table) {
            $table->dropIndex('laporan_siswa_sumber_index');
            $table->dropColumn('sumber_laporan');
        });
    }
};
