<?php
// Berkas 2026_11_27_195856_add_terakhir_aktif_to_tb_guru_bk_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: menambah terakhir aktif pada tabel tb_guru_bk.
 */
return new class extends Migration
{
    /**
     * Status online Guru BK kini otomatis: dihitung dari waktu aktivitas terakhir di website.
     */
    public function up(): void
    {
        Schema::table('tb_guru_bk', function (Blueprint $table) {
            $table->dateTime('terakhir_aktif')->nullable()->index();
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::table('tb_guru_bk', function (Blueprint $table) {
            $table->dropIndex(['terakhir_aktif']);
            $table->dropColumn('terakhir_aktif');
        });
    }
};
