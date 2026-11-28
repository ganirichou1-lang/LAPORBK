{{-- Komponen <x-page-header>: judul halaman, subjudul, tombol kembali, dan aksi. --}}
@props(['title', 'subtitle' => null, 'back' => null])
<header class="mb-6 flex items-start gap-3">
    @if ($back)
        <a href="{{ $back }}" class="icon-btn mt-0.5" aria-label="Kembali"><x-icon name="arrow-left" /></a>
    @endif
    <div class="min-w-0 flex-1">
        <h1 class="text-ink-900 text-2xl leading-8 font-extrabold tracking-tight">{{ $title }}</h1>
        @if ($subtitle)
            <p class="muted mt-1 text-sm">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
    @endisset
</header>
