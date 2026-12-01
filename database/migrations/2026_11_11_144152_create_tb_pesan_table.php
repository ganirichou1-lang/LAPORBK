<?php
// Berkas 2026_11_11_144152_create_tb_pesan_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_pesan.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tb_pesan', function (Blueprint $table) {
            $table->increments('id_pesan');
            $table->unsignedInteger('id_konsultasi');
            $table->enum('pengirim', ['siswa', 'guru_bk']);
            $table->text('isi_pesan');
            $table->dateTime('waktu_kirim')->nullable();
            $table->boolean('is_read')->nullable();

            $table->foreign('id_konsultasi')->references('id_konsultasi')->on('tb_konsultasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_pesan');
    }
};
