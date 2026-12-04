{{-- Halaman hasil laporan yang sudah selesai. --}}
@php($isTeacher = auth()->user()->isGuruBk())
<x-layouts.app title="Hasil laporan" :nav="$isTeacher ? 'cases' : 'home'">
    <x-page-header
        title="Hasil laporan"
        :subtitle="$report->kode().' · Selesai '.($report->tanggal_selesai?->translatedFormat('j F Y') ?? '-')"
        :back="route('reports.index')"
    />

    {{-- Kartu identitas siswa & status laporan --}}
    <div class="card card-pad flex items-center gap-3.5">
        <x-avatar :name="$report->siswa?->nama_siswa ?? '?'" size="lg" />
        <div class="min-w-0 flex-1">
            <p class="text-ink-900 truncate text-base font-semibold">{{ $report->siswa?->nama_siswa }}</p>
            <p class="muted">
                NIS {{ $report->nis }} · {{ $report->siswa?->rombel }} · Guru BK {{ $report->guruBk?->nama_guru }}
            </p>
            @if ($report->terlapor)
                <p class="mt-0.5 truncate text-xs font-semibold text-rose-700">
                    Melaporkan {{ $report->terlapor->nama_siswa }} · {{ $report->terlapor->rombel }}
                </p>
            @endif
        </div>
        <x-badge :status="$report->status_kasus" />
    </div>

    {{-- Kesimpulan akhir --}}
    <section class="card card-pad mt-4 border-emerald-200 bg-emerald-50/60">
        <h2 class="section-title flex items-center gap-2 text-emerald-900">
            <x-icon name="check-circle" class="size-5" />Kesimpulan
        </h2>
        <p class="mt-2.5 text-sm leading-7 whitespace-pre-line text-emerald-950">
            {{ $report->kesimpulan_laporan ?: 'Belum ada kesimpulan tertulis.' }}
        </p>
    </section>

    {{-- Isi laporan, kategori, dan catatan --}}
    <section class="card card-pad mt-4">
        <h2 class="section-title">Laporan awal</h2>
        <p class="text-ink-500 mt-1 text-xs">
            {{ $report->sumber_laporan->label() }} · {{ $report->tanggal_laporan?->translatedFormat('j F Y') }}
        </p>
        <p class="text-ink-700 mt-2.5 text-sm leading-7 whitespace-pre-line">{{ $report->isi_laporan }}</p>

        <h2 class="section-title mt-5">Kategori</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @forelse ($report->detail->pluck('kategori.nama_kategori')->filter()->unique() as $category)
                <span class="bg-brand-50 text-brand-700 rounded-full px-3 py-1 text-[13px] font-semibold">{{ $category }}</span>
            @empty
                <span class="muted">Belum ada kategori.</span>
            @endforelse
        </div>

        @if ($report->catatanSpesifik())
            <h2 class="section-title mt-5">Catatan spesifik</h2>
            <p class="text-ink-700 mt-2 text-sm leading-7 whitespace-pre-line">{{ $report->catatanSpesifik() }}</p>
        @endif
    </section>

    {{-- Lampiran bukti --}}
    @if ($report->lampiran->isNotEmpty())
        <div class="mt-4">@include('reports.partials.attachments')</div>
    @endif

    <div class="mt-4">@include('reports.partials.status-history')</div>

    {{-- Riwayat tindak lanjut --}}
    <section class="mt-6" aria-labelledby="riwayat-title">
        <h2 id="riwayat-title" class="section-title mb-3">Riwayat tindak lanjut</h2>
        @forelse ($report->tindakLanjut as $step)
            <article class="card card-pad mb-3">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-brand-700 text-[13px] font-semibold">
                        {{ $step->tanggal_tindak_lanjut?->translatedFormat('j M Y') ?? '-' }}
                    </p>
                    <x-badge :status="$step->status()" :dot="true" />
                </div>
                <h3 class="text-ink-900 mt-1.5 text-base leading-6 font-semibold">{{ $step->bentuk_tindakan }}</h3>
                @if ($step->hasil_tindak_lanjut)
                    <p class="text-ink-700 mt-2 text-sm leading-6 whitespace-pre-line">
                        {{ $step->hasil_tindak_lanjut }}
                    </p>
                @endif
            </article>
        @empty
            <x-empty-state
                icon="clock"
                title="Tidak ada tindak lanjut"
                text="Laporan ini diselesaikan tanpa tindak lanjut tercatat."
            />
        @endforelse
    </section>

    @can('edit', $report)
        <a href="{{ route('reports.show', ['report' => $report, 'detail' => 1]) }}" class="btn-secondary btn-block mt-4"
            >Ubah detail laporan</a>
    @endcan
</x-layouts.app>
