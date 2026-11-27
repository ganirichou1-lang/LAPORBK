{{-- Komponen <x-badge>: lencana status berwarna (menerima enum Badgeable). --}}
@props(['status' => null, 'tone' => 'neutral', 'label' => null, 'dot' => false])
@php
    if ($status instanceof \App\Contracts\Badgeable) {
        $tone = $status->tone();
        $label ??= $status->label();
    }

    $toneClass = match ($tone) {
        'success' => 'badge-success',
        'warning' => 'badge-warning',
        'info' => 'badge-info',
        'danger' => 'badge-danger',
        default => 'badge-neutral',
    };
@endphp
<span {{ $attributes->class(['badge', $toneClass, 'badge-dot' => $dot]) }}>{{ $label ?? $slot }}</span>
