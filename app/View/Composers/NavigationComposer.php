<?php

namespace App\View\Composers;

use App\Enums\StatusKonsultasi;
use App\Enums\StatusRujukan;
use App\Models\Konsultasi;
use App\Models\Rujukan;
use App\Models\User;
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

        $items = match (true) {
            $user->isGuruBk() => [
                ['key' => 'home', 'label' => 'Ringkasan', 'icon' => 'home', 'href' => route('dashboard')],
                ['key' => 'cases', 'label' => 'Laporan', 'icon' => 'folder', 'href' => route('reports.index')],
                ['key' => 'schedule', 'label' => 'Jadwal', 'icon' => 'calendar', 'href' => route('consultations.index')],
                [
                    'key' => 'requests', 'label' => 'Pengajuan', 'icon' => 'inbox', 'href' => route('consultations.requests'),
                    'count' => $this->pendingConsultations($user),
                ],
                ['key' => 'messages', 'label' => 'Pesan', 'icon' => 'message', 'href' => route('messages.index')],
                ['key' => 'master', 'label' => 'Master', 'icon' => 'folder', 'href' => route('categories.index')],
            ],
            $user->isPembimbing() => [
                ['key' => 'home', 'label' => 'Beranda', 'icon' => 'home', 'href' => route('dashboard')],
                ['key' => 'mentees', 'label' => 'Siswa', 'icon' => 'users', 'href' => route('mentees.index')],
                [
                    'key' => 'referrals', 'label' => 'Surat', 'icon' => 'mail', 'href' => route('referrals.index'),
                    'count' => $this->pendingReferrals($user),
                ],
            ],
            default => [
                ['key' => 'home', 'label' => 'Beranda', 'icon' => 'home', 'href' => route('dashboard')],
                ['key' => 'schedule', 'label' => 'Jadwal', 'icon' => 'calendar', 'href' => route('consultations.index')],
                ['key' => 'messages', 'label' => 'Pesan', 'icon' => 'message', 'href' => route('messages.index')],
            ],
        };

        // Pesan (chat konsultasi) hanya ada untuk siswa & Guru BK.
        $hasInbox = ! $user->isPembimbing() && $user->hasLinkedProfile();

        $view->with([
            'navItems' => $items,
            'unreadCount' => $hasInbox ? $this->inbox->unreadCount($user) : 0,
            'notificationCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Jumlah pengajuan konsultasi yang menunggu ditinjau Guru BK (lencana menu "Pengajuan"). */
    private function pendingConsultations(User $user): int
    {
        $teacherId = $user->guruBk?->id_guru_bk;

        return $teacherId === null ? 0 : Konsultasi::query()
            ->untukGuru($teacherId)
            ->berstatus(StatusKonsultasi::Menunggu)
            ->count();
    }

    /** Jumlah surat panggilan yang masih menunggu dikonfirmasi Pembimbing Siswa (lencana menu "Surat"). */
    private function pendingReferrals(User $user): int
    {
        $mentorId = $user->pembimbing?->id_pembimbing;

        return $mentorId === null ? 0 : Rujukan::query()
            ->untukPembimbing($mentorId)
            ->berstatus(StatusRujukan::Menunggu)
            ->count();
    }
}
