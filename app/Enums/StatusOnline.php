<?php

namespace App\Enums;

use App\Contracts\Badgeable;

/**
 * Status kehadiran Guru BK (online/offline). Nilainya diatur otomatis oleh PresenceService.
 */
enum StatusOnline: string implements Badgeable
{
    case Online = 'online';
    case Offline = 'offline';

    /** Teks yang ditampilkan ke pengguna. */
    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Offline => 'Offline',
        };
    }

    /** Warna lencana (badge) untuk status ini. */
    public function tone(): string
    {
        return match ($this) {
            self::Online => 'success',
            self::Offline => 'neutral',
        };
    }
}
