<?php
// Berkas 2026_11_17_100100_create_password_reset_tokens_table.php mengelola bagian database/migrations.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi: membuat tabel password_reset_tokens.
 */
return new class extends Migration
{
    /** Menjalankan migrasi (membuat/mengubah tabel). */
    public function up(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    /** Membatalkan migrasi (mengembalikan seperti semula). */
    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
