{{-- Komponen <x-avatar>: lingkaran inisial nama. --}}
@props(['name' => '', 'size' => 'md'])
@php
    $initials = \Illuminate\Support\Str::of($name)->trim()->explode(' ')->filter()->take(2)
        ->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))->implode('');

    $sizeClass = match ($size) {
        'sm' => 'size-9 text-xs',
        'lg' => 'size-14 text-lg',
        'xl' => 'size-20 text-2xl',
        default => 'size-11 text-sm',
    };
@endphp
<span {{ $attributes->class(['avatar', $sizeClass]) }} aria-hidden="true">{{ $initials ?: '?' }}</span>
