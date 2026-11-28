{{-- Daftar jadwal konsultasi milik siswa (filter, cari, urutkan). --}}
@php
    $filters = ['' => 'Semua'] + collect(\App\Enums\StatusKonsultasi::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
@endphp
<x-layouts.app title="Jadwal konsultasi" nav="schedule">
    <x-page-header title="Jadwal konsultasi" subtitle="Pantau setiap langkah ceritamu">
        <x-slot:actions>
            <a href="{{ route('results.index') }}" class="btn-secondary btn-sm"
                ><x-icon name="check-circle" class="size-4" />Hasil</a>
            <a href="{{ route('consultations.create') }}" class="btn-primary btn-sm"
                ><x-icon name="plus" class="size-4" />Ajukan</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Formulir cari & urutan --}}
    <form
        method="GET"
        action="{{ route('consultations.index') }}"
        class="card mb-4 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_11rem_auto] sm:items-end"
        role="search"
    >
        @if ($filter)
            <input type="hidden" name="status" value="{{ $filter->value }}" />
        @endif
        <div>
            <label class="label" for="q">Cari jadwal</label>
            <input
                id="q"
                name="q"
                type="search"
                class="input"
                value="{{ $search }}"
                placeholder="Topik atau nama Guru BK"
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
            @if ($search !== '' || $sort !== 'prioritas')
                <a
                    href="{{ route('consultations.index', array_filter(['status' => $filter?->value])) }}"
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
                href="{{ route('consultations.index', array_filter(['status' => $value, 'q' => $search, 'sort' => $sort !== 'prioritas' ? $sort : null])) }}"
                @if ($active) aria-current="true" @endif
                class="inline-flex min-h-9 shrink-0 items-center rounded-full border px-4 text-[13px] font-semibold transition {{ $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-line bg-white text-ink-600 hover:border-brand-300' }}"
            >{{ $label }}</a>
        @endforeach
    </nav>

    {{-- Daftar konsultasi --}}
    @forelse ($consultations as $item)
        @php($highlight = (int) session('highlight') === (int) $item->id_konsultasi)
        <article class="card card-pad mb-3.5 {{ $highlight ? 'ring-2 ring-brand-300' : '' }}">
            <div class="flex items-center justify-between gap-3">
                <x-badge :status="$item->status_konsultasi" :dot="true" />
                <span class="text-ink-500 flex items-center gap-1.5 text-xs font-medium"><x-icon :name="$item->metode->icon()" class="size-4" />{{ $item->metode->label() }}</span>
            </div>

            <h2 class="text-ink-900 mt-3 text-base leading-6 font-semibold">{{ $item->topik_konsultasi }}</h2>
            <p class="muted mt-1">
                {{ $item->guruBk?->nama_guru }}
                @if ($item->jadwal_konsultasi) ·{{ $item->jadwal_konsultasi->translatedFormat('D, j M Y') }}·{{ $item->rentangJam() }} @endif
            </p>

            <div class="mt-4">
                @switch ($item->status_konsultasi)
                    @case (\App\Enums\StatusKonsultasi::Berlangsung)
                        <a href="{{ route('consultations.show', $item) }}" class="btn-primary btn-block">
                            {{ $item->metode === \App\Enums\MetodeKonsultasi::Online ? 'Masuk ruang chat' : 'Buka percakapan' }}
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                        @break
                    @case (\App\Enums\StatusKonsultasi::Menunggu)
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-ink-500 flex items-center gap-1.5 text-[13px]">
                                <x-icon name="clock" class="size-4" />Menunggu konfirmasi guru
                            </p>
                            <div class="flex gap-2">
                                <a href="{{ route('consultations.show', $item) }}" class="btn-soft btn-sm">Buka chat</a>
                                <form
                                    method="POST"
                                    action="{{ route('consultations.cancel', $item) }}"
                                    data-confirm="Batalkan pengajuan konsultasi ini?"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-danger-soft btn-sm">Batalkan</button>
                                </form>
                            </div>
                        </div>
                        @break
                    @case (\App\Enums\StatusKonsultasi::Selesai)
                        <a
                            href="{{ route('consultations.result', $item) }}"
                            class="flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100"
                        >
                            Lihat hasil konsultasi <x-icon name="arrow-right" class="size-4" />
                        </a>
                        @break
                    @default
                        <p class="text-ink-500 flex items-center gap-1.5 text-[13px]">
                            <x-icon name="info" class="size-4" />Pengajuan ini dibatalkan. Kamu bisa mengajukan jadwal
                            baru kapan saja.
                        </p>
                @endswitch
            </div>
        </article>
    @empty
        @if ($search !== '')
            <x-empty-state
                icon="calendar"
                title="Jadwal tidak ditemukan"
                :text="'Tidak ada konsultasi yang cocok dengan “'.$search.'”. Coba kata kunci lain.'"
            />
        @else
            <x-empty-state
                icon="calendar"
                :title="$filter ? 'Tidak ada konsultasi '.strtolower($filter->label()) : 'Belum ada jadwal konsultasi'"
                text="Mulai dengan satu langkah kecil: ceritakan apa yang sedang kamu rasakan."
            >
                <a href="{{ route('consultations.create') }}" class="btn-primary"
                    ><x-icon name="plus" class="size-4" />Ajukan konsultasi</a>
            </x-empty-state>
        @endif
    @endforelse

    {{-- Navigasi halaman --}}
    <div class="mt-5">{{ $consultations->links() }}</div>
</x-layouts.app>
