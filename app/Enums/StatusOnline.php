<?php

namespace App\Enums;

use App\Contracts\Badgeable;

enum StatusOnline: string implements Badgeable
{
    case Online = 'online';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Offline => 'Offline',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Online => 'success',
            self::Offline => 'neutral',
        };
    }
}
