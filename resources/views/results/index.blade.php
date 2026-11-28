{{-- Rekap hasil konsultasi (cari, filter evaluasi, urutkan, ekspor PDF). --}}
@php
    $isTeacher = auth()->user()->isGuruBk();
    $today = now()->startOfDay();
    $filtered = $search !== '' || $evaluasi !== '' || $sort !== 'selesai_terbaru';
@endphp
<x-layouts.app title="Rekap hasil konsultasi" nav="schedule" wide>
    <x-page-header
        title="Rekap hasil konsultasi"
        :subtitle="$isTeacher ? 'Semua hasil sesi yang Anda tangani, lengkap dengan jadwal evaluasinya.' : 'Semua catatan dan saran dari sesi konsultasimu.'"
        :back="route('consultations.index')"
    >
        @if ($isTeacher)
            <x-slot:actions>
                <a
                    href="{{ route('results.export.pdf', request()->only(['q', 'evaluasi', 'sort'])) }}"
                    class="btn-secondary btn-sm"
                ><x-icon name="download" class="size-4" />PDF</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    {{-- Peringatan evaluasi yang sudah lewat --}}
    @if ($overdueCount > 0)
        <div class="alert alert-warning mb-4" role="status">
            <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
            <p>
                {{ $overdueCount }} hasil konsultasi sudah melewati jadwal evaluasi.
                @if ($evaluasi !== 'terlewat')
                    <a href="{{ route('results.index', ['evaluasi' => 'terlewat']) }}" class="font-semibold underline"
                        >Lihat</a>
                @endif
            </p>
        </div>
    @endif

    {{-- Formulir cari, filter evaluasi, dan urutan --}}
    <form
        method="GET"
        action="{{ route('results.index') }}"
        class="card mb-4 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_11rem_11rem_auto] sm:items-end"
        role="search"
    >
        <div>
            <label class="label" for="q">Cari</label>
            <input
                id="q"
                name="q"
                type="search"
                class="input"
                value="{{ $search }}"
                placeholder="{{ $isTeacher ? 'Topik, nama siswa, atau isi rangkuman' : 'Topik, Guru BK, atau isi rangkuman' }}"
            />
        </div>
        <div>
            <label class="label" for="evaluasi">Evaluasi</label>
            <select id="evaluasi" name="evaluasi" class="input">
                @foreach ($evaluationFilters as $value => $label)
                    <option value="{{ $value }}" @selected($evaluasi === $value)>{{ $label }}</option>
                @endforeach
            </select>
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
            @if ($filtered)
                <a href="{{ route('results.index') }}" class="btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <p class="text-ink-500 mb-2 text-xs font-semibold">{{ $results->total() }} hasil konsultasi</p>

    {{-- Daftar hasil konsultasi --}}
    <div class="grid gap-3.5 lg:grid-cols-2">
        @forelse ($results as $result)
            @php
                $consultation = $result->konsultasi;
                $evaluation = $result->tanggal_evaluasi;
                $evaluationTone = match (true) {
                    $evaluation === null => 'neutral',
                    $evaluation->lt($today) => 'danger',
                    $evaluation->lte($today->copy()->addDays(7)) => 'warning',
                    default => 'info',
                };
            @endphp
            <a href="{{ route('consultations.result', $consultation) }}" class="card card-pad card-link block">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <x-avatar
                            :name="($isTeacher ? $consultation?->siswa?->nama_siswa : $consultation?->guruBk?->nama_guru) ?? '?'"
                            size="sm"
                        />
                        <div class="min-w-0">
                            <p class="text-ink-900 truncate text-[15px] font-semibold">
                                {{ $consultation?->topik_konsultasi }}
                            </p>
                            <p class="text-ink-500 truncate text-xs">
                                {{ $isTeacher ? $consultation?->siswa?->nama_siswa.' · '.$consultation?->siswa?->rombel : $consultation?->guruBk?->nama_guru }} ·
                                Selesai {{ $result->tanggal_selesai?->translatedFormat('j M Y') ?? '-' }}
                            </p>
                        </div>
                    </div>
                    <x-badge
                        :tone="$evaluationTone"
                        :label="$evaluation ? 'Evaluasi '.$evaluation->translatedFormat('j M') : 'Tanpa evaluasi'"
                    />
                </div>
                <p class="text-ink-700 mt-3 line-clamp-2 text-sm leading-6">{{ $result->rangkuman_masalah }}</p>
                @if ($result->langkah()->isNotEmpty())
                    <p class="text-ink-500 mt-2 text-xs">{{ $result->langkah()->count() }} langkah saran</p>
                @endif
            </a>
        @empty
            <div class="lg:col-span-2">
                <x-empty-state
                    icon="check-circle"
                    :title="$filtered ? 'Hasil tidak ditemukan' : 'Belum ada hasil konsultasi'"
                    :text="$filtered ? 'Coba kata kunci atau filter lain.' : 'Hasil akan muncul di sini setelah sesi konsultasi selesai.'"
                />
            </div>
        @endforelse
    </div>

    {{-- Navigasi halaman --}}
    <div class="mt-5">{{ $results->links() }}</div>
</x-layouts.app>
