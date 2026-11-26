@php
    $user = auth()->user();
    $hour = (int) now()->format('G');
    $greeting = match (true) {
        $hour < 11 => 'Selamat pagi',
        $hour < 15 => 'Selamat siang',
        $hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
    $online = $teacher?->isOnline() ?? false;
@endphp
<x-layouts.app title="Ruang guru" nav="home" :wide="true">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="text-[26px] font-bold leading-9 tracking-tight text-ink-900">Ruang guru</h1>
            <p class="muted mt-0.5">{{ now()->translatedFormat('l, j F Y') }}</p>
        </div>
        <a href="{{ route('messages.index') }}" class="icon-btn" aria-label="Pesan"><x-icon name="bell" /></a>
    </div>

    {{-- Status kesiapan --}}
    <div class="card card-pad mt-5 flex items-center gap-3.5">
        <x-avatar :name="$user->name" size="lg" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-base font-semibold text-ink-900">{{ $greeting }}, {{ $user->name }}</p>
            <p class="muted flex items-center gap-1.5">
                <span class="size-2 rounded-full {{ $online ? 'bg-emerald-500' : 'bg-ink-300' }}"></span>
                {{ $online ? 'Online · Siap mendampingi' : 'Offline · Tidak menerima sesi baru' }}
            </p>
        </div>
        @include('partials.presence-switch', ['online' => $online])
    </div>

    {{-- Statistik --}}
    <div class="mt-4 grid grid-cols-3 gap-3">
        <div class="rounded-2xl bg-brand-600 p-4 text-white">
            <p class="text-[28px] font-bold leading-none tabular-nums">{{ str_pad((string) $activeCases, 2, '0', STR_PAD_LEFT) }}</p>
            <p class="mt-2 text-xs font-medium text-white/85">Laporan aktif</p>
        </div>
        <div class="card p-4">
            <p class="text-[28px] font-bold leading-none tabular-nums text-ink-900">{{ str_pad((string) $todaySessions, 2, '0', STR_PAD_LEFT) }}</p>
            <p class="mt-2 text-xs font-medium text-ink-500">Sesi hari ini</p>
        </div>
        <div class="card p-4">
            <p class="text-[28px] font-bold leading-none tabular-nums text-ink-900">{{ str_pad((string) $completedThisMonth, 2, '0', STR_PAD_LEFT) }}</p>
            <p class="mt-2 text-xs font-medium text-ink-500">Tuntas bulan ini</p>
        </div>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        {{-- Antrean --}}
        <section aria-labelledby="antrean-title">
            <div class="section-head">
                <h2 id="antrean-title" class="section-title">Antrean konsultasi baru</h2>
                <a href="{{ route('consultations.index') }}" class="section-link">{{ $queueCount }} pengajuan</a>
            </div>

            @forelse ($queue as $item)
                <article class="card card-pad mb-3">
                    <div class="flex items-center gap-3">
                        <x-avatar :name="$item->siswa?->nama_siswa ?? '?'" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[15px] font-semibold text-ink-900">{{ $item->siswa?->nama_siswa }}</p>
                            <p class="muted truncate">{{ $item->topik_konsultasi }}</p>
                        </div>
                        <x-badge :status="$item->status_konsultasi" />
                    </div>
                    <div class="mt-3 flex items-center gap-2 rounded-xl bg-surface px-3 py-2 text-[13px] text-ink-600">
                        <x-icon :name="$item->metode->icon()" class="size-4 shrink-0 text-ink-500" />
                        <span class="truncate">
                            {{ $item->metode->label() }}
                            @if ($item->jadwal_konsultasi) · {{ $item->jadwal_konsultasi->translatedFormat('j M, H.i') }} @else · belum ada jadwal @endif
                        </span>
                    </div>
                    <a href="{{ route('consultations.index', ['tanggal' => $item->jadwal_konsultasi?->toDateString()]) }}" class="btn-soft btn-block mt-3">
                        Tinjau & atur jadwal <x-icon name="arrow-right" class="size-4" />
                    </a>
                </article>
            @empty
                <x-empty-state icon="check-circle" title="Antrean kosong" text="Belum ada pengajuan konsultasi baru. Kerja bagus!" />
            @endforelse
        </section>

        {{-- Laporan --}}
        <section aria-labelledby="laporan-title">
            <div class="section-head">
                <h2 id="laporan-title" class="section-title">Laporan siswa</h2>
                <a href="{{ route('reports.index') }}" class="section-link">Lihat semua</a>
            </div>

            @forelse ($reports as $report)
                <a href="{{ route('reports.show', $report) }}" class="card card-pad card-link mb-3 block">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <x-avatar :name="$report->siswa?->nama_siswa ?? '?'" size="sm" />
                            <p class="truncate text-[15px] font-semibold text-ink-900">{{ $report->siswa?->nama_siswa }}</p>
                        </div>
                        <x-badge :status="$report->status_kasus" />
                    </div>
                    <p class="muted mt-2">{{ $report->kode() }} · {{ $report->tanggal_laporan?->translatedFormat('j M Y') }}</p>
                    <p class="mt-1.5 line-clamp-2 text-sm leading-6 text-ink-700">{{ $report->isi_laporan }}</p>
                    <p class="mt-3 flex items-center gap-1 text-[13px] font-semibold text-brand-600">Lihat laporan <x-icon name="arrow-up-right" class="size-3.5" /></p>
                </a>
            @empty
                <x-empty-state icon="folder" title="Belum ada laporan" text="Aduan siswa dan laporan yang Anda buat akan muncul di sini." />
            @endforelse
        </section>
    </div>
</x-layouts.app>
