@php
    $user = auth()->user();
    $hour = (int) now()->format('G');
    $unread = $unreadCount ?? 0;
@endphp
<x-layouts.app title="Beranda" nav="home" :wide="true">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-[13px] text-ink-500">{{ now()->translatedFormat('l, j F Y') }}</p>
            <h1 class="mt-0.5 text-[26px] font-bold leading-9 tracking-tight text-ink-900">Halo, {{ $user->firstName() }} 👋</h1>
        </div>
        <a href="{{ route('messages.index') }}" class="icon-btn relative" aria-label="Pesan">
            <x-icon name="bell" />
        </a>
    </div>

    {{-- Kartu profil singkat --}}
    <div class="card card-pad mt-5 flex items-center gap-3.5">
        <x-avatar :name="$user->name" size="lg" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-base font-semibold text-ink-900">{{ $user->name }}</p>
            <p class="muted">NIS {{ $siswa?->nis }} · {{ $siswa?->rombel }}</p>
        </div>
        <span class="grid size-8 place-items-center rounded-full bg-brand-50 text-brand-600"><x-icon name="check" class="size-4.5" /></span>
    </div>

    {{-- Hero --}}
    <section class="relative mt-4 overflow-hidden rounded-3xl bg-brand-600 p-6 text-white sm:p-7" aria-labelledby="hero-title">
        <x-icon name="heart" class="absolute -right-6 top-4 size-44 text-white/10 sm:size-56" />
        <h2 id="hero-title" class="relative max-w-xs text-[26px] font-bold leading-8 tracking-tight">Tidak harus dipendam sendiri.</h2>
        <p class="relative mt-2 max-w-xs text-sm leading-6 text-white/85">Ceritakan yang kamu rasakan. Kami siap mendengarkan.</p>
        <div class="relative mt-5 flex flex-wrap gap-2.5">
            <a href="{{ route('consultations.create') }}" class="btn-white">Mulai konsultasi <x-icon name="arrow-up-right" class="size-4" /></a>
        </div>
    </section>

    <div class="mt-7 grid gap-7 lg:grid-cols-2">
        {{-- Guru BK --}}
        <section aria-labelledby="guru-title">
            <div class="section-head">
                <h2 id="guru-title" class="section-title">Guru BK untukmu</h2>
                <a href="{{ route('consultations.create') }}" class="section-link">Lihat semua</a>
            </div>

            @forelse ($teachers as $teacher)
                <a href="{{ route('consultations.create', ['guru' => $teacher->id_guru_bk]) }}" class="card card-pad card-link mb-3 flex items-center gap-3.5">
                    <x-avatar :name="$teacher->nama_guru" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[15px] font-semibold text-ink-900">{{ $teacher->nama_guru }}</p>
                        <p class="muted">Guru BK</p>
                    </div>
                    <x-badge :status="$teacher->status_online ?? \App\Enums\StatusOnline::Offline" :dot="true" />
                </a>
            @empty
                <x-empty-state icon="users" title="Belum ada Guru BK" text="Akun Guru BK dibuat oleh admin sekolah." />
            @endforelse
        </section>

        {{-- Jadwal --}}
        <section aria-labelledby="jadwal-title">
            <div class="section-head">
                <h2 id="jadwal-title" class="section-title">Jadwal hari ini</h2>
                <a href="{{ route('consultations.index') }}" class="section-link">Semua jadwal</a>
            </div>

            @forelse ($todaySessions as $session)
                <a href="{{ route('consultations.show', $session) }}" class="card card-pad card-link mb-3 flex items-center gap-3.5">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$session->metode->icon()" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[15px] font-semibold text-ink-900">{{ $session->topik_konsultasi }}</p>
                        <p class="muted">{{ $session->guruBk?->nama_guru }} · {{ $session->rentangJam() }}</p>
                    </div>
                    <x-badge :status="$session->status_konsultasi" />
                </a>
            @empty
                <div class="card card-pad text-center">
                    <p class="text-sm font-medium text-ink-800">Belum ada sesi hari ini.</p>
                    <p class="muted mt-1">Ajukan konsultasi kapan pun kamu butuh teman bicara.</p>
                </div>
            @endforelse

            @if ($upcoming->isNotEmpty())
                <p class="mb-2 mt-5 text-[13px] font-semibold text-ink-600">Akan datang</p>
                @foreach ($upcoming as $session)
                    <a href="{{ route('consultations.show', $session) }}" class="card card-pad card-link mb-3 flex items-center gap-3.5">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-surface text-ink-600"><x-icon name="calendar" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[15px] font-semibold text-ink-900">{{ $session->topik_konsultasi }}</p>
                            <p class="muted">{{ $session->jadwal_konsultasi->translatedFormat('D, j M') }} · {{ $session->rentangJam() }}</p>
                        </div>
                        <x-badge :status="$session->status_konsultasi" />
                    </a>
                @endforeach
            @endif
        </section>
    </div>

    {{-- Laporan dan kasus terkait siswa --}}
    <section class="mt-8" aria-labelledby="laporan-title">
        <div class="section-head">
            <h2 id="laporan-title" class="section-title">Laporan dan kasus terkait saya</h2>
            <a href="{{ route('reports.index') }}" class="section-link">Lihat semua</a>
        </div>

        @forelse ($reports as $report)
            <a href="{{ route('reports.show', $report) }}" class="card card-pad card-link mb-3 block">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[13px] font-semibold text-ink-500">{{ $report->kode() }} · {{ $report->sumber_laporan->label() }} · {{ $report->tanggal_laporan?->translatedFormat('j M Y') }}</p>
                    <x-badge :status="$report->status_kasus" />
                </div>
                <p class="mt-1.5 line-clamp-2 text-sm leading-6 text-ink-700">{{ $report->isi_laporan }}</p>
                @if ($report->tindakLanjut->isNotEmpty())
                    @php($latestFollowUp = $report->tindakLanjut->last())
                    <div class="mt-3 rounded-xl bg-brand-50 px-3.5 py-3">
                        <p class="text-xs font-semibold text-brand-800">Tindak lanjut Guru BK · {{ $report->tindakLanjut->count() }} tindakan</p>
                        <p class="mt-1 text-sm font-medium text-ink-800">{{ $latestFollowUp->bentuk_tindakan }} · {{ $latestFollowUp->status()->label() }}</p>
                        @if (filled($latestFollowUp->hasil_tindak_lanjut))
                            <p class="mt-1 line-clamp-2 text-xs leading-5 text-ink-600">Hasil terbaru: {{ $latestFollowUp->hasil_tindak_lanjut }}</p>
                        @else
                            <p class="mt-1 text-xs text-ink-600">Hasil tindak lanjut belum dicatat.</p>
                        @endif
                    </div>
                @else
                    <p class="mt-2 text-xs text-ink-500">Belum ada tindak lanjut dari Guru BK.</p>
                @endif
            </a>
        @empty
            <div class="card card-pad flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-semibold text-ink-900">Ada hal yang sulit diceritakan langsung?</p>
                    <p class="muted mt-0.5">Kirim laporan pribadi. Hanya Guru BK yang kamu pilih yang bisa membacanya.</p>
                </div>
                <a href="{{ route('reports.create') }}" class="btn-soft shrink-0"><x-icon name="plus" class="size-4" />Buat laporan</a>
            </div>
        @endforelse

        @if ($reports->isNotEmpty())
            <a href="{{ route('reports.create') }}" class="btn-soft btn-sm"><x-icon name="plus" class="size-4" />Buat laporan baru</a>
        @endif
    </section>
</x-layouts.app>
