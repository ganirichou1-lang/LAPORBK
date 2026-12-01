{{-- Tab navigasi data master (Kategori, Siswa, Guru BK, Pembimbing Siswa). --}}
@php
    $masterTabs = [
        ['route' => 'categories.index', 'pattern' => 'categories.*', 'label' => 'Kategori masalah', 'icon' => 'tag'],
        ['route' => 'students.index', 'pattern' => 'students.*', 'label' => 'Siswa', 'icon' => 'users'],
        ['route' => 'teachers.index', 'pattern' => 'teachers.*', 'label' => 'Guru BK', 'icon' => 'user'],
        ['route' => 'mentors.index', 'pattern' => 'mentors.*', 'label' => 'Pembimbing Siswa', 'icon' => 'shield'],
    ];
@endphp
<nav class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" aria-label="Menu data master">
    @foreach ($masterTabs as $tab)
        @php($active = request()->routeIs($tab['pattern']))
        <a
            href="{{ route($tab['route']) }}"
            @if ($active) aria-current="page" @endif
            class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border px-4 text-[13px] font-semibold transition {{ $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-line bg-white text-ink-600 hover:border-brand-300' }}"
        >
            <x-icon :name="$tab['icon']" class="size-4" />{{ $tab['label'] }}
        </a>
    @endforeach
</nav>
