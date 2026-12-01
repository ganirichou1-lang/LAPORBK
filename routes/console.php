<?php
// Berkas console.php mengelola bagian routes.

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat harian Ruang BK. Jalankan scheduler dengan cron `php artisan schedule:run` (atau `php artisan schedule:work` saat pengembangan).
Schedule::command('bk:kirim-pengingat')->dailyAt('06:30')->withoutOverlapping();

// Menandai offline Guru BK yang tidak membuka website lebih dari 2 menit.
Schedule::command('bk:perbarui-status-online')->everyMinute()->withoutOverlapping();
