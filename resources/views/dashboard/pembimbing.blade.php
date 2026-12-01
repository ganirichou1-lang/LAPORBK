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

        <div class="hidden shrink-0 gap-2.5 lg:flex">
            <a href="{{ route('mentees.index') }}" class="btn-outline"
                ><x-icon name="users" class="size-4" />Siswa bimbingan</a>
            <a href="{{ route('referrals.index') }}" class="btn-primary"
                ><x-icon name="mail" class="size-4" />Surat masuk</a>
        </div>
    </header>

    <div class="stagger mt-6 space-y-6 lg:mt-7">
        {{-- Pengingat --}}
        @if ($waitingCount > 0 || $overdueCount > 0)
            <section class="grid gap-3 sm:grid-cols-2" aria-label="Pengingat">
                @if ($waitingCount > 0)
                    <a
                        href="{{ route('referrals.index', ['status' => 'menunggu']) }}"
                        class="alert alert-warning transition hover:brightness-[0.98]"
                    >
                        <x-icon name="mail" class="mt-0.5 size-5 shrink-0" />
                        <p>
                            <span class="font-semibold">{{ $waitingCount }} surat panggilan baru</span> dari Guru BK
                            menunggu konfirmasi Anda. Buka surat masuk →
                        </p>
                    </a>
                @endif
                @if ($overdueCount > 0)
                    <a
                        href="{{ route('referrals.index') }}"
                        class="alert alert-danger transition hover:brightness-[0.98]"
                    >
                        <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                        <p>
                            <span class="font-semibold">{{ $overdueCount }} surat belum diserahkan</span> padahal
                            tanggal panggilannya sudah lewat. Segera hubungi orang tua →
                        </p>
                    </a>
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
            {{-- Surat panggilan yang perlu diteruskan --}}
            <section class="panel xl:col-span-7" aria-labelledby="surat-title">
                <div class="panel-head">
                    <div>
                        <h2 id="surat-title" class="panel-title">Surat panggilan orang tua</h2>
                        <p class="panel-subtitle">Titipan Guru BK yang belum sampai ke orang tua</p>
                    </div>
                    <a href="{{ route('referrals.index') }}" class="section-link"
                        >Semua surat <x-icon name="chevron-right" class="size-4"
                    /></a>
                </div>

                @forelse ($referrals as $referral)
                    @php($student = $referral->laporan?->siswa)
                    @php($late = $referral->tanggal_panggilan->isPast())
                    <article class="list-row list-row-hover flex-wrap items-start sm:flex-nowrap sm:items-center">
                        <x-avatar :name="$student?->nama_siswa ?? '?'" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="text-ink-900 truncate text-[15px] font-semibold">
                                    {{ $student?->nama_siswa ?? 'Siswa' }}
                                </p>
                                <x-badge :status="$referral->status_rujukan" class="sm:hidden" />
                            </div>
                            <p class="muted truncate">
                                {{ $student?->rombel }} · {{ $referral->surat?->nomor_surat }} · dari
                                {{ $referral->laporan?->guruBk?->nama_guru ?? 'Guru BK' }}
                            </p>
                            <p class="mt-2 inline-flex max-w-full items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs {{ $late ? 'bg-rose-50 text-rose-700' : 'bg-surface text-ink-600' }}">
                                <x-icon name="calendar" class="size-3.5 shrink-0" />
                                <span class="truncate">
                                    Panggilan {{ $referral->tanggal_panggilan->translatedFormat('D, j M Y · H.i') }}{{ $late ? ' · sudah lewat' : '' }}
                                </span>
                            </p>
                        </div>
                        <div class="flex w-full items-center gap-3 pl-14.5 sm:w-auto sm:flex-col sm:items-end sm:gap-2 sm:pl-0">
                            <x-badge :status="$referral->status_rujukan" class="hidden sm:inline-flex" />
                            <a
                                href="{{ route('referrals.index') }}#rujukan-{{ $referral->id_rujukan }}"
                                class="btn-soft btn-sm"
                            >
                                {{ $referral->status_rujukan === \App\Enums\StatusRujukan::Menunggu ? 'Terima surat' : 'Tandai diserahkan' }}
                                <x-icon name="arrow-right" class="size-4" />
                            </a>
                        </div>
                    </article>
                @empty
                    <x-empty-state
                        icon="check-circle"
                        title="Semua surat sudah diteruskan"
                        text="Surat panggilan orang tua dari Guru BK untuk siswa rayon Anda akan muncul di sini."
                        class="rounded-none border-0 shadow-none"
                    />
                @endforelse
            </section>

            {{-- Siswa yang sedang ditangani Guru BK --}}
            <section class="panel xl:col-span-5" aria-labelledby="perhatian-title">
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
        </div>

        <div class="grid gap-6 xl:grid-cols-12">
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

            {{-- Pintasan --}}
            <section class="xl:col-span-5" aria-labelledby="pintasan-title">
                <h2 id="pintasan-title" class="section-title mb-3">Pintasan</h2>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                    <a href="{{ route('referrals.index') }}" class="card card-link flex items-center gap-3.5 p-4">
                        <span class="icon-tile bg-amber-50 text-amber-600"><x-icon name="mail" /></span>
                        <span class="min-w-0">
                            <span class="text-ink-900 block text-sm font-semibold">Surat masuk</span>
                            <span class="text-ink-500 block truncate text-xs">
                                {{ $deliveredThisMonth }} surat diserahkan ke orang tua bulan ini
                            </span>
                        </span>
                    </a>
                    <a href="{{ route('mentees.index') }}" class="card card-link flex items-center gap-3.5 p-4">
                        <span class="icon-tile bg-brand-50 text-brand-600"><x-icon name="users" /></span>
                        <span class="min-w-0">
                            <span class="text-ink-900 block text-sm font-semibold">Siswa bimbingan per rombel</span>
                            <span class="text-ink-500 block truncate text-xs">Riwayat BK & catatan pendampingan</span>
                        </span>
                    </a>
                    <a href="{{ route('notifications.index') }}" class="card card-link flex items-center gap-3.5 p-4">
                        <span class="icon-tile bg-iris-50 text-iris-600"><x-icon name="bell" /></span>
                        <span class="min-w-0">
                            <span class="text-ink-900 block text-sm font-semibold">Notifikasi</span>
                            <span class="text-ink-500 block truncate text-xs">Kabar terbaru dari Guru BK</span>
                        </span>
                    </a>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
