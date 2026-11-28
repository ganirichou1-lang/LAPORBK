<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Halaman notifikasi (ikon lonceng): daftar, buka, dan tandai semua dibaca.
 */
class NotificationController extends Controller
{
    /** Daftar notifikasi (semua atau yang belum dibaca). */
    public function index(Request $request): View
    {
        $onlyUnread = $request->query('filter') === 'belum-dibaca';
        $user = $request->user();

        return view('notifications.index', [
            'notifications' => ($onlyUnread ? $user->unreadNotifications() : $user->notifications())
                ->paginate(15)
                ->withQueryString(),
            'onlyUnread' => $onlyUnread,
            'unreadTotal' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Menandai notifikasi sudah dibaca lalu membuka halaman yang dirujuk. */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        $url = (string) ($item->data['url'] ?? '');

        // Hanya tautan internal (relatif) yang diikuti.
        return Str::startsWith($url, '/') && ! Str::startsWith($url, '//')
            ? redirect($url)
            : redirect()->route('notifications.index');
    }

    /** Menandai semua notifikasi sudah dibaca. */
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
