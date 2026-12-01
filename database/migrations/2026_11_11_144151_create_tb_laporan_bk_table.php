<?php
// Berkas 2026_11_11_144151_create_tb_laporan_bk_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_laporan_bk.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tb_laporan_bk', function (Blueprint $table) {
            $table->increments('id_laporan');
            $table->integer('nis');
            $table->unsignedInteger('id_guru_bk');
            $table->dateTime('tanggal_laporan')->nullable();
            $table->text('isi_laporan');
            $table->enum('status_kasus', ['baru', 'diproses', 'selesai'])->nullable();

            $table->foreign('nis')->references('nis')->on('tb_siswa');
            $table->foreign('id_guru_bk')->references('id_guru_bk')->on('tb_guru_bk');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_laporan_bk');
    }
};
