{{-- Dashboard umum (cadangan). --}}
@php
    $user = auth()->user();
    $roleLabel = $user->isGuruBk() ? 'Guru BK' : 'Siswa';
@endphp
<x-layouts.app :title="'Ringkasan · Ruang BK'" nav="home" :wide="true">
    {{-- Sapaan & tombol aksi cepat (siswa) --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-brand-600 text-xs font-bold tracking-wider uppercase">{{ $roleLabel }} · Ruang BK</p>
            <h1 class="text-ink-900 mt-1 text-2xl font-bold tracking-tight sm:text-3xl">
                Selamat datang, {{ $user->name }}.
            </h1>
            <p class="text-ink-500 mt-1.5 max-w-2xl text-sm leading-6">
                {{ $user->isGuruBk() ? 'Pantau pengajuan konsultasi dan laporan siswa dalam satu tempat.' : 'Ini ruang pribadimu untuk mengajukan konsultasi dan menyampaikan hal yang ingin didampingi.' }}
            </p>
        </div>
        @if ($user->isSiswa())
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('consultations.create') }}" class="btn-primary btn-sm">
                    <x-icon name="plus" class="size-4" />Ajukan konsultasi
                </a>
                <a href="{{ route('reports.create') }}" class="btn-outline btn-sm">
                    <x-icon name="file-text" class="size-4" />Buat laporan
                </a>
            </div>
        @endif
    </div>

    {{-- Peringatan: akun belum tertaut ke profil --}}
    @if (! empty($profileMissing))
        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <x-icon name="alert" class="mt-0.5 size-5 shrink-0 text-amber-600" />
            <div>
                <p class="font-semibold">Profil akun belum terhubung.</p>
                <p class="mt-0.5">
                    Hubungi administrator sekolah agar akunmu ditautkan ke data {{ $user->isGuruBk() ? 'Guru BK' : 'siswa' }}.
                </p>
            </div>
        </div>
    @endif

    {{-- Kartu statistik --}}
    <section class="mt-6 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Statistik">
        <article class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-ink-500 text-xs font-semibold">Total konsultasi</p>
                <span class="bg-brand-50 text-brand-600 grid size-8 place-items-center rounded-xl"
                    ><x-icon name="calendar" class="size-4"
                /></span>
            </div>
            <p class="text-ink-900 mt-3 text-2xl font-bold tabular-nums">{{ $consultationCount ?? 0 }}</p>
            <p class="text-ink-500 mt-0.5 text-xs">Seluruh pengajuan</p>
        </article>

        <article class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-ink-500 text-xs font-semibold">Menunggu sesi</p>
                <span class="grid size-8 place-items-center rounded-xl bg-amber-50 text-amber-600"
                    ><x-icon name="clock" class="size-4"
                /></span>
            </div>
            <p class="text-ink-900 mt-3 text-2xl font-bold tabular-nums">{{ $pendingConsultations ?? 0 }}</p>
            <p class="text-ink-500 mt-0.5 text-xs">Menunggu konfirmasi</p>
        </article>

        <article class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-ink-500 text-xs font-semibold">Total laporan</p>
                <span class="grid size-8 place-items-center rounded-xl bg-purple-50 text-purple-600"
                    ><x-icon name="folder" class="size-4"
                /></span>
            </div>
            <p class="text-ink-900 mt-3 text-2xl font-bold tabular-nums">{{ $reportCount ?? 0 }}</p>
            <p class="text-ink-500 mt-0.5 text-xs">Laporan yang tercatat</p>
        </article>

        <article class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-ink-500 text-xs font-semibold">Laporan aktif</p>
                <span class="grid size-8 place-items-center rounded-xl bg-emerald-50 text-emerald-600"
                    ><x-icon name="check-circle" class="size-4"
                /></span>
            </div>
            <p class="text-ink-900 mt-3 text-2xl font-bold tabular-nums">{{ $openReports ?? 0 }}</p>
            <p class="text-ink-500 mt-0.5 text-xs">Baru atau diproses</p>
        </article>
    </section>

    {{-- Konsultasi & laporan terbaru --}}
    <section class="mt-7 grid gap-6 xl:grid-cols-2">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Konsultasi terbaru</h2>
                    <p class="muted">
                        {{ $user->isGuruBk() ? 'Pengajuan yang masuk untukmu' : 'Riwayat konsultasimu' }}
                    </p>
                </div>
                <a href="{{ route('consultations.index') }}" class="section-link">Lihat semua &rarr;</a>
            </div>
            <div class="divide-line divide-y">
                @forelse ($recentConsultations ?? [] as $consultation)
                    <a
                        href="{{ route('consultations.show', $consultation) }}"
                        class="hover:bg-surface -mx-2 flex items-center justify-between gap-3 rounded-xl px-2 py-3.5 transition first:pt-0 last:pb-0"
                    >
                        <div class="min-w-0">
                            <p class="text-ink-900 truncate text-sm font-semibold">
                                {{ $consultation->topik_konsultasi }}
                            </p>
                            <p class="muted mt-0.5">
                                {{ $user->isGuruBk() ? ($consultation->siswa?->nama_siswa ?? 'Siswa') : ($consultation->guruBk?->nama_guru ?? 'Guru BK') }} · {{ $consultation->tanggal_pengajuan?->format('d M Y') ?? '—' }}
                            </p>
                        </div>
                        <x-badge :status="$consultation->status_konsultasi" />
                    </a>
                @empty
                    <x-empty-state
                        icon="calendar"
                        title="Belum ada konsultasi"
                        text="Belum ada pengajuan konsultasi terbaru."
                    />
                @endforelse
            </div>
        </div>

        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Laporan terbaru</h2>
                    <p class="muted">Perkembangan pendampingan</p>
                </div>
                <a href="{{ route('reports.index') }}" class="section-link">Lihat semua &rarr;</a>
            </div>
            <div class="divide-line divide-y">
                @forelse ($recentReports ?? [] as $report)
                    <a
                        href="{{ route('reports.show', $report) }}"
                        class="hover:bg-surface -mx-2 flex items-center justify-between gap-3 rounded-xl px-2 py-3.5 transition first:pt-0 last:pb-0"
                    >
                        <div class="min-w-0">
                            <p class="text-ink-900 truncate text-sm font-semibold">
                                {{ \Illuminate\Support\Str::limit($report->isi_laporan, 54) }}
                            </p>
                            <p class="muted mt-0.5">
                                {{ $user->isGuruBk() ? ($report->siswa?->nama_siswa ?? 'Siswa') : ($report->guruBk?->nama_guru ?? 'Guru BK') }} · {{ $report->tanggal_laporan?->format('d M Y') ?? '—' }}
                            </p>
                        </div>
                        <x-badge :status="$report->status_kasus" />
                    </a>
                @empty
                    <x-empty-state icon="folder" title="Belum ada laporan" text="Belum ada catatan laporan terbaru." />
                @endforelse
            </div>
        </div>
    </section>

    {{-- Catatan privasi & keamanan data --}}
    <aside class="border-brand-100 bg-brand-50/70 mt-6 flex flex-col gap-3 rounded-2xl border p-4 sm:flex-row sm:items-center">
        <span class="text-brand-600 grid size-10 shrink-0 place-items-center rounded-xl bg-white shadow-sm"
            ><x-icon name="heart" class="size-5"
        /></span>
        <div>
            <p class="text-ink-900 text-sm font-bold">Ruang yang aman untuk didengar</p>
            <p class="muted mt-0.5 text-xs sm:text-sm">
                Informasi yang kamu sampaikan melalui Ruang BK digunakan untuk mendukung proses pendampingan dan
                ditangani secara pribadi.
            </p>
        </div>
    </aside>
</x-layouts.app>
