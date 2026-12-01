<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

/**
 * Perintah artisan `bk:kirim-pengingat`: mengirim notifikasi pengingat harian (dijadwalkan pukul 06.30).
 */
class SendBkReminders extends Command
{
    /**
     * @var string
     */
    protected $signature = 'bk:kirim-pengingat';

    /**
     * @var string
     */
    protected $description = 'Mengirim notifikasi pengingat: sesi konsultasi besok, tindak lanjut jatuh tempo/terlambat, evaluasi besok, dan surat panggilan yang belum diserahkan Pembimbing Siswa';

    /** Isi perintah artisan. */
    public function handle(ReminderService $reminders): int
    {
        $sent = $reminders->sendAll();

        $this->table(
            ['Jenis pengingat', 'Terkirim'],
            [
                ['Sesi konsultasi besok', $sent['konsultasi']],
                ['Tindak lanjut besok', $sent['tindak_lanjut']],
                ['Ringkasan tindak lanjut terlambat', $sent['terlambat']],
                ['Evaluasi konsultasi besok', $sent['evaluasi']],
                ['Surat panggilan besok belum diserahkan (Pembimbing Siswa)', $sent['rujukan']],
            ],
        );

        $this->info('Total '.array_sum($sent).' pengingat terkirim.');

        return self::SUCCESS;
    }
}
