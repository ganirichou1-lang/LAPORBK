<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Dasar semua notifikasi Ruang BK. Disimpan di tabel `notifications` (kanal database)
 * dan ditampilkan pada ikon lonceng serta halaman Notifikasi.
 */
/**
 * Mendefinisikan BkNotification beserta aturan dan perilakunya.
 */
abstract class BkNotification extends Notification
{
    /** Judul notifikasi yang tampil di lonceng. */
    abstract protected function title(): string;

    /** Isi singkat notifikasi. */
    abstract protected function message(): string;

    /** Tautan relatif yang dibuka saat notifikasi diklik. */
    abstract protected function url(): string;

    /** Ikon notifikasi. */
    protected function icon(): string
    {
        return 'bell';
    }

    /** Kunci unik opsional untuk mencegah notifikasi ganda (dipakai pengingat terjadwal). */
    protected function key(): ?string
    {
        return null;
    }

    /**
     * Notifikasi hanya disimpan di database (ditampilkan di lonceng notifikasi).
     *
     * @return list<string>
     */
    /**
     * Menjalankan proses via.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Data notifikasi yang disimpan ke tabel notifications.
     *
     * @return array{judul: string, pesan: string, url: string, ikon: string, kunci: ?string}
     */
    /**
     * Menjalankan proses to array.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'judul' => $this->title(),
            'pesan' => $this->message(),
            'url' => $this->url(),
            'ikon' => $this->icon(),
            'kunci' => $this->key(),
        ];
    }
}
