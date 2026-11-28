{{-- Riwayat status laporan, bersumber dari tabel tb_activity_log yang diisi trigger database. --}}
<section class="card p-5" aria-labelledby="riwayat-status-title">
    <h2 id="riwayat-status-title" class="section-title">Riwayat status</h2>
    <ol class="border-line mt-4 space-y-3.5 border-l-2 pl-4">
        <li class="relative">
            <span class="bg-ink-300 absolute top-1 -left-[1.4rem] size-2.5 rounded-full ring-4 ring-white"></span>
            <p class="text-ink-900 text-[13px] font-semibold">Laporan dibuat</p>
            <p class="text-ink-500 text-xs">{{ $report->tanggal_laporan?->translatedFormat('j M Y · H.i') }}</p>
        </li>
        @foreach ($report->riwayatStatus as $log)
            <li class="relative">
                <span class="absolute -left-[1.4rem] top-1 size-2.5 rounded-full {{ $loop->last ? 'bg-brand-600' : 'bg-brand-300' }} ring-4 ring-white"></span>
                <p class="text-ink-900 text-[13px] font-semibold">
                    {{ $log->oldStatus()?->label() ?? '—' }}
                    <span class="text-ink-400">→</span> {{ $log->newStatus()?->label() ?? $log->new_value }}
                </p>
                <p class="text-ink-500 text-xs">{{ $log->created_at?->translatedFormat('j M Y · H.i') }}</p>
            </li>
        @endforeach
    </ol>
    @if ($report->riwayatStatus->isEmpty())
        <p class="text-ink-500 mt-3 text-xs">Belum ada perubahan status.</p>
    @endif
</section>
