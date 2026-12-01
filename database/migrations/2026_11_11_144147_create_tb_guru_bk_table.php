<?php
// Berkas 2026_11_11_144147_create_tb_guru_bk_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel tb_guru_bk.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tb_guru_bk', function (Blueprint $table) {
            $table->increments('id_guru_bk');
            $table->string('nama_guru', 100);
            $table->enum('status_online', ['online', 'offline'])->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_guru_bk');
    }
};
