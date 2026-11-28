<?php

namespace App\Console\Commands;

use App\Services\PresenceService;
use Illuminate\Console\Command;

/**
 * Menandai offline Guru BK yang sudah tidak membuka website (dijalankan scheduler setiap menit).
 */
class RefreshTeacherPresence extends Command
{
    /**
     * @var string
     */
    protected $signature = 'bk:perbarui-status-online';

    /**
     * @var string
     */
    protected $description = 'Menandai offline Guru BK yang tidak aktif di website lebih dari 2 menit';

    /** Isi perintah artisan. */
    public function handle(PresenceService $presence): int
    {
        $this->info($presence->expireInactive().' Guru BK ditandai offline.');

        return self::SUCCESS;
    }
}
