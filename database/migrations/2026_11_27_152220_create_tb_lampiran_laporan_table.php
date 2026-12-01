<?php
// Berkas 2026_11_27_152220_create_tb_lampiran_laporan_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_lampiran_laporan.
 */
return new class extends Migration
{
    /**
     * Lampiran bukti laporan (foto/PDF). Berkas disimpan di disk privat, tabel ini hanya menyimpan metadatanya.
     */
    public function up(): void
    {
        Schema::create('tb_lampiran_laporan', function (Blueprint $table) {
            $table->increments('id_lampiran');
            $table->unsignedInteger('id_laporan');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_file', 255);
            $table->string('path', 500);
            $table->string('mime', 100);
            $table->unsignedInteger('ukuran');
            $table->timestamps();

            $table->foreign('id_laporan')->references('id_laporan')->on('tb_laporan_bk')->cascadeOnDelete();
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::dropIfExists('tb_lampiran_laporan');
    }
};
