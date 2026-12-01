<?php
// Berkas 2026_11_27_153121_create_tb_jadwal_blokir_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_jadwal_blokir.
 */
return new class extends Migration
{
    /**
     * Waktu ketika Guru BK tidak menerima konsultasi (cuti, rapat, dinas luar).
     * Jam kosong berarti seharian penuh.
     */
    public function up(): void
    {
        Schema::create('tb_jadwal_blokir', function (Blueprint $table) {
            $table->increments('id_blokir');
            $table->unsignedInteger('id_guru_bk');
            $table->date('tanggal');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('alasan', 150);
            $table->timestamps();

            $table->foreign('id_guru_bk')->references('id_guru_bk')->on('tb_guru_bk')->cascadeOnDelete();
            $table->index(['id_guru_bk', 'tanggal']);
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::dropIfExists('tb_jadwal_blokir');
    }
};
