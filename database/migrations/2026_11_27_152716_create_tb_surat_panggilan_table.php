<?php
// Berkas 2026_11_27_152716_create_tb_surat_panggilan_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_surat_panggilan.
 */
return new class extends Migration
{
    /**
     * Surat panggilan orang tua/wali yang dibuat dari sebuah laporan BK.
     * Setiap surat terhubung dengan tindak lanjut "Pemanggilan orang tua" yang dibuat bersamaan.
     */
    public function up(): void
    {
        Schema::create('tb_surat_panggilan', function (Blueprint $table) {
            $table->increments('id_surat');
            $table->unsignedInteger('id_laporan');
            $table->unsignedInteger('id_tindak_lanjut')->nullable();
            $table->string('nomor_surat', 60)->unique();
            $table->string('nama_orang_tua', 100);
            $table->string('hubungan', 20);
            $table->dateTime('waktu_pertemuan');
            $table->string('tempat', 150);
            $table->text('keperluan');
            $table->timestamps();

            $table->foreign('id_laporan')->references('id_laporan')->on('tb_laporan_bk')->cascadeOnDelete();
            $table->foreign('id_tindak_lanjut')->references('id_tindak_lanjut')->on('tb_tindak_lanjut')->nullOnDelete();
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::dropIfExists('tb_surat_panggilan');
    }
};
