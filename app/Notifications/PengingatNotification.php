<?php

namespace App\Notifications;

/**
 * Pengingat terjadwal (perintah `bk:kirim-pengingat`): sesi konsultasi besok dan tindak lanjut yang jatuh tempo.
 * Kunci unik mencegah pengingat yang sama terkirim dua kali.
 */
/**
 * Mendefinisikan PengingatNotification beserta aturan dan perilakunya.
 */
class PengingatNotification extends BkNotification
{
    /** Isi pengingat ditentukan oleh ReminderService. */
    public function __construct(
        public string $reminderTitle,
        public string $reminderMessage,
        public string $reminderUrl,
        public string $reminderKey,
        public string $reminderIcon = 'clock',
    ) {}

    /** Judul notifikasi yang tampil di lonceng. */
    protected function title(): string
    {
        return $this->reminderTitle;
    }

    /** Isi singkat notifikasi. */
    protected function message(): string
    {
        return $this->reminderMessage;
    }

    /** Halaman yang dibuka saat notifikasi diklik. */
    protected function url(): string
    {
        return $this->reminderUrl;
    }

    /** Ikon notifikasi. */
    protected function icon(): string
    {
        return $this->reminderIcon;
    }

    /** Kunci unik agar pengingat tidak terkirim dua kali. */
    protected function key(): ?string
    {
        return $this->reminderKey;
    }
}
