{{-- Komponen <x-empty-state>: tampilan saat daftar masih kosong. --}}
@props(['icon' => 'info', 'title', 'text' => null])
<div {{ $attributes->class(['card flex flex-col items-center px-6 py-12 text-center']) }}>
    <span class="grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-50 to-sage-100 text-brand-600 ring-8 ring-brand-50/60"><x-icon :name="$icon" class="size-6" /></span>
    <h3 class="mt-5 text-base font-bold text-ink-900">{{ $title }}</h3>
    @if ($text)
        <p class="muted mt-1.5 max-w-sm text-sm leading-6">{{ $text }}</p>
    @endif
    @if (trim((string) $slot) !== '')
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
