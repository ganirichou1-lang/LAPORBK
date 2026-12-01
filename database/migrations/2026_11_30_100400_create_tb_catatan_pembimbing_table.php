<?php
// Berkas 2026_11_30_100400_create_tb_catatan_pembimbing_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_catatan_pembimbing (catatan pendampingan Pembimbing Siswa tentang siswanya).
 * Catatan ini juga dapat dibaca Guru BK di Buku Kasus siswa.
 */
return new class extends Migration
{
    /** Menjalankan migrasi (membuat/mengubah tabel). */
    public function up(): void
    {
        Schema::create('tb_catatan_pembimbing', function (Blueprint $table) {
            $table->increments('id_catatan');
            $table->integer('nis');
            $table->unsignedInteger('id_pembimbing');
            $table->dateTime('tanggal_catatan');
            $table->text('isi_catatan');

            $table->foreign('nis')->references('nis')->on('tb_siswa')->cascadeOnDelete();
            $table->foreign('id_pembimbing')->references('id_pembimbing')->on('tb_pembimbing');
            $table->index(['nis', 'tanggal_catatan']);
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::dropIfExists('tb_catatan_pembimbing');
    }
};
