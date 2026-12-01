<?php
// Berkas 2026_11_11_144156_create_tb_detail_laporan_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_detail_laporan.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tb_detail_laporan', function (Blueprint $table) {
            $table->increments('id_detail_laporan');
            $table->unsignedInteger('id_laporan');
            $table->unsignedInteger('id_kategori');
            $table->text('catatan_spesifik')->nullable();

            $table->foreign('id_laporan')->references('id_laporan')->on('tb_laporan_bk');
            $table->foreign('id_kategori')->references('id_kategori')->on('tb_kategori_masalah');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_detail_laporan');
    }
};
