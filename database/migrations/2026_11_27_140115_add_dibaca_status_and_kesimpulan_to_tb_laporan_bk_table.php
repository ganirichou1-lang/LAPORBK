<?php
// Berkas 2026_11_27_140115_add_dibaca_status_and_kesimpulan_to_tb_laporan_bk_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: menambah dibaca status & kesimpulan pada tabel tb_laporan_bk.
 */
return new class extends Migration
{
    /**
     * Menambah status "dibaca" (laporan siswa sudah dibuka Guru BK) serta kesimpulan & tanggal selesai laporan.
     */
    public function up(): void
    {
        $this->setStatuses(['baru', 'dibaca', 'diproses', 'selesai']);

        Schema::table('tb_laporan_bk', function (Blueprint $table) {
            $table->text('kesimpulan_laporan')->nullable();
            $table->dateTime('tanggal_selesai')->nullable();
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        DB::table('tb_laporan_bk')->where('status_kasus', 'dibaca')->update(['status_kasus' => 'baru']);

        Schema::table('tb_laporan_bk', function (Blueprint $table) {
            $table->dropColumn(['kesimpulan_laporan', 'tanggal_selesai']);
        });

        $this->setStatuses(['baru', 'diproses', 'selesai']);
    }

    /**
     * Mengubah daftar nilai ENUM status_kasus (MySQL/MariaDB langsung diubah; SQLite lewat pembuatan ulang tabel).
     *
     * @param  list<string>  $statuses
     */
    /**
     * Menjalankan proses set statuses.
     */
    private function setStatuses(array $statuses): void
    {
        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            $list = implode(', ', array_map(fn (string $status) => "'{$status}'", $statuses));
            DB::statement("ALTER TABLE tb_laporan_bk MODIFY status_kasus ENUM({$list}) NULL");

            return;
        }

        $isSqlite = DB::getDriverName() === 'sqlite';

        if ($isSqlite) {
            // SQLite membangun ulang tabel saat kolom diubah; trigger yang menyentuh tabel ini dilepas dulu lalu dipasang ulang.
            DB::unprepared('DROP TRIGGER IF EXISTS trg_laporan_status_activity');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_tindak_lanjut_update_status');
        }

        Schema::table('tb_laporan_bk', function (Blueprint $table) use ($statuses) {
            $table->enum('status_kasus', $statuses)->nullable()->change();
        });

        if ($isSqlite) {
            DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_tindak_lanjut_update_status
AFTER INSERT ON tb_tindak_lanjut
BEGIN
    UPDATE tb_laporan_bk
    SET status_kasus = 'diproses'
    WHERE id_laporan = NEW.id_laporan
      AND status_kasus = 'baru';
END
SQL);
            DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_laporan_status_activity
AFTER UPDATE ON tb_laporan_bk
BEGIN
    INSERT INTO tb_activity_log (
        table_name, record_id, action, old_value, new_value, created_at, updated_at
    ) VALUES (
        'tb_laporan_bk', CAST(NEW.id_laporan AS TEXT), 'UPDATE',
        OLD.status_kasus, NEW.status_kasus, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
    );
END
SQL);
        }
    }
};
