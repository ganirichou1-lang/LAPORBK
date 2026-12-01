<?php
// Berkas 2026_11_30_100100_create_tb_pembimbing_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_pembimbing (Pembimbing Siswa / pembimbing rayon).
 * Setiap rayon dipegang satu Pembimbing Siswa, sehingga nama rayon dibuat unik.
 */
return new class extends Migration
{
    /** Menjalankan migrasi (membuat/mengubah tabel). */
    public function up(): void
    {
        Schema::create('tb_pembimbing', function (Blueprint $table) {
            $table->increments('id_pembimbing');
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nama_pembimbing', 100);
            $table->string('rayon', 50)->unique();
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::dropIfExists('tb_pembimbing');
    }
};
