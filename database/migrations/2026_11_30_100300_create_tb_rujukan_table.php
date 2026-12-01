<?php
// Berkas 2026_11_30_100300_create_tb_rujukan_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_rujukan.
 *
 * Surat panggilan orang tua tidak langsung ke orang tua: Guru BK mengirimnya ke Pembimbing Siswa
 * (pembimbing rayon) siswa tersebut. Pembimbing Siswa mengonfirmasi surat diterima, lalu menandainya
 * sudah diserahkan ke orang tua. Satu surat panggilan = satu rujukan.
 */
return new class extends Migration
{
    /** Menjalankan migrasi (membuat/mengubah tabel). */
    public function up(): void
    {
        Schema::create('tb_rujukan', function (Blueprint $table) {
            $table->increments('id_rujukan');
            $table->unsignedInteger('id_laporan');
            $table->unsignedInteger('id_surat')->unique();
            $table->unsignedInteger('id_pembimbing');
            $table->dateTime('tanggal_panggilan');
            $table->text('keperluan');
            $table->enum('status_rujukan', ['menunggu', 'diterima', 'diserahkan'])->default('menunggu');
            $table->dateTime('tanggal_diterima')->nullable();
            $table->dateTime('tanggal_diserahkan')->nullable();
            $table->text('catatan_penyerahan')->nullable();
            $table->timestamps();

            $table->foreign('id_laporan')->references('id_laporan')->on('tb_laporan_bk')->cascadeOnDelete();
            $table->foreign('id_surat')->references('id_surat')->on('tb_surat_panggilan')->cascadeOnDelete();
            $table->foreign('id_pembimbing')->references('id_pembimbing')->on('tb_pembimbing');
            $table->index(['id_pembimbing', 'status_rujukan']);
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::dropIfExists('tb_rujukan');
    }
};
