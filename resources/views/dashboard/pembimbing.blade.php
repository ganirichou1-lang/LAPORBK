{{-- Dashboard Pembimbing Siswa (pembimbing rayon): surat panggilan titipan Guru BK, siswa bimbingan, catatan. --}}
@php
    $user = auth()->user();
    $hour = (int) now()->format('G');
    $greeting = match (true) {
        $hour < 11 => 'Selamat pagi',
        $hour < 15 => 'Selamat siang',
        $hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
    $pad = fn (int $value): string => str_pad((string) $value, 2, '0', STR_PAD_LEFT);
@endphp
<x-layouts.app title="Ruang pembimbing" nav="home" :wide="true" size="full">
    {{-- Sapaan + aksi utama --}}
    <header class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
        <div class="min-w-0">
            <p class="text-ink-500 text-[13px] lg:hidden">{{ now()->translatedFormat('l, j F Y') }}</p>
            <h1 class="text-ink-900 mt-0.5 text-[26px] leading-tight font-extrabold tracking-tight sm:text-[30px]">
                {{ $greeting }}, {{ $user->name }}
            </h1>
            <p class="text-ink-600 mt-1.5 max-w-2xl text-[15px] leading-6">
                Pembimbing Siswa Rayon <b>{{ $mentor?->rayon }}</b> · {{ $studentCount }} siswa bimbingan di
                {{ $rombelCount }} rombel. Teruskan surat panggilan dari Guru BK ke orang tua dan pantau siswa Anda.
            </p>
        </div>
    </header>

    <div class="stagger mt-6 space-y-6 lg:mt-7">
        {{-- Pengingat --}}
        @if ($waitingCount > 0 || $overdueCount > 0)
            <section class="grid gap-3 sm:grid-cols-2" aria-label="Pengingat">
                @if ($waitingCount > 0)
                    <div class="alert alert-warning">
                        <x-icon name="mail" class="mt-0.5 size-5 shrink-0" />
                        <p>
                            <span class="font-semibold">{{ $waitingCount }} surat panggilan baru</span> dari Guru BK
                            menunggu konfirmasi Anda di menu Surat.
                        </p>
                    </div>
                @endif
                @if ($overdueCount > 0)
                    <div class="alert alert-danger">
                        <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                        <p>
                            <span class="font-semibold">{{ $overdueCount }} surat belum diserahkan</span> padahal
                            tanggal panggilannya sudah lewat. Segera hubungi orang tua.
                        </p>
                    </div>
                @endif
            </section>
        @endif

        {{-- Statistik --}}
        <section class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="Ringkasan angka">
            <a href="{{ route('mentees.index') }}" class="stat-tile stat-tile-accent">
                <div class="flex items-start justify-between">
                    <span class="icon-tile size-10 bg-white/15 text-white"><x-icon name="users" /></span>
                    <x-icon name="arrow-up-right" class="size-4 text-white/60" />
                </div>
                <div>
                    <p class="stat-tile-value">{{ $pad($studentCount) }}</p>
                    <p class="stat-tile-label mt-2.5">Siswa bimbingan</p>
                    <p class="stat-tile-hint">Rayon {{ $mentor?->rayon }}</p>
                </div>
            </a>

            <a href="{{ route('referrals.index', ['status' => 'menunggu']) }}" class="stat-tile">
                <div class="flex items-start justify-between">
                    <span class="icon-tile size-10 bg-amber-50 text-amber-600"><x-icon name="inbox" /></span>
                    <x-icon name="arrow-up-right" class="text-ink-300 size-4" />
                </div>
                <div>
                    <p class="stat-tile-value">{{ $pad($waitingCount) }}</p>
                    <p class="stat-tile-label mt-2.5">Surat baru</p>
                    <p class="stat-tile-hint">Menunggu Anda terima</p>
                </div>
            </a>

            <a href="{{ route('referrals.index', ['status' => 'diterima']) }}" class="stat-tile">
                <div class="flex items-start justify-between">
                    <span class="icon-tile bg-iris-50 text-iris-600 size-10"><x-icon name="send" /></span>
                    <x-icon name="arrow-up-right" class="text-ink-300 size-4" />
                </div>
                <div>
                    <p class="stat-tile-value">{{ $pad($undeliveredCount) }}</p>
                    <p class="stat-tile-label mt-2.5">Belum diserahkan</p>
                    <p class="stat-tile-hint">Sudah diterima, belum ke ortu</p>
                </div>
            </a>

            <a href="{{ route('mentees.index', ['kasus' => 'aktif']) }}" class="stat-tile">
                <div class="flex items-start justify-between">
                    <span class="icon-tile size-10 bg-rose-50 text-rose-600"><x-icon name="folder" /></span>
                    <x-icon name="arrow-up-right" class="text-ink-300 size-4" />
                </div>
                <div>
                    <p class="stat-tile-value">{{ $pad($activeCaseStudents) }}</p>
                    <p class="stat-tile-label mt-2.5">Sedang ditangani BK</p>
                    <p class="stat-tile-hint">Siswa dengan laporan aktif</p>
                </div>
            </a>
        </section>

        <div class="grid gap-6 xl:grid-cols-12">
            {{-- Siswa yang sedang ditangani Guru BK --}}
            <section class="panel xl:col-span-5 xl:order-last" aria-labelledby="perhatian-title">
                <div class="panel-head">
                    <div>
                        <h2 id="perhatian-title" class="panel-title">Perlu perhatian</h2>
                        <p class="panel-subtitle">Siswa bimbingan yang kasusnya masih ditangani BK</p>
                    </div>
                    <a href="{{ route('mentees.index', ['kasus' => 'aktif']) }}" class="section-link"
                        >Lihat <x-icon name="chevron-right" class="size-4"
                    /></a>
                </div>

                @forelse ($attention as $student)
                    <a href="{{ route('mentees.show', $student) }}" class="list-row items-center">
                        <x-avatar :name="$student->nama_siswa" size="sm" />
                        <div class="min-w-0 flex-1">
                            <p class="text-ink-900 truncate text-sm font-semibold">{{ $student->nama_siswa }}</p>
                            <p class="text-ink-500 mt-0.5 text-xs">NIS {{ $student->nis }} · {{ $student->rombel }}</p>
                        </div>
                        <x-badge tone="warning" :label="$student->laporan_aktif_count.' laporan aktif'" />
                    </a>
                @empty
                    <x-empty-state
                        icon="heart"
                        title="Semua aman"
                        text="Belum ada siswa bimbingan Anda yang sedang ditangani Guru BK."
                        class="rounded-none border-0 shadow-none"
                    />
                @endforelse
            </section>

            {{-- Catatan pendampingan terbaru --}}
            <section class="panel xl:col-span-7" aria-labelledby="catatan-title">
                <div class="panel-head">
                    <div>
                        <h2 id="catatan-title" class="panel-title">Catatan pendampingan terbaru</h2>
                        <p class="panel-subtitle">Catatan Anda tentang siswa bimbingan (dibaca juga oleh Guru BK)</p>
                    </div>
                </div>

                @forelse ($notes as $note)
                    <a href="{{ route('mentees.show', $note->nis) }}" class="list-row items-start">
                        <x-avatar :name="$note->siswa?->nama_siswa ?? '?'" size="sm" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-ink-900 truncate text-sm font-semibold">{{ $note->siswa?->nama_siswa }}</p>
                                <span class="text-ink-400 shrink-0 text-xs">{{ $note->tanggal_catatan->translatedFormat('j M Y') }}</span>
                            </div>
                            <p class="text-ink-600 mt-1 line-clamp-2 text-[13px] leading-5">{{ $note->isi_catatan }}</p>
                        </div>
                    </a>
                @empty
                    <x-empty-state
                        icon="edit"
                        title="Belum ada catatan"
                        text="Buka profil siswa bimbingan untuk menulis catatan pendampingan pertama."
                        class="rounded-none border-0 shadow-none"
                    />
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
