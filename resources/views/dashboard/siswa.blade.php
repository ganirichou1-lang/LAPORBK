{{-- Beranda siswa: sesi hari ini, jadwal mendatang, Guru BK, laporan terakhir. --}}
@php
    $user = auth()->user();
    $hour = (int) now()->format('G');
    $unread = $unreadCount ?? 0;
@endphp
<x-layouts.app title="Beranda" nav="home" :wide="true" size="full">
    {{-- Sapaan --}}
    <header>
        <p class="text-[13px] text-ink-500 lg:hidden">{{ now()->translatedFormat('l, j F Y') }}</p>
        <h1 class="mt-0.5 text-[26px] font-extrabold leading-tight tracking-tight text-ink-900 sm:text-[30px]">Halo, {{ $user->firstName() }} 👋</h1>
        <p class="mt-1.5 max-w-2xl text-[15px] leading-6 text-ink-600">Ini ruang pribadimu untuk mengajukan konsultasi dan menyampaikan hal yang ingin didampingi.</p>
    </header>

    <div class="stagger mt-6 grid gap-5 md:grid-cols-2 lg:mt-7 lg:gap-6 xl:grid-cols-12">
        {{-- Hero: satu elemen yang menonjol, sisanya tenang --}}
        <section class="hero-calm md:col-span-2 xl:col-span-8" aria-labelledby="hero-title">
            <svg class="hero-rings -right-28 -top-24 size-[26rem] sm:-right-20 sm:top-1/2 sm:-translate-y-1/2 lg:-right-16 lg:size-[30rem]" viewBox="0 0 400 400" fill="none" aria-hidden="true">
                <circle cx="200" cy="200" r="190" stroke="currentColor" stroke-opacity=".07" />
                <circle cx="200" cy="200" r="150" stroke="currentColor" stroke-opacity=".09" />
                <circle cx="200" cy="200" r="110" stroke="currentColor" stroke-opacity=".12" />
                <circle class="hero-breath" cx="200" cy="200" r="70" fill="currentColor" fill-opacity=".08" stroke="currentColor" stroke-opacity=".25" />
            </svg>

            <div class="flex h-full flex-col justify-between gap-8 p-6 sm:p-8 lg:p-10">
                <div class="max-w-md">
                    <h2 id="hero-title" class="text-[28px] font-extrabold leading-[1.15] tracking-tight sm:text-[34px]">Tidak harus dipendam sendiri.</h2>
                    <p class="mt-3 text-[15px] leading-7 text-white/85">Ceritakan yang kamu rasakan. Kami siap mendengarkan.</p>
                    <div class="mt-6 flex flex-wrap gap-2.5">
                        <a href="{{ route('consultations.create') }}" class="btn-white">
                            <x-icon name="message" class="size-4" />Mulai konsultasi
                        </a>
                        <a href="{{ route('reports.create') }}" class="btn-ghost-light">
                            <x-icon name="lock" class="size-4" />Kirim laporan pribadi
                        </a>
                    </div>
                </div>

                <div class="hidden sm:block">
                    <p class="flex max-w-sm items-center gap-2 text-xs leading-5 text-white/70 motion-reduce:hidden">
                        <x-icon name="sparkle" class="size-4 shrink-0" />
                        Butuh jeda sebentar? Ikuti lingkaran di samping: tarik napas 4 detik, tahan 4, hembuskan 6.
                    </p>
                </div>
            </div>
        </section>

        {{-- Profil singkat + pintasan --}}
        <section class="panel xl:col-span-4" aria-label="Profil singkat">
            <div class="flex items-center gap-3.5 p-5">
                <x-avatar :name="$user->name" size="lg" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-base font-bold text-ink-900">{{ $user->name }}</p>
                    <p class="muted">NIS {{ $siswa?->nis }} · {{ $siswa?->rombel }}</p>
                </div>
            </div>
            <p class="mx-5 flex items-center gap-2 rounded-xl bg-brand-50 px-3 py-2 text-xs font-medium text-brand-800">
                <x-icon name="shield-check" class="size-4 shrink-0" />Akun sudah tertaut ke data siswa
            </p>
            <nav class="mt-4 border-t border-line/70" aria-label="Pintasan">
                <a href="{{ route('consultations.index') }}" class="list-row">
                    <span class="icon-tile size-9 bg-iris-50 text-iris-600"><x-icon name="calendar" class="size-4.5" /></span>
                    <span class="flex-1 text-sm font-semibold text-ink-800">Jadwal konsultasi</span>
                    <x-icon name="chevron-right" class="row-arrow" />
                </a>
                <a href="{{ route('messages.index') }}" class="list-row">
                    <span class="icon-tile size-9 bg-brand-50 text-brand-600"><x-icon name="message" class="size-4.5" /></span>
                    <span class="flex-1 text-sm font-semibold text-ink-800">Pesan</span>
                    <x-icon name="chevron-right" class="row-arrow" />
                </a>
                <a href="{{ route('reports.index') }}" class="list-row">
                    <span class="icon-tile size-9 bg-amber-50 text-amber-600"><x-icon name="file-text" class="size-4.5" /></span>
                    <span class="flex-1 text-sm font-semibold text-ink-800">Laporan saya</span>
                    <x-icon name="chevron-right" class="row-arrow" />
                </a>
            </nav>
        </section>

        {{-- Jadwal --}}
        <section class="panel md:order-4 md:col-span-2 xl:order-none xl:col-span-7" aria-labelledby="jadwal-title">
            <div class="panel-head">
                <div>
                    <h2 id="jadwal-title" class="panel-title">Jadwal hari ini</h2>
                    <p class="panel-subtitle">{{ now()->translatedFormat('l, j F') }}</p>
                </div>
                <a href="{{ route('consultations.index') }}" class="section-link">Semua jadwal <x-icon name="chevron-right" class="size-4" /></a>
            </div>

            @forelse ($todaySessions as $session)
                <a href="{{ route('consultations.show', $session) }}" class="list-row">
                    <span class="icon-tile bg-brand-50 text-brand-600"><x-icon :name="$session->metode->icon()" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[15px] font-semibold text-ink-900">{{ $session->topik_konsultasi }}</p>
                        <p class="muted truncate">{{ $session->guruBk?->nama_guru }} · {{ $session->rentangJam() }}</p>
                    </div>
                    <x-badge :status="$session->status_konsultasi" />
                    <x-icon name="chevron-right" class="row-arrow hidden sm:block" />
                </a>
            @empty
                <div class="flex items-center gap-3.5 px-5 py-6">
                    <span class="icon-tile bg-surface text-ink-400"><x-icon name="calendar" /></span>
                    <div>
                        <p class="text-sm font-semibold text-ink-800">Belum ada sesi hari ini.</p>
                        <p class="muted mt-0.5">Ajukan konsultasi kapan pun kamu butuh teman bicara.</p>
                    </div>
                </div>
            @endforelse

            @if ($upcoming->isNotEmpty())
                <div class="mt-auto border-t border-line/70 bg-surface/60">
                    <p class="px-5 pb-1 pt-4 text-xs font-semibold text-ink-500">Akan datang</p>
                    @foreach ($upcoming as $session)
                        <a href="{{ route('consultations.show', $session) }}" class="list-row">
                            <span class="date-tile" aria-hidden="true">
                                <span class="date-tile-day">{{ $session->jadwal_konsultasi->format('j') }}</span>
                                <span class="date-tile-month">{{ $session->jadwal_konsultasi->translatedFormat('M') }}</span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[15px] font-semibold text-ink-900">{{ $session->topik_konsultasi }}</p>
                                <p class="muted truncate">{{ $session->jadwal_konsultasi->translatedFormat('D, j M') }} · {{ $session->rentangJam() }}</p>
                            </div>
                            <x-badge :status="$session->status_konsultasi" />
                            <x-icon name="chevron-right" class="row-arrow hidden sm:block" />
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Guru BK --}}
        <section class="panel md:order-3 xl:order-none xl:col-span-5" aria-labelledby="guru-title">
            <div class="panel-head">
                <div>
                    <h2 id="guru-title" class="panel-title">Guru BK untukmu</h2>
                    <p class="panel-subtitle">Pilih guru untuk mengajukan konsultasi</p>
                </div>
                <a href="{{ route('consultations.create') }}" class="section-link">Lihat semua <x-icon name="chevron-right" class="size-4" /></a>
            </div>

            @forelse ($teachers as $teacher)
                <a href="{{ route('consultations.create', ['guru' => $teacher->id_guru_bk]) }}" class="list-row">
                    <span class="relative">
                        <x-avatar :name="$teacher->nama_guru" />
                        <span class="presence-dot {{ $teacher->isOnline() ? 'bg-sage-500' : 'bg-ink-300' }}"></span>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[15px] font-semibold text-ink-900">{{ $teacher->nama_guru }}</p>
                        <p class="muted">Guru BK</p>
                    </div>
                    <x-badge :status="$teacher->statusKehadiran()" :dot="true" />
                </a>
            @empty
                <x-empty-state icon="users" title="Belum ada Guru BK" text="Akun Guru BK dibuat oleh admin sekolah." class="rounded-none border-0 shadow-none" />
            @endforelse
        </section>

        {{-- Laporan dan kasus terkait siswa --}}
        <section class="md:order-5 md:col-span-2 xl:order-none xl:col-span-12" aria-labelledby="laporan-title">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="laporan-title" class="text-lg font-bold tracking-tight text-ink-900">Laporan dan kasus terkait saya</h2>
                    <p class="section-subtitle">Perkembangan pendampingan dari Guru BK</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('reports.index') }}" class="btn-outline btn-sm">Lihat semua</a>
                    @if ($reports->isNotEmpty())
                        <a href="{{ route('reports.create') }}" class="btn-soft btn-sm"><x-icon name="plus" class="size-4" />Buat laporan baru</a>
                    @endif
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($reports as $report)
                    <a href="{{ route('reports.show', $report) }}" class="card card-link flex flex-col p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ink-900">{{ $report->kode() }}</p>
                                <p class="muted mt-0.5 truncate">{{ $report->sumber_laporan->label() }} · {{ $report->tanggal_laporan?->translatedFormat('j M Y') }}</p>
                            </div>
                            <x-badge :status="$report->status_kasus" />
                        </div>
                        <p class="mt-3 line-clamp-3 text-sm leading-6 text-ink-700">{{ $report->isi_laporan }}</p>

                        <div class="mt-auto pt-4">
                            @if ($report->tindakLanjut->isNotEmpty())
                                @php($latestFollowUp = $report->tindakLanjut->last())
                                <div class="rounded-xl border border-brand-100 bg-brand-50/70 px-3.5 py-3">
                                    <p class="text-xs font-semibold text-brand-800">Tindak lanjut Guru BK · {{ $report->tindakLanjut->count() }} tindakan</p>
                                    <p class="mt-1 text-sm font-medium text-ink-800">{{ $latestFollowUp->bentuk_tindakan }} · {{ $latestFollowUp->status()->label() }}</p>
                                    @if (filled($latestFollowUp->hasil_tindak_lanjut))
                                        <p class="mt-1 line-clamp-2 text-xs leading-5 text-ink-600">Hasil terbaru: {{ $latestFollowUp->hasil_tindak_lanjut }}</p>
                                    @else
                                        <p class="mt-1 text-xs text-ink-600">Hasil tindak lanjut belum dicatat.</p>
                                    @endif
                                </div>
                            @else
                                <p class="flex items-center gap-2 rounded-xl bg-surface px-3.5 py-2.5 text-xs text-ink-500">
                                    <x-icon name="clock" class="size-4 shrink-0" />Belum ada tindak lanjut dari Guru BK.
                                </p>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="card flex flex-col items-start gap-4 p-5 sm:flex-row sm:items-center sm:justify-between md:col-span-2 xl:col-span-3">
                        <div class="flex items-start gap-3.5">
                            <span class="icon-tile bg-brand-50 text-brand-600"><x-icon name="lock" /></span>
                            <div>
                                <p class="text-sm font-semibold text-ink-900">Ada hal yang sulit diceritakan langsung?</p>
                                <p class="muted mt-0.5">Kirim laporan pribadi. Hanya Guru BK yang kamu pilih yang bisa membacanya.</p>
                            </div>
                        </div>
                        <a href="{{ route('reports.create') }}" class="btn-soft shrink-0"><x-icon name="plus" class="size-4" />Buat laporan</a>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.app>
