<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: menambah tanggal evaluasi pada tabel tb_hasil_konsultasi.
 */
return new class extends Migration
{
    /** Menjalankan migrasi (membuat/mengubah tabel). */
    public function up(): void
    {
        Schema::table('tb_hasil_konsultasi', function (Blueprint $table) {
            $table->date('tanggal_evaluasi')->nullable()->after('tanggal_selesai');
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::table('tb_hasil_konsultasi', function (Blueprint $table) {
            $table->dropColumn('tanggal_evaluasi');
        });
    }
};
