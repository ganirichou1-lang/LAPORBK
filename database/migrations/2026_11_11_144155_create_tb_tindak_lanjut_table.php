<?php
// Berkas 2026_11_11_144155_create_tb_tindak_lanjut_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_tindak_lanjut.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tb_tindak_lanjut', function (Blueprint $table) {
            $table->increments('id_tindak_lanjut');
            $table->unsignedInteger('id_laporan');
            $table->dateTime('tanggal_tindak_lanjut')->nullable();
            $table->text('bentuk_tindakan');
            $table->text('hasil_tindak_lanjut')->nullable();

            $table->foreign('id_laporan')->references('id_laporan')->on('tb_laporan_bk');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_tindak_lanjut');
    }
};
