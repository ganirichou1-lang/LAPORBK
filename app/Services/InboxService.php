<?php

namespace App\Services;

use App\Models\Konsultasi;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Daftar percakapan (tab "Pesan") untuk siswa maupun Guru BK.
 */
class InboxService
{
    /**
     * Daftar percakapan pengguna beserta pesan terakhir dan jumlah pesan belum dibaca.
     *
     * @return Collection<int, Konsultasi>
     */
    /**
     * Menjalankan proses threads for.
     */
    public function threadsFor(User $user): Collection
    {
        $otherParty = $user->isSiswa() ? 'guru_bk' : 'siswa';

        $query = Konsultasi::query()
            ->with(['siswa', 'guruBk', 'pesanTerakhir'])
            ->withCount(['pesan as unread_count' => fn ($q) => $q
                ->where('pengirim', $otherParty)
                ->where(fn ($w) => $w->where('is_read', false)->orWhereNull('is_read'))])
            ->has('pesan');

        $user->isSiswa()
            ? $query->milikSiswa($user->siswa?->nis)
            : $query->untukGuru($user->guruBk?->id_guru_bk);

        return $query->get()
            ->sortByDesc(fn (Konsultasi $c) => $c->pesanTerakhir?->waktu_kirim?->timestamp ?? 0)
            ->values();
    }

    /** Jumlah percakapan yang punya pesan belum dibaca. */
    public function unreadCount(User $user): int
    {
        $otherParty = $user->isSiswa() ? 'guru_bk' : 'siswa';

        $query = Konsultasi::query()->whereHas('pesan', fn ($q) => $q
            ->where('pengirim', $otherParty)
            ->where(fn ($w) => $w->where('is_read', false)->orWhereNull('is_read')));

        $user->isSiswa()
            ? $query->milikSiswa($user->siswa?->nis)
            : $query->untukGuru($user->guruBk?->id_guru_bk);

        return $query->count();
    }
}
