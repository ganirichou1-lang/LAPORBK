<?php
// Berkas 2026_11_30_100200_add_rayon_and_pembimbing_to_tb_siswa_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: menambah rayon dan Pembimbing Siswa pada tabel tb_siswa.
 * Rayon siswa mengikuti rayon Pembimbing Siswa yang dipilih di Master Siswa.
 */
return new class extends Migration
{
    /** Menjalankan migrasi (membuat/mengubah tabel). */
    public function up(): void
    {
        Schema::table('tb_siswa', function (Blueprint $table) {
            $table->string('rayon', 50)->nullable();
            $table->unsignedInteger('id_pembimbing')->nullable()->index();

            $table->foreign('id_pembimbing')->references('id_pembimbing')->on('tb_pembimbing')->nullOnDelete();
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::table('tb_siswa', function (Blueprint $table) {
            $table->dropForeign(['id_pembimbing']);
            $table->dropIndex(['id_pembimbing']);
            $table->dropColumn(['rayon', 'id_pembimbing']);
        });
    }
};
