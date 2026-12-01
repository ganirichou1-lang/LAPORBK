<?php

namespace App\Policies;

use App\Models\Rujukan;
use App\Models\User;

/**
 * Aturan hak akses surat panggilan titipan (rujukan): hanya Pembimbing Siswa penerimanya.
 */
class RujukanPolicy
{
    /** Pembimbing Siswa penerima boleh melihat dan mengunduh surat. */
    public function view(User $user, Rujukan $referral): bool
    {
        return $user->isPembimbing()
            && $user->pembimbing !== null
            && (int) $referral->id_pembimbing === (int) $user->pembimbing->id_pembimbing;
    }

    /** Pembimbing Siswa penerima boleh mengonfirmasi diterima / diserahkan. */
    public function update(User $user, Rujukan $referral): bool
    {
        return $this->view($user, $referral);
    }
}
