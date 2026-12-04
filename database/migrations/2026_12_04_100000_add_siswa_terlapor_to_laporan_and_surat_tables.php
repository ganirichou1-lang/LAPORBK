<?php

// Berkas 2026_12_04_100000_add_siswa_terlapor_to_laporan_and_surat_tables.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: siswa terlapor & siswa yang dipanggil orang tuanya.
 *
 * - tb_laporan_bk.nis_terlapor: siswa yang dilaporkan oleh siswa pelapor (opsional).
 *   Kolom nis tetap berarti siswa pelapor (aduan siswa) atau siswa terkait (laporan buatan Guru BK).
 * - tb_surat_panggilan.nis: siswa yang orang tuanya dipanggil. Tidak selalu siswa pelapor:
 *   bila siswa melaporkan siswa lain, yang dipanggil biasanya orang tua siswa terlapor.
 *   Surat lama diisi dengan nis laporannya agar datanya tetap sama seperti sebelumnya.
 */
return new class extends Migration
{
    /** Menjalankan migrasi (membuat/mengubah tabel). */
    public function up(): void
    {
        // Di SQLite, menambah foreign key membuat ulang tabel (trigger riwayat status ikut terhapus),
        // jadi foreign key (yang sekaligus membuat indeks) hanya dipasang di MySQL/MariaDB; SQLite cukup indeks.
        $withForeignKeys = DB::getDriverName() !== 'sqlite';

        Schema::table('tb_laporan_bk', function (Blueprint $table) use ($withForeignKeys) {
            $table->integer('nis_terlapor')->nullable();

            $withForeignKeys
                ? $table->foreign('nis_terlapor')->references('nis')->on('tb_siswa')
                : $table->index('nis_terlapor');
        });

        Schema::table('tb_surat_panggilan', function (Blueprint $table) use ($withForeignKeys) {
            $table->integer('nis')->nullable();

            $withForeignKeys
                ? $table->foreign('nis')->references('nis')->on('tb_siswa')
                : $table->index('nis');
        });

        DB::update(
            'UPDATE tb_surat_panggilan
             SET nis = (SELECT tb_laporan_bk.nis FROM tb_laporan_bk WHERE tb_laporan_bk.id_laporan = tb_surat_panggilan.id_laporan)
             WHERE nis IS NULL'
        );
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        $withForeignKeys = DB::getDriverName() !== 'sqlite';

        Schema::table('tb_surat_panggilan', function (Blueprint $table) use ($withForeignKeys) {
            $withForeignKeys ? $table->dropForeign(['nis']) : $table->dropIndex(['nis']);
            $table->dropColumn('nis');
        });

        Schema::table('tb_laporan_bk', function (Blueprint $table) use ($withForeignKeys) {
            $withForeignKeys ? $table->dropForeign(['nis_terlapor']) : $table->dropIndex(['nis_terlapor']);
            $table->dropColumn('nis_terlapor');
        });
    }
};
