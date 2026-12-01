{{-- Pembimbing Siswa: daftar siswa bimbingan per rombel (cari, filter rombel, hanya yang punya kasus aktif). --}}
<x-layouts.app title="Siswa bimbingan" nav="mentees" wide>
    <x-page-header
        title="Siswa bimbingan"
        :subtitle="'Rayon '.auth()->user()->pembimbing?->rayon.' · '.$total.' siswa ditampilkan'"
    />

    <form
        method="GET"
        action="{{ route('mentees.index') }}"
        class="card mb-5 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_10rem_auto] sm:items-end"
        role="search"
    >
        <div>
            <label class="label" for="q">Cari</label>
            <input id="q" name="q" type="search" class="input" value="{{ $search }}" placeholder="Nama atau NIS" />
        </div>
        <div>
            <label class="label" for="filter-rombel">Rombel</label>
            <select id="filter-rombel" name="rombel" class="input">
                <option value="">Semua</option>
                @foreach ($rombels as $item)
                    <option value="{{ $item }}" @selected($rombel === $item)>{{ $item }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary" data-keep-enabled>Terapkan</button>
            @if ($search !== '' || $rombel !== '' || $onlyActive)
                <a href="{{ route('mentees.index') }}" class="btn-secondary">Reset</a>
            @endif
        </div>
        <label class="text-ink-700 flex items-center gap-2 text-[13px] sm:col-span-3">
            <input type="checkbox" name="kasus" value="aktif" @checked($onlyActive) class="accent-brand-600 size-4" />
            Hanya siswa yang laporannya masih ditangani Guru BK
        </label>
    </form>

    @forelse ($groups as $groupRombel => $students)
        <section class="card mb-4 overflow-hidden" aria-labelledby="rombel-{{ $loop->index }}">
            <div class="border-line/80 bg-surface/60 flex items-center justify-between border-b px-4 py-3 sm:px-5">
                <h2 id="rombel-{{ $loop->index }}" class="section-title">{{ $groupRombel }}</h2>
                <span class="text-ink-500 text-xs font-semibold">{{ $students->count() }} siswa</span>
            </div>
            @foreach ($students as $student)
                <a
                    href="{{ route('mentees.show', $student) }}"
                    class="border-line/60 hover:bg-surface flex items-center gap-3 border-b px-4 py-3.5 transition last:border-b-0 sm:px-5"
                >
                    <x-avatar :name="$student->nama_siswa" size="sm" />
                    <div class="min-w-0 flex-1">
                        <p class="text-ink-900 truncate text-sm font-semibold">{{ $student->nama_siswa }}</p>
                        <p class="text-ink-500 text-xs">
                            NIS {{ $student->nis }} · {{ $student->laporan_count }} laporan · {{ $student->konsultasi_count }} konsultasi
                            @if ($student->catatan_pembimbing_max_tanggal_catatan)
                                · catatan terakhir {{ \Illuminate\Support\Carbon::parse($student->catatan_pembimbing_max_tanggal_catatan)->translatedFormat('j M Y') }}
                            @endif
                        </p>
                    </div>
                    @if ($student->laporan_aktif_count > 0)
                        <x-badge tone="warning" :label="$student->laporan_aktif_count.' aktif'" />
                    @endif
                    <x-icon name="chevron-right" class="text-ink-300 size-4 shrink-0" />
                </a>
            @endforeach
        </section>
    @empty
        <x-empty-state
            icon="users"
            :title="$search !== '' || $rombel !== '' || $onlyActive ? 'Siswa tidak ditemukan' : 'Belum ada siswa bimbingan'"
            :text="$search !== '' || $rombel !== '' || $onlyActive ? 'Coba kata kunci atau filter lain.' : 'Guru BK menetapkan siswa ke rayon Anda melalui Master Siswa.'"
        />
    @endforelse
</x-layouts.app>
