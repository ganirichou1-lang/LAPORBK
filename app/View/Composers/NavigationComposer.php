<?php

namespace App\View\Composers;

use App\Services\InboxService;
use Illuminate\View\View;

/**
 * Menyuplai item navigasi (bilah bawah di ponsel, sidebar di desktop) sesuai peran pengguna.
 */
class NavigationComposer
{
    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly InboxService $inbox) {}

    /** Mengirim daftar menu & jumlah pesan belum dibaca ke layout. */
    public function compose(View $view): void
    {
        $user = auth()->user();

        if (! $user) {
            $view->with(['navItems' => [], 'unreadCount' => 0, 'notificationCount' => 0]);

            return;
        }

        $items = $user->isGuruBk()
            ? [
                ['key' => 'home', 'label' => 'Ringkasan', 'icon' => 'home', 'href' => route('dashboard')],
                ['key' => 'cases', 'label' => 'Laporan', 'icon' => 'folder', 'href' => route('reports.index')],
                ['key' => 'schedule', 'label' => 'Jadwal', 'icon' => 'calendar', 'href' => route('consultations.index')],
                ['key' => 'messages', 'label' => 'Pesan', 'icon' => 'message', 'href' => route('messages.index')],
                ['key' => 'master', 'label' => 'Master', 'icon' => 'folder', 'href' => route('categories.index')],
                ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user', 'href' => route('profile.show')],
            ]
            : [
                ['key' => 'home', 'label' => 'Beranda', 'icon' => 'home', 'href' => route('dashboard')],
                ['key' => 'schedule', 'label' => 'Jadwal', 'icon' => 'calendar', 'href' => route('consultations.index')],
                ['key' => 'messages', 'label' => 'Pesan', 'icon' => 'message', 'href' => route('messages.index')],
                ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user', 'href' => route('profile.show')],
            ];

        $linked = $user->isGuruBk() ? $user->guruBk !== null : $user->siswa !== null;

        $view->with([
            'navItems' => $items,
            'unreadCount' => $linked ? $this->inbox->unreadCount($user) : 0,
            'notificationCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
