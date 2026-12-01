<?php
// Berkas 2026_11_11_144153_create_tb_hasil_konsultasi_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_hasil_konsultasi.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tb_hasil_konsultasi', function (Blueprint $table) {
            $table->increments('id_hasil');
            $table->unsignedInteger('id_konsultasi');
            $table->text('rangkuman_masalah');
            $table->text('saran_solusi');
            $table->dateTime('tanggal_selesai')->nullable();

            $table->foreign('id_konsultasi')->references('id_konsultasi')->on('tb_konsultasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_hasil_konsultasi');
    }
};
