{{-- Komponen <x-logo>: logo SMK Wikrama + nama Ruang BK. --}}
@props(['href' => null, 'size' => 'md'])
@php
    $href ??= auth()->check() ? route('dashboard') : route('welcome');
    $box = $size === 'lg' ? 'size-14' : 'size-11';
@endphp
<a
    href="{{ $href }}"
    {{ $attributes->class(['group inline-flex items-center gap-3']) }}
    aria-label="Ruang BK SMK Wikrama Bogor"
>
    <span class="{{ $box }} grid shrink-0 place-items-center rounded-2xl border border-line/80 bg-white p-1.5 shadow-soft transition-transform duration-300 ease-soft group-hover:scale-105">
        <img
            src="{{ asset('images/smk-wikrama-logo.png') }}"
            alt="Logo SMK Wikrama Bogor"
            class="size-full object-contain"
        />
    </span>
    <span class="leading-tight">
        <span class="text-ink-900 block text-[17px] font-extrabold tracking-tight">Ruang BK</span>
        <span class="text-ink-500 block text-xs font-medium">SMK Wikrama Bogor</span>
    </span>
</a>
