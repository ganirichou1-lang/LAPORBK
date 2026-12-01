{{-- Dashboard Guru BK: pengingat, statistik, antrean, laporan, grafik, pintasan. --}}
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
<x-layouts.app title="Ruang guru" nav="home" :wide="true" size="full">
    {{-- Sapaan + aksi utama --}}
    <header class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
        <div class="min-w-0">
            <p class="text-ink-500 text-[13px] lg:hidden">{{ now()->translatedFormat('l, j F Y') }}</p>
            <h1 class="text-ink-900 mt-0.5 text-[26px] leading-tight font-extrabold tracking-tight sm:text-[30px]">
                {{ $greeting }}, {{ $user->name }}
            </h1>
            <p class="text-ink-600 mt-1.5 max-w-2xl text-[15px] leading-6">
                Pantau pengajuan konsultasi dan laporan siswa dalam satu tempat.
            </p>
        </div>

        {{-- Status kesiapan (ponsel & tablet — di desktop ada di sidebar) --}}
        <div class="card flex items-center gap-3.5 p-4 lg:hidden">
            <span class="relative">
                <x-avatar :name="$user->name" />
                <span class="presence-dot {{ $online ? 'bg-sage-500' : 'bg-ink-300' }}"></span>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-ink-900 text-sm font-semibold">Status layanan</p>
                <p class="muted flex items-center gap-1.5">
                    {{ $online ? 'Online · Siap mendampingi' : 'Offline · Tidak menerima sesi baru' }}
                </p>
            </div>
            <span
                class="text-ink-500 ring-line inline-flex shrink-0 items-center gap-1 rounded-full bg-white px-2 py-1 text-[10.5px] font-semibold ring-1"
                title="Status online diatur otomatis: online saat Anda membuka Ruang BK, offline saat ditutup."
            >
                <span class="relative flex size-1.5"
                    ><span
                        class="bg-sage-400 absolute inline-flex size-full animate-ping rounded-full opacity-75"
                    ></span
                    ><span class="bg-sage-500 relative inline-flex size-1.5 rounded-full"></span></span
                >Otomatis
            </span>
        </div>

        <div class="hidden shrink-0 gap-2.5 lg:flex">
            <a href="{{ route('reports.create') }}" class="btn-outline"
                ><x-icon name="file-text" class="size-4" />Buat laporan siswa</a>
            <a href="{{ route('consultations.index') }}" class="btn-primary"
                ><x-icon name="calendar" class="size-4" />Atur jadwal</a>
        </div>
    </header>

    <div class="stagger mt-6 space-y-6 lg:mt-7">
        {{-- Pengingat --}}
        @if ($overdueFollowUps > 0 || $overdueEvaluations > 0)
            <section class="grid gap-3 sm:grid-cols-2" aria-label="Pengingat">
                @if ($overdueFollowUps > 0)
                    <a
                        href="{{ route('followups.agenda', ['tab' => 'terlambat']) }}"
                        class="alert alert-warning transition hover:brightness-[0.98]"
                    >
                        <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                        <p>
                            <span class="font-semibold">{{ $overdueFollowUps }} tindak lanjut terlambat</span> dan belum
                            dicatat hasilnya. Buka agenda →
                        </p>
                    </a>
                @endif
                @if ($overdueEvaluations > 0)
                    <a
                        href="{{ route('results.index', ['evaluasi' => 'terlewat']) }}"
                        class="alert alert-warning transition hover:brightness-[0.98]"
                    >
                        <x-icon name="clock" class="mt-0.5 size-5 shrink-0" />
                        <p>
                            <span class="font-semibold">{{ $overdueEvaluations }} evaluasi konsultasi terlewat.</span>
                            Lihat rekap hasil →
                        </p>
                    </a>
                @endif
            </section>
        @endif

        {{-- Statistik --}}
        <section class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="Ringkasan angka">
            <a href="{{ route('reports.index') }}" class="stat-tile stat-tile-accent">
                <div class="flex items-start justify-between">
                    <span class="icon-tile size-10 bg-white/15 text-white"><x-icon name="folder" /></span>
                    <x-icon name="arrow-up-right" class="size-4 text-white/60" />
                </div>
                <div>
                    <p class="stat-tile-value">{{ str_pad((string) $activeCases, 2, '0', STR_PAD_LEFT) }}</p>
                    <p class="stat-tile-label mt-2.5">Laporan aktif</p>
                    <p class="stat-tile-hint">Baru atau diproses</p>
                </div>
            </a>

            <a href="{{ route('consultations.index') }}" class="stat-tile">
                <div class="flex items-start justify-between">
                    <span class="icon-tile bg-iris-50 text-iris-600 size-10"><x-icon name="clock" /></span>
                    <x-icon name="arrow-up-right" class="text-ink-300 size-4" />
                </div>
                <div>
                    <p class="stat-tile-value">{{ str_pad((string) $todaySessions, 2, '0', STR_PAD_LEFT) }}</p>
                    <p class="stat-tile-label mt-2.5">Sesi hari ini</p>
                    <p class="stat-tile-hint">Terjadwal atau berlangsung</p>
                </div>
            </a>

            <a href="{{ route('consultations.index') }}" class="stat-tile">
                <div class="flex items-start justify-between">
                    <span class="icon-tile size-10 bg-amber-50 text-amber-600"><x-icon name="inbox" /></span>
                    <x-icon name="arrow-up-right" class="text-ink-300 size-4" />
                </div>
                <div>
                    <p class="stat-tile-value">{{ str_pad((string) $queueCount, 2, '0', STR_PAD_LEFT) }}</p>
                    <p class="stat-tile-label mt-2.5">Antrean baru</p>
                    <p class="stat-tile-hint">Menunggu ditinjau</p>
                </div>
            </a>

            <div class="stat-tile">
                <div class="flex items-start justify-between">
                    <span class="icon-tile bg-sage-50 text-sage-600 size-10"><x-icon name="check-circle" /></span>
                </div>
                <div>
                    <p class="stat-tile-value">{{ str_pad((string) $completedThisMonth, 2, '0', STR_PAD_LEFT) }}</p>
                    <p class="stat-tile-label mt-2.5">Tuntas bulan ini</p>
                    <p class="stat-tile-hint">Konsultasi dengan hasil tercatat</p>
                </div>
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-12">
            {{-- Antrean --}}
            <section class="panel xl:col-span-7" aria-labelledby="antrean-title">
                <div class="panel-head">
                    <div>
                        <h2 id="antrean-title" class="panel-title">Antrean konsultasi baru</h2>
                        <p class="panel-subtitle">Pengajuan siswa yang menunggu ditinjau</p>
                    </div>
                    <a href="{{ route('consultations.index') }}" class="section-link"
                        >{{ $queueCount }} pengajuan <x-icon name="chevron-right" class="size-4"
                    /></a>
                </div>

                @forelse ($queue as $item)
                    <article class="list-row list-row-hover flex-wrap items-start sm:flex-nowrap sm:items-center">
                        <x-avatar :name="$item->siswa?->nama_siswa ?? '?'" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="text-ink-900 truncate text-[15px] font-semibold">
                                    {{ $item->siswa?->nama_siswa }}
                                </p>
                                <x-badge :status="$item->status_konsultasi" class="sm:hidden" />
                            </div>
                            <p class="muted truncate">{{ $item->topik_konsultasi }}</p>
                            <p class="bg-surface text-ink-600 mt-2 inline-flex max-w-full items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs">
                                <x-icon :name="$item->metode->icon()" class="text-ink-500 size-3.5 shrink-0" />
                                <span class="truncate">
                                    {{ $item->metode->label() }}
                                    @if ($item->jadwal_konsultasi) ·{{ $item->jadwal_konsultasi->translatedFormat('j M, H.i') }} @else ·
                                    belum ada jadwal @endif
                                </span>
                            </p>
                        </div>
                        <div class="flex w-full items-center gap-3 pl-14.5 sm:w-auto sm:flex-col sm:items-end sm:gap-2 sm:pl-0">
                            <x-badge :status="$item->status_konsultasi" class="hidden sm:inline-flex" />
                            <a
                                href="{{ route('consultations.index', ['tanggal' => $item->jadwal_konsultasi?->toDateString()]) }}"
                                class="btn-soft btn-sm"
                            >
                                Tinjau & atur jadwal <x-icon name="arrow-right" class="size-4" />
                            </a>
                        </div>
                    </article>
                @empty
                    <x-empty-state
                        icon="check-circle"
                        title="Antrean kosong"
                        text="Belum ada pengajuan konsultasi baru. Kerja bagus!"
                        class="rounded-none border-0 shadow-none"
                    />
                @endforelse
            </section>

            {{-- Laporan --}}
            <section class="panel xl:col-span-5" aria-labelledby="laporan-title">
                <div class="panel-head">
                    <div>
                        <h2 id="laporan-title" class="panel-title">Laporan siswa</h2>
                        <p class="panel-subtitle">Laporan terbaru yang Anda tangani</p>
                    </div>
                    <a href="{{ route('reports.index') }}" class="section-link"
                        >Lihat semua <x-icon name="chevron-right" class="size-4"
                    /></a>
                </div>

                @forelse ($reports as $report)
                    <a href="{{ route('reports.show', $report) }}" class="list-row items-start">
                        <x-avatar :name="$report->siswa?->nama_siswa ?? '?'" size="sm" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-ink-900 truncate text-sm font-semibold">
                                    {{ $report->siswa?->nama_siswa }}
                                </p>
                                <x-badge :status="$report->status_kasus" />
                            </div>
                            <p class="text-ink-500 mt-0.5 text-xs">
                                {{ $report->kode() }} · {{ $report->tanggal_laporan?->translatedFormat('j M Y') }}
                            </p>
                            <p class="text-ink-600 mt-1.5 line-clamp-2 text-[13px] leading-5">
                                {{ $report->isi_laporan }}
                            </p>
                        </div>
                    </a>
                @empty
                    <x-empty-state
                        icon="folder"
                        title="Belum ada laporan"
                        text="Aduan siswa dan laporan yang Anda buat akan muncul di sini."
                        class="rounded-none border-0 shadow-none"
                    />
                @endforelse
            </section>
        </div>

        {{-- Statistik laporan (Chart.js) --}}
        <div class="grid gap-6 xl:grid-cols-12">
            <section class="panel xl:col-span-7" aria-labelledby="tren-title">
                <div class="panel-head">
                    <div>
                        <h2 id="tren-title" class="panel-title">Laporan 6 bulan terakhir</h2>
                        <p class="panel-subtitle">Jumlah laporan yang masuk ke Anda setiap bulan</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="relative h-64">
                        <canvas
                            data-chart="line"
                            data-chart-source="chart-monthly"
                            role="img"
                            aria-label="Grafik garis jumlah laporan per bulan"
                        ></canvas>
                    </div>
                    <table class="sr-only">
                        <caption>
                            Jumlah laporan per bulan
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">Bulan</th>
                                <th scope="col">Laporan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($charts['monthly']['labels'] as $i => $label)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td>{{ $charts['monthly']['values'][$i] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel xl:col-span-5" aria-labelledby="kategori-title">
                <div class="panel-head">
                    <div>
                        <h2 id="kategori-title" class="panel-title">Laporan per kategori</h2>
                        <p class="panel-subtitle">Masalah yang paling sering dilaporkan</p>
                    </div>
                </div>
                <div class="panel-body">
                    @if (count($charts['categories']['values']) > 0)
                        <div
                            class="relative"
                            style="height: {{ max(160, count($charts['categories']['values']) * 40 + 40) }}px"
                        >
                            <canvas
                                data-chart="bar"
                                data-chart-source="chart-categories"
                                role="img"
                                aria-label="Grafik batang jumlah laporan per kategori"
                            ></canvas>
                        </div>
                        <table class="sr-only">
                            <caption>
                                Jumlah laporan per kategori
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col">Kategori</th>
                                    <th scope="col">Laporan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($charts['categories']['labels'] as $i => $label)
                                    <tr>
                                        <td>{{ $label }}</td>
                                        <td>{{ $charts['categories']['values'][$i] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <x-empty-state
                            icon="tag"
                            title="Belum ada data"
                            text="Grafik muncul setelah ada laporan berkategori."
                            class="rounded-none border-0 shadow-none"
                        />
                    @endif
                </div>
            </section>

            <script type="application/json" id="chart-monthly">
                @json($charts['monthly'])
            </script>
            <script type="application/json" id="chart-categories">
                @json($charts['categories'])
            </script>
            <script src="{{ asset('js/chart.umd.js') }}" defer></script>
        </div>

        {{-- Pintasan --}}
        <section aria-labelledby="pintasan-title">
            <h2 id="pintasan-title" class="section-title mb-3">Pintasan</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <a href="{{ route('followups.agenda') }}" class="card card-link flex items-center gap-3.5 p-4">
                    <span class="icon-tile bg-amber-50 text-amber-600"><x-icon name="clipboard" /></span>
                    <span class="min-w-0">
                        <span class="text-ink-900 block text-sm font-semibold">Agenda tindak lanjut</span>
                        <span class="text-ink-500 block truncate text-xs">Terlambat, terjadwal & terlaksana</span>
                    </span>
                </a>
                <a href="{{ route('results.index') }}" class="card card-link flex items-center gap-3.5 p-4">
                    <span class="icon-tile bg-brand-50 text-brand-600"><x-icon name="check-circle" /></span>
                    <span class="min-w-0">
                        <span class="text-ink-900 block text-sm font-semibold">Rekap hasil konsultasi</span>
                        <span class="text-ink-500 block truncate text-xs">Hasil sesi & jadwal evaluasi</span>
                    </span>
                </a>
                <a href="{{ route('reports.create') }}" class="card card-link flex items-center gap-3.5 p-4">
                    <span class="icon-tile bg-brand-50 text-brand-600"><x-icon name="file-text" /></span>
                    <span class="min-w-0">
                        <span class="text-ink-900 block text-sm font-semibold">Buat laporan siswa</span>
                        <span class="text-ink-500 block truncate text-xs">Catat aduan atau temuan baru</span>
                    </span>
                </a>
                <a href="{{ route('students.index') }}" class="card card-link flex items-center gap-3.5 p-4">
                    <span class="icon-tile bg-iris-50 text-iris-600"><x-icon name="users" /></span>
                    <span class="min-w-0">
                        <span class="text-ink-900 block text-sm font-semibold">Data master</span>
                        <span class="text-ink-500 block truncate text-xs">Siswa, Guru BK, Pembimbing Siswa & kategori</span>
                    </span>
                </a>
                <a href="{{ route('reports.export.excel') }}" class="card card-link flex items-center gap-3.5 p-4">
                    <span class="icon-tile bg-sage-50 text-sage-600"><x-icon name="table" /></span>
                    <span class="min-w-0">
                        <span class="text-ink-900 block text-sm font-semibold">Ekspor Excel</span>
                        <span class="text-ink-500 block truncate text-xs">Rekap laporan (.xlsx)</span>
                    </span>
                </a>
                <a href="{{ route('reports.export.pdf') }}" class="card card-link flex items-center gap-3.5 p-4">
                    <span class="icon-tile bg-rose-50 text-rose-600"><x-icon name="download" /></span>
                    <span class="min-w-0">
                        <span class="text-ink-900 block text-sm font-semibold">Ekspor PDF</span>
                        <span class="text-ink-500 block truncate text-xs">Rekap laporan siap cetak</span>
                    </span>
                </a>
            </div>
        </section>
    </div>
</x-layouts.app>
