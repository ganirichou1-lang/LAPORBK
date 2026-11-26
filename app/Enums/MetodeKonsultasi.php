<?php

namespace App\Enums;

enum MetodeKonsultasi: string
{
    case Online = 'online';
    case TatapMuka = 'tatap_muka';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::TatapMuka => 'Tatap muka',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Online => 'video',
            self::TatapMuka => 'pin',
        };
    }
}
