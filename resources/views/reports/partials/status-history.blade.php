{{-- Riwayat status laporan, bersumber dari tabel tb_activity_log yang diisi trigger database. --}}
<section class="card p-5" aria-labelledby="riwayat-status-title">
    <h2 id="riwayat-status-title" class="section-title">Riwayat status</h2>
    <ol class="mt-4 space-y-3.5 border-l-2 border-line pl-4">
        <li class="relative">
            <span class="absolute -left-[1.4rem] top-1 size-2.5 rounded-full bg-ink-300 ring-4 ring-white"></span>
            <p class="text-[13px] font-semibold text-ink-900">Laporan dibuat</p>
            <p class="text-xs text-ink-500">{{ $report->tanggal_laporan?->translatedFormat('j M Y · H.i') }}</p>
        </li>
        @foreach ($report->riwayatStatus as $log)
            <li class="relative">
                <span class="absolute -left-[1.4rem] top-1 size-2.5 rounded-full {{ $loop->last ? 'bg-brand-600' : 'bg-brand-300' }} ring-4 ring-white"></span>
                <p class="text-[13px] font-semibold text-ink-900">
                    {{ $log->oldStatus()?->label() ?? '—' }} <span class="text-ink-400">→</span> {{ $log->newStatus()?->label() ?? $log->new_value }}
                </p>
                <p class="text-xs text-ink-500">{{ $log->created_at?->translatedFormat('j M Y · H.i') }}</p>
            </li>
        @endforeach
    </ol>
    @if ($report->riwayatStatus->isEmpty())
        <p class="mt-3 text-xs text-ink-500">Belum ada perubahan status.</p>
    @endif
</section>
