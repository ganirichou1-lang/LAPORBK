{{-- Daftar laporan (filter status, cari, urutkan, ekspor). --}}
@php
    $isStudent = auth()->user()->isSiswa();
    $filters = ['' => 'Semua'] + collect(\App\Enums\StatusKasus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
@endphp
<x-layouts.app
    :title="$isStudent ? 'Laporan saya' : 'Laporan dan aduan'"
    :nav="$isStudent ? 'home' : 'cases'"
    :wide="! $isStudent"
>
    <x-page-header
        :title="$isStudent ? 'Laporan saya' : 'Laporan dan aduan'"
        :subtitle="$isStudent ? 'Aduanmu dan laporan Guru BK yang terkait denganmu' : 'Aduan dari siswa dan laporan yang dibuat Guru BK'"
        :back="$isStudent ? route('dashboard') : null"
    >
        @if ($isStudent)
            <x-slot:actions>
                <a href="{{ route('reports.create') }}" class="btn-primary btn-sm"
                    ><x-icon name="plus" class="size-4" />Buat laporan</a>
            </x-slot:actions>
        @else
            <x-slot:actions>
                <a href="{{ route('reports.create') }}" class="btn-primary btn-sm"
                    ><x-icon name="plus" class="size-4" />Buat laporan</a>
                <a href="{{ route('followups.agenda') }}" class="btn-secondary btn-sm">Agenda tindak lanjut</a>
                <a href="{{ route('categories.index') }}" class="btn-secondary btn-sm">Master kategori</a>
                <a href="{{ route('reports.export.excel') }}" class="btn-secondary btn-sm">Excel</a>
                <a href="{{ route('reports.export.pdf') }}" class="btn-secondary btn-sm">PDF</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    {{-- Formulir cari & urutan --}}
    <form
        method="GET"
        action="{{ route('reports.index') }}"
        class="card mb-4 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end"
        role="search"
    >
        @if ($filter)
            <input type="hidden" name="status" value="{{ $filter->value }}" />
        @endif
        <div>
            <label class="label" for="q">Cari laporan</label>
            <input
                id="q"
                name="q"
                type="search"
                class="input"
                value="{{ $search }}"
                placeholder="{{ $isStudent ? 'Isi laporan, Guru BK, kategori, atau kode laporan' : 'Nama siswa, isi laporan, kategori, atau kode laporan' }}"
            />
        </div>
        <div>
            <label class="label" for="sort">Urutkan</label>
            <select id="sort" name="sort" class="input">
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary" data-keep-enabled>Terapkan</button>
            @if ($search !== '' || $sort !== 'terbaru')
                <a
                    href="{{ route('reports.index', array_filter(['status' => $filter?->value])) }}"
                    class="btn-secondary"
                >Reset</a>
            @endif
        </div>
    </form>

    {{-- Filter status --}}
    <nav class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" aria-label="Saring status">
        @foreach ($filters as $value => $label)
            @php($active = ($filter?->value ?? '') === (string) $value)
            <a
                href="{{ route('reports.index', array_filter(['status' => $value, 'q' => $search, 'sort' => $sort !== 'terbaru' ? $sort : null])) }}"
                @if ($active) aria-current="true" @endif
                class="inline-flex min-h-9 shrink-0 items-center rounded-full border px-4 text-[13px] font-semibold transition {{ $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-line bg-white text-ink-600 hover:border-brand-300' }}"
            >{{ $label }}</a>
        @endforeach
    </nav>

    {{-- Daftar laporan --}}
    <div class="grid gap-3.5 {{ $isStudent ? '' : 'lg:grid-cols-2' }}">
        @forelse ($reports as $report)
            <a href="{{ route('reports.show', $report) }}" class="card card-pad card-link block">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <x-avatar
                            :name="($isStudent ? $report->guruBk?->nama_guru : $report->siswa?->nama_siswa) ?? '?'"
                            size="sm"
                        />
                        <div class="min-w-0">
                            <p class="text-ink-900 truncate text-[15px] font-semibold">
                                {{ $isStudent ? ($report->sumber_laporan === \App\Enums\SumberLaporan::GuruBk ? 'Dari Guru BK · '.$report->guruBk?->nama_guru : 'Untuk '.$report->guruBk?->nama_guru) : $report->siswa?->nama_siswa }}
                            </p>
                            <p class="text-ink-500 text-xs">
                                {{ $report->kode() }} · {{ $report->sumber_laporan->label() }} · {{ $report->tanggal_laporan?->translatedFormat('j M Y') }}
                            </p>
                        </div>
                    </div>
                    <x-badge :status="$report->status_kasus" />
                </div>
                <p class="text-ink-700 mt-3 line-clamp-2 text-sm leading-6">{{ $report->isi_laporan }}</p>
                @if ($report->detail->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($report->detail->pluck('kategori.nama_kategori')->filter()->unique() as $category)
                            <span class="bg-surface text-ink-600 rounded-full px-2.5 py-0.5 text-[11px] font-semibold">{{ $category }}</span>
                        @endforeach
                    </div>
                @endif
            </a>
        @empty
            <div class="lg:col-span-2">
                @if ($search !== '')
                    <x-empty-state
                        icon="folder"
                        title="Laporan tidak ditemukan"
                        :text="'Tidak ada laporan yang cocok dengan “'.$search.'”. Coba kata kunci lain.'"
                    />
                @else
                    <x-empty-state
                        icon="folder"
                        :title="$isStudent ? 'Belum ada laporan' : 'Belum ada laporan atau aduan'"
                        :text="$isStudent ? 'Aduanmu dan laporan yang dibuat Guru BK untukmu akan muncul di sini.' : 'Aduan dari siswa dan laporan yang Anda buat akan muncul di sini.'"
                    >
                        @if ($isStudent)
                            <a href="{{ route('reports.create') }}" class="btn-primary"
                                ><x-icon name="plus" class="size-4" />Buat laporan</a>
                        @endif
                    </x-empty-state>
                @endif
            </div>
        @endforelse
    </div>

    {{-- Navigasi halaman --}}
    <div class="mt-5">{{ $reports->links() }}</div>
</x-layouts.app>
