{{-- Agenda tindak lanjut Guru BK (tab terlambat/terjadwal/terlaksana). --}}
@php
    $today = now()->startOfDay();
@endphp
<x-layouts.app title="Agenda tindak lanjut" nav="cases" wide>
    <x-page-header
        title="Agenda tindak lanjut"
        subtitle="Semua tindak lanjut dari kasus yang Anda tangani dalam satu tempat."
    >
        <x-slot:actions>
            <a
                href="{{ route('followups.agenda.export', request()->only(['tab', 'q', 'sort'])) }}"
                class="btn-secondary btn-sm"
            ><x-icon name="table" class="size-4" />Excel</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Tab: terlambat / terjadwal / terlaksana --}}
    <nav class="-mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" aria-label="Kelompok tindak lanjut">
        @foreach ($tabs as $value => $label)
            @php $active = $tab === $value; @endphp
            <a
                href="{{ route('followups.agenda', array_filter(['tab' => $value, 'q' => $search, 'sort' => $sort !== 'tanggal_terdekat' ? $sort : null])) }}"
                @if ($active) aria-current="true" @endif
                class="inline-flex min-h-9 shrink-0 items-center gap-2 rounded-full border px-4 text-[13px] font-semibold transition {{ $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-line bg-white text-ink-600 hover:border-brand-300' }}"
            >
                {{ $label }}
                <span class="rounded-full px-1.5 text-[11px] {{ $active ? 'bg-white/20' : ($value === 'terlambat' && $counts[$value] > 0 ? 'bg-rose-50 text-rose-700' : 'bg-surface') }}">{{ $counts[$value] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Formulir cari & urutan --}}
    <form
        method="GET"
        action="{{ route('followups.agenda') }}"
        class="card mb-4 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_11rem_auto] sm:items-end"
        role="search"
    >
        <input type="hidden" name="tab" value="{{ $tab }}" />
        <div>
            <label class="label" for="q">Cari</label>
            <input
                id="q"
                name="q"
                type="search"
                class="input"
                value="{{ $search }}"
                placeholder="Nama siswa, bentuk tindakan, atau kode laporan"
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
            @if ($search !== '' || $sort !== 'tanggal_terdekat')
                <a href="{{ route('followups.agenda', ['tab' => $tab]) }}" class="btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    {{-- Daftar tindak lanjut --}}
    <div class="space-y-3.5">
        @forelse ($followUps as $followUp)
            @php
                $report = $followUp->laporan;
                $done = $followUp->hasil_tindak_lanjut !== null;
                $late = ! $done && $followUp->tanggal_tindak_lanjut?->lt($today);
                $editing = old('_followup') === (string) $followUp->id_tindak_lanjut;
            @endphp
            <article class="card card-pad">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <x-avatar :name="$report?->siswa?->nama_siswa ?? '?'" size="sm" />
                        <div class="min-w-0">
                            <p class="text-ink-900 truncate text-[15px] font-semibold">
                                {{ $followUp->bentuk_tindakan }}
                            </p>
                            <p class="text-ink-500 truncate text-xs">
                                {{ $report?->siswa?->nama_siswa }} · {{ $report?->siswa?->rombel }} ·
                                <a
                                    href="{{ route('reports.followups.index', $report) }}"
                                    class="text-brand-700 font-semibold hover:underline"
                                >{{ $report?->kode() }}</a>
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-[13px] font-semibold {{ $late ? 'text-rose-700' : 'text-ink-600' }}">{{ $followUp->tanggal_tindak_lanjut?->translatedFormat('j M Y') ?? 'Belum bertanggal' }}</span>
                        <x-badge
                            :tone="$done ? 'success' : ($late ? 'danger' : 'warning')"
                            :label="$done ? 'Terlaksana' : ($late ? 'Terlambat' : 'Terjadwal')"
                            :dot="true"
                        />
                    </div>
                </div>

                @if ($done)
                    <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3">
                        <p class="text-xs font-semibold text-emerald-800">Hasil tindak lanjut</p>
                        <p class="mt-1 text-sm leading-6 whitespace-pre-line text-emerald-950">
                            {{ $followUp->hasil_tindak_lanjut }}
                        </p>
                    </div>
                @else
                    <details class="bg-surface mt-3 rounded-xl" @if ($editing) open @endif>
                        <summary class="text-brand-700 flex cursor-pointer list-none items-center justify-between px-3.5 py-2.5 text-[13px] font-semibold">
                            Catat hasil <x-icon name="chevron-down" class="size-4" />
                        </summary>
                        <form
                            method="POST"
                            action="{{ route('followups.agenda.update', $followUp) }}"
                            class="space-y-3 px-3.5 pb-3.5"
                            novalidate
                        >
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_followup" value="{{ $followUp->id_tindak_lanjut }}" />
                            <label for="hasil-{{ $followUp->id_tindak_lanjut }}" class="sr-only"
                                >Hasil tindak lanjut</label>
                            <textarea
                                id="hasil-{{ $followUp->id_tindak_lanjut }}"
                                name="hasil_tindak_lanjut"
                                rows="3"
                                required
                                maxlength="2000"
                                placeholder="Apa hasil dari tindakan ini?"
                                class="input"
                            >{{ $editing ? old('hasil_tindak_lanjut') : '' }}</textarea>
                            @if ($editing)
                                <x-field-error name="hasil_tindak_lanjut" />
                            @endif
                            <button type="submit" class="btn-primary btn-sm">Simpan hasil</button>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <x-empty-state
                :icon="$tab === 'terlambat' ? 'check-circle' : 'clock'"
                :title="$search !== '' ? 'Tidak ditemukan' : ($tab === 'terlambat' ? 'Tidak ada yang terlambat' : 'Belum ada tindak lanjut')"
                :text="$search !== '' ? 'Coba kata kunci lain.' : ($tab === 'terlambat' ? 'Semua tindak lanjut sudah tepat waktu. Kerja bagus!' : 'Tindak lanjut ditambahkan dari halaman linimasa setiap laporan.')"
            />
        @endforelse
    </div>

    {{-- Navigasi halaman --}}
    <div class="mt-5">{{ $followUps->links() }}</div>
</x-layouts.app>
