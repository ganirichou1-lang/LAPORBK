<?php
// Berkas 2026_11_17_100200_add_indexes_for_scheduling_and_chat.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: add indexes for scheduling and chat.
 */
return new class extends Migration
{
    /** Menjalankan migrasi (membuat/mengubah tabel). */
    public function up(): void
    {
        Schema::table('tb_konsultasi', function (Blueprint $table) {
            $table->index(['id_guru_bk', 'jadwal_konsultasi'], 'konsultasi_guru_jadwal_index');
            $table->index(['nis', 'status_konsultasi'], 'konsultasi_nis_status_index');
        });

        Schema::table('tb_pesan', function (Blueprint $table) {
            $table->index(['id_konsultasi', 'waktu_kirim'], 'pesan_konsultasi_waktu_index');
        });

        Schema::table('tb_laporan_bk', function (Blueprint $table) {
            $table->index(['id_guru_bk', 'status_kasus'], 'laporan_guru_status_index');
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::table('tb_laporan_bk', function (Blueprint $table) {
            $table->dropIndex('laporan_guru_status_index');
        });

        Schema::table('tb_pesan', function (Blueprint $table) {
            $table->dropIndex('pesan_konsultasi_waktu_index');
        });

        Schema::table('tb_konsultasi', function (Blueprint $table) {
            $table->dropIndex('konsultasi_guru_jadwal_index');
            $table->dropIndex('konsultasi_nis_status_index');
        });
    }
};
