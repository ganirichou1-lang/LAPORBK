<?php
// Berkas 2026_11_11_144149_create_tb_konsultasi_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_konsultasi.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tb_konsultasi', function (Blueprint $table) {
            $table->increments('id_konsultasi');
            $table->integer('nis');
            $table->unsignedInteger('id_guru_bk');
            $table->string('topik_konsultasi', 150);
            $table->dateTime('tanggal_pengajuan')->nullable();
            $table->dateTime('jadwal_konsultasi')->nullable();
            $table->enum('status_konsultasi', ['menunggu', 'berlangsung', 'selesai', 'dibatalkan'])->nullable();
            $table->enum('metode', ['online', 'tatap_muka']);

            $table->foreign('nis')->references('nis')->on('tb_siswa');
            $table->foreign('id_guru_bk')->references('id_guru_bk')->on('tb_guru_bk');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_konsultasi');
    }
};
