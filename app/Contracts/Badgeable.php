<?php

namespace App\Contracts;

/**
 * Kontrak untuk nilai (enum) yang dapat ditampilkan sebagai lencana status di UI.
 */
interface Badgeable
{
    /** Teks yang tampil pada lencana. */
    public function label(): string;

    /** Nada warna: success | warning | info | neutral | danger. */
    public function tone(): string;
}
