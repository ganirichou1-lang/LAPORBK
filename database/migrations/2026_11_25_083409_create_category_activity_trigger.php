<?php
// Berkas 2026_11_25_083409_create_category_activity_trigger.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: create category activity trigger.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_activity_log')) {
            Schema::create('tb_activity_log', function (Blueprint $table) {
                $table->id();
                $table->string('table_name', 100);
                $table->string('record_id', 100);
                $table->string('action', 20);
                $table->text('old_value')->nullable();
                $table->text('new_value')->nullable();
                $table->timestamps();
            });
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_laporan_status_activity');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tindak_lanjut_update_status');

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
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

            return;
        }

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_tindak_lanjut_update_status
AFTER INSERT ON tb_tindak_lanjut
FOR EACH ROW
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
FOR EACH ROW
BEGIN
    INSERT INTO tb_activity_log (
        table_name, record_id, action, old_value, new_value, created_at, updated_at
    ) VALUES (
        'tb_laporan_bk', CAST(NEW.id_laporan AS CHAR), 'UPDATE',
        OLD.status_kasus, NEW.status_kasus, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
    );
END
SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_laporan_status_activity');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tindak_lanjut_update_status');
        Schema::dropIfExists('tb_activity_log');
    }
};
