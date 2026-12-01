{{-- Halaman muka (landing page): hero langit + cincin kartu 3D, layanan, alur, privasi, FAQ. --}}
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    @include('partials.head', ['title' => 'Layanan BK SMK Wikrama Bogor'])
    <link
        rel="stylesheet"
        href="https://fonts.bunny.net/css?family=space-grotesk:400,500,600,700|jetbrains-mono:400,500&display=swap"
    />
</head>
@php
    $user = auth()->user();
    $navItems = [['#tentang', 'Tentang'], ['#layanan', 'Layanan'], ['#alur', 'Alur'], ['#privasi', 'Privasi'], ['#faq', 'FAQ']];
    $headlineTop = ['Ruang', 'aman', 'untuk', 'bercerita'];
    $headlineBottom = ['dan', 'bertumbuh', 'bersama', 'BK'];
    $services = [
        ['calendar', 'Konsultasi terjadwal', 'Pilih Guru BK, tanggal, dan jam yang masih kosong. Bisa online maupun tatap muka.', 'bg-brand-50 text-brand-600'],
        ['message', 'Ruang chat privat', 'Bercerita dengan nyaman. Percakapan hanya terbuka untukmu dan Guru BK yang dituju.', 'bg-iris-50 text-iris-600'],
        ['file-text', 'Laporan & aduan rahasia', 'Laporkan perundungan atau masalah lain, lengkap dengan lampiran foto atau PDF sebagai bukti.', 'bg-rose-50 text-rose-600'],
        ['clipboard', 'Tindak lanjut terpantau', 'Setiap tindakan Guru BK tercatat di linimasa, lengkap dengan riwayat perubahan status.', 'bg-amber-50 text-amber-600'],
        ['bell', 'Notifikasi & pengingat', 'Tahu saat laporanmu dibaca, diproses, atau selesai — plus pengingat H-1 jadwal konsultasi.', 'bg-sage-50 text-sage-600'],
        ['check-circle', 'Hasil yang bisa diunduh', 'Rangkuman sesi dan langkah kecil yang bisa dicoba, tersimpan rapi dan bisa diunduh.', 'bg-brand-50 text-brand-600'],
    ];
    $steps = [
        ['user', 'Buat akun siswa', 'Daftar dengan NIS dan email sekolah. Cukup sekali.'],
        ['send', 'Ajukan atau laporkan', 'Pilih jadwal konsultasi, atau kirim laporan beserta buktinya.'],
        ['message', 'Didampingi Guru BK', 'Ngobrol lewat chat privat atau bertemu langsung di ruang BK.'],
        ['check-circle', 'Pantau hasilnya', 'Lihat tindak lanjut, hasil, dan notifikasi setiap perkembangan.'],
    ];
    $faqs = [
        ['Apakah ceritaku bisa dibaca siswa lain?', 'Tidak. Laporan, chat, dan hasil konsultasi hanya bisa dibuka olehmu dan Guru BK yang kamu tuju. Siswa lain tidak memiliki akses sama sekali.'],
        ['Apakah aku harus datang ke ruang BK?', 'Tidak harus. Saat mengajukan konsultasi kamu bisa memilih online (lewat ruang chat) atau tatap muka di ruang BK sesuai jam yang tersedia.'],
        ['Bagaimana jika aku melihat teman dirundung?', 'Buat laporan, pilih kategori yang sesuai, dan lampirkan bukti seperti tangkapan layar. Guru BK akan membaca, memproses, dan kamu akan menerima notifikasi setiap perkembangannya.'],
        ['Bagaimana aku tahu laporanku sudah ditangani?', 'Setiap laporan punya status Baru → Dibaca → Diproses → Selesai, lengkap dengan riwayat waktunya. Saat selesai, kamu bisa membuka halaman hasil laporan.'],
        ['Aku lupa kata sandi, bagaimana?', 'Gunakan tautan "Lupa kata sandi" di halaman masuk. Tautan atur ulang akan dikirim ke email yang terdaftar.'],
    ];
@endphp
<body class="lp-body lp-no-js" data-landing>
    <script>
        document.body.classList.remove('lp-no-js');
    </script>
    <a
        href="#utama"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[70] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:shadow-lg"
    >Lewati ke konten</a>

    <div class="lp-progress" aria-hidden="true"></div>

    {{-- Definisi filter awan (turbulensi SVG) --}}
    <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
        <filter id="lp-cloud-back" x="-50%" y="-50%" width="200%" height="200%">
            <feTurbulence type="fractalNoise" baseFrequency="0.012" numOctaves="4" seed="7" />
            <feDisplacementMap in="SourceGraphic" scale="170" />
        </filter>
        <filter id="lp-cloud-mid" x="-50%" y="-50%" width="200%" height="200%">
            <feTurbulence type="fractalNoise" baseFrequency="0.014" numOctaves="3" seed="21" />
            <feDisplacementMap in="SourceGraphic" scale="150" />
        </filter>
        <filter id="lp-cloud-front" x="-50%" y="-50%" width="200%" height="200%">
            <feTurbulence type="fractalNoise" baseFrequency="0.016" numOctaves="3" seed="42" />
            <feDisplacementMap in="SourceGraphic" scale="120" />
        </filter>
    </svg>

    {{-- ===================== Navigasi ===================== --}}
    <header class="lp-nav" data-nav>
        <a
            href="{{ route('welcome') }}"
            class="group flex items-center gap-2.5"
            aria-label="Ruang BK SMK Wikrama Bogor"
        >
            <span class="grid size-10 place-items-center rounded-xl bg-white p-1 shadow-sm transition-transform duration-500 group-hover:scale-105 group-hover:rotate-[-8deg]">
                <img
                    src="{{ asset('images/smk-wikrama-logo.png') }}"
                    alt="Logo SMK Wikrama Bogor"
                    class="size-full object-contain"
                />
            </span>
            <span class="leading-tight">
                <span class="lp-brand-name block">Ruang BK</span>
                <span class="block text-[11px] font-medium opacity-75">SMK Wikrama Bogor</span>
            </span>
        </a>

        <nav class="hidden items-center lg:flex" aria-label="Bagian halaman">
            @foreach ($navItems as [$href, $label])
                <a href="{{ $href }}" class="lp-nav-link" data-nav-link>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            @auth
                <a
                    href="{{ route('dashboard') }}"
                    class="lp-btn lp-btn-lime hidden min-h-10 pl-5 sm:inline-flex"
                    data-magnetic
                >
                    Dashboard <span class="lp-btn-arrow size-8"><x-icon name="arrow-up-right" class="size-4" /></span>
                </a>
            @else
                <a href="{{ route('login') }}" class="lp-nav-link hidden sm:inline-flex">Masuk</a>
                <a
                    href="{{ route('register') }}"
                    class="lp-btn lp-btn-lime hidden min-h-10 pl-5 sm:inline-flex"
                    data-magnetic
                >
                    Daftar siswa
                    <span class="lp-btn-arrow size-8"><x-icon name="arrow-up-right" class="size-4" /></span>
                </a>
            @endauth
            <button
                type="button"
                class="relative z-[60] grid size-11 place-items-center rounded-full bg-white/20 backdrop-blur lg:hidden"
                data-menu-toggle
                aria-expanded="false"
                aria-controls="lp-menu"
                aria-label="Buka menu"
            >
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10" /></svg>
            </button>
        </div>
    </header>

    {{-- Menu layar penuh untuk ponsel & tablet --}}
    <div id="lp-menu" class="lp-menu lg:hidden" data-menu>
        @foreach ($navItems as $i => [$href, $label])
            <a
                href="{{ $href }}"
                style="--i: {{ $i }}"
                class="lp-display border-line text-ink-900 flex items-center justify-between border-b py-4 text-3xl font-semibold"
            >
                {{ $label }} <x-icon name="arrow-right" class="text-ink-300 size-6" />
            </a>
        @endforeach
        <div class="mt-6 grid gap-3">
            @auth
                <a href="{{ route('dashboard') }}" style="--i: 6" class="lp-btn lp-btn-ink w-full">Buka dashboard</a>
            @else
                <a href="{{ route('register') }}" style="--i: 6" class="lp-btn lp-btn-ink w-full"
                    >Daftar sebagai siswa</a>
                <a href="{{ route('login') }}" style="--i: 7" class="lp-btn lp-btn-ghost w-full"
                    >Saya sudah punya akun</a>
            @endauth
        </div>
    </div>

    <main id="utama">
        {{-- ===================== Hero ===================== --}}
        <section class="lp-hero" data-hero aria-labelledby="hero-title">
            <div class="lp-glow" aria-hidden="true"></div>
            @include('partials.landing.clouds', ['variant' => 'hero'])

            @foreach ([[12, 18, '3.2s', '0s'], [22, 72, '4s', '1.2s'], [35, 30, '3.6s', '.6s'], [64, 22, '4.4s', '2s'], [78, 64, '3s', '.3s'], [88, 26, '3.8s', '1.6s'], [50, 12, '4.2s', '2.6s']] as [$left, $top, $t, $d])
                <span
                    class="lp-sparkle"
                    style="left: {{ $left }}%; top: {{ $top }}%; --t: {{ $t }}; --d: {{ $d }}"
                    aria-hidden="true"
                ></span>
            @endforeach

            <div class="relative z-[5] mx-auto flex max-w-6xl flex-col items-center px-5 pt-28 text-center sm:pt-36 lg:pt-36">
                <p
                    class="lp-enter lp-mono inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-2 text-[10.5px] text-white ring-1 ring-white/30 backdrop-blur sm:text-[11px]"
                    style="--d: 0.05s"
                >
                    <span class="relative flex size-2"
                        ><span
                            class="absolute inline-flex size-full animate-ping rounded-full bg-[#d6f65e] opacity-75"
                        ></span
                        ><span class="relative inline-flex size-2 rounded-full bg-[#d6f65e]"></span
                    ></span>
                    Layanan Bimbingan &amp; Konseling
                </p>

                <h1
                    id="hero-title"
                    class="lp-display mt-6 text-[2.5rem] leading-[1.02] font-medium text-balance text-white sm:text-[3.6rem] lg:text-[4.6rem]"
                >
                    <span class="block">
                        @foreach ($headlineTop as $i => $word)
                            <span class="lp-word" style="--i: {{ $i }}">{{ $word }}</span
                            >{{ $loop->last ? '' : ' ' }}
                        @endforeach
                    </span>
                    <span class="block text-white/75">
                        @foreach ($headlineBottom as $i => $word)
                            <span class="lp-word" style="--i: {{ $i + 4 }}">{{ $word }}</span
                            >{{ $loop->last ? '' : ' ' }}
                        @endforeach
                    </span>
                </h1>

                <p class="lp-enter mt-6 max-w-xl text-[15px] leading-7 text-white/90 sm:text-base" style="--d: 0.75s">
                    Ajukan konsultasi, kirim laporan secara rahasia, dan pantau setiap tindak lanjutnya bersama Guru BK
                    SMK Wikrama Bogor &mdash; semua dari satu tempat.
                </p>

                <div
                    class="lp-enter mt-8 flex w-full flex-col items-center justify-center gap-3 sm:w-auto sm:flex-row"
                    style="--d: 0.9s"
                >
                    @auth
                        <a
                            href="{{ route('dashboard') }}"
                            class="lp-btn lp-btn-lime w-full pl-6 sm:w-auto"
                            data-magnetic
                        >
                            Buka dashboard {{ $user->isSiswa() ? 'siswa' : $user->role->label() }}
                            <span class="lp-btn-arrow"><x-icon name="arrow-up-right" class="size-4" /></span>
                        </a>
                    @else
                        <a href="#alur" class="lp-btn lp-btn-dark w-full sm:w-auto" data-magnetic>Lihat cara kerja</a>
                        <a
                            href="{{ route('register') }}"
                            class="lp-btn lp-btn-lime w-full pl-6 sm:w-auto"
                            data-magnetic
                        >
                            Mulai sekarang
                            <span class="lp-btn-arrow"><x-icon name="arrow-up-right" class="size-4" /></span>
                        </a>
                    @endauth
                </div>
            </div>

            {{-- Cincin kartu 3D --}}
            <div class="lp-enter relative z-[4] mt-10 sm:mt-12" style="--d: 1.1s">
                <div class="lp-ring-stage" data-ring aria-label="Pratinjau fitur Ruang BK" role="img">
                    <div class="lp-ring-tilt">
                        <div class="lp-ring" style="--n: 12">
                            @include('partials.landing.ring-cards')
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="lp-enter text-ink-700 relative z-[5] mx-auto mt-4 flex max-w-3xl flex-wrap items-center justify-center gap-x-5 gap-y-2 px-5 pb-14 text-[13px] font-semibold"
                style="--d: 1.35s"
            >
                @foreach (['Rahasia', 'Tanpa penghakiman', 'Didampingi Guru BK'] as $promise)
                    <span class="inline-flex items-center gap-1.5"
                        ><span class="grid size-5 place-items-center rounded-full bg-[#d6f65e] text-[#0d1b33]"
                            ><x-icon name="check" class="size-3" /></span
                        >{{ $promise }}</span>
                @endforeach
                @if ($stats['guru_online'] > 0)
                    <span class="text-sage-700 inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 shadow-sm">
                        <span class="relative flex size-2"
                            ><span
                                class="bg-sage-400 absolute inline-flex size-full animate-ping rounded-full opacity-75"
                            ></span
                            ><span class="bg-sage-500 relative inline-flex size-2 rounded-full"></span
                        ></span>
                        {{ $stats['guru_online'] }} Guru BK sedang online
                    </span>
                @endif
            </div>
        </section>

        {{-- ===================== Strip berjalan ===================== --}}
        <section class="space-y-2 py-8 sm:py-10" aria-label="Kategori dan layanan">
            <div class="lp-marquee" style="--lp-speed: 45s">
                <div class="lp-marquee-track">
                    @foreach ([1, 2] as $copy)
                        @foreach ($categories as $category)
                            <span class="lp-chip" @if ($copy === 2) aria-hidden="true" @endif
                                ><x-icon name="tag" class="size-5" />{{ $category }}</span>
                        @endforeach
                    @endforeach
                </div>
            </div>
            <div class="lp-marquee lp-marquee-reverse" style="--lp-speed: 55s">
                <div class="lp-marquee-track">
                    @foreach ([1, 2] as $copy)
                        @foreach ([['calendar', 'Konsultasi online'], ['users', 'Tatap muka'], ['message', 'Chat privat'], ['file-text', 'Lampiran bukti'], ['bell', 'Notifikasi'], ['book', 'Buku kasus'], ['clipboard', 'Surat panggilan'], ['shield-check', 'Akses terbatas']] as [$icon, $label])
                            <span class="lp-chip" @if ($copy === 2) aria-hidden="true" @endif
                                ><x-icon :name="$icon" class="size-5" />{{ $label }}</span>
                        @endforeach
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===================== Tentang ===================== --}}
        <section id="tentang" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-14 sm:px-8 sm:py-20">
            <p class="lp-label lp-mono justify-center text-center" style="display: flex">Tentang Ruang BK</p>
            <h2
                class="lp-display mx-auto mt-5 max-w-4xl text-center text-[2rem] leading-[1.12] font-medium sm:text-5xl lg:text-[3.4rem]"
                data-fill
            >
                @foreach (explode(' ', 'Pendamping digital yang membuat layanan BK') as $word)
                    <span class="lp-fill-word">{{ $word }}</span>
                @endforeach
                <span class="lp-pill-icon bg-brand-500 text-white"><x-icon name="heart" class="size-[0.5em]" /></span>
                @foreach (explode(' ', 'lebih dekat, lebih cepat, dan') as $word)
                    <span class="lp-fill-word">{{ $word }}</span>
                @endforeach
                <span class="lp-pill-icon bg-[#d6f65e] text-[#0d1b33]"
                    ><x-icon name="shield-check" class="size-[0.5em]"
                /></span>
                @foreach (explode(' ', 'jauh lebih aman') as $word)
                    <span class="lp-fill-word">{{ $word }}</span
                    >{{ $loop->last ? '' : ' ' }}
                @endforeach
            </h2>

            {{-- Bento statistik (angka langsung dari sistem) --}}
            <div class="mt-12 grid gap-4 sm:mt-16 sm:gap-5 md:grid-cols-2 lg:grid-cols-3">
                <article
                    class="lp-card lp-tilt min-h-[22rem] text-white lg:row-span-2"
                    data-tilt
                    data-reveal
                    style="background: linear-gradient(170deg, #1f7fe0, #5aaef6 55%, #bfe3ff)"
                >
                    <div
                        class="absolute top-24 -right-10 h-24 w-56 rounded-full bg-white/50 blur-2xl"
                        aria-hidden="true"
                    ></div>
                    <div
                        class="absolute top-44 -left-12 h-20 w-48 rounded-full bg-white/40 blur-2xl"
                        aria-hidden="true"
                    ></div>
                    <div class="relative flex items-start justify-between">
                        <p class="lp-mono text-[11px] font-semibold">Guru BK</p>
                        <span class="text-brand-600 grid size-10 place-items-center rounded-xl bg-white shadow-sm"
                            ><x-icon name="users" class="size-5"
                        /></span>
                    </div>
                    <div
                        class="relative mx-auto mt-6 grid size-28 place-items-center rounded-[2rem] bg-white/90 p-4 shadow-xl"
                        style="animation: lp-bob 6s ease-in-out infinite"
                    >
                        <img src="{{ asset('images/smk-wikrama-logo.png') }}" alt="" class="size-full object-contain" />
                    </div>
                    <div class="text-ink-900 absolute inset-x-4 bottom-4 rounded-2xl bg-white p-5 shadow-lg">
                        <p class="lp-display text-5xl font-medium">
                            <span data-count="{{ $stats['guru'] }}">{{ number_format($stats['guru'], 0, ',', '.') }}</span>
                        </p>
                        <p class="text-ink-600 mt-2 text-[13px] leading-5">
                            Guru BK siap mendampingi siswa SMK Wikrama Bogor.
                        </p>
                    </div>
                </article>

                <article
                    class="lp-card lp-tilt bg-surface min-h-[22rem] lg:row-span-2"
                    data-tilt
                    data-reveal
                    style="--d: 120ms"
                >
                    <p class="text-ink-600 text-[13px] font-semibold">Ruang privat</p>
                    <p class="lp-display mt-3 text-6xl font-medium">1 : 1</p>
                    <p class="text-ink-600 mt-3 max-w-xs text-[14px] leading-6">
                        Percakapan hanya antara kamu dan Guru BK yang kamu pilih. Tidak ada orang lain di ruangan ini.
                    </p>
                    <div class="mt-8 space-y-2.5">
                        <p
                            class="w-fit max-w-[85%] rounded-2xl rounded-bl-md bg-white px-4 py-2.5 text-[13px] shadow-sm"
                            data-reveal
                            style="--d: 300ms"
                        >
                            Aku bingung harus cerita ke siapa…
                        </p>
                        <p
                            class="bg-brand-600 ml-auto w-fit max-w-[85%] rounded-2xl rounded-br-md px-4 py-2.5 text-[13px] text-white shadow-sm"
                            data-reveal
                            style="--d: 600ms"
                        >
                            Ceritakan pelan-pelan, Ibu dengarkan.
                        </p>
                        <p
                            class="lp-typing text-ink-400 inline-flex w-fit gap-1 rounded-full bg-white px-4 py-3 shadow-sm"
                            data-reveal
                            style="--d: 900ms; font-size: 13px"
                        >
                            <span></span><span></span><span></span>
                        </p>
                    </div>
                </article>

                <article class="lp-card lp-tilt bg-[#d6f65e] text-[#0d1b33]" data-tilt data-reveal style="--d: 240ms">
                    <p class="text-[13px] font-semibold">Laporan ditangani</p>
                    <p class="lp-display mt-4 text-6xl font-medium">
                        <span data-count="{{ $stats['laporan_selesai'] }}">{{ number_format($stats['laporan_selesai'], 0, ',', '.') }}</span>
                    </p>
                    <p class="mt-6 text-[14px] leading-6">
                        laporan siswa sudah selesai ditangani sampai tuntas, lengkap dengan kesimpulannya.
                    </p>
                </article>

                <article
                    class="lp-card lp-tilt flex items-center justify-between bg-[#0d1b33] text-white"
                    data-tilt
                    data-reveal
                    style="--d: 360ms"
                >
                    <div>
                        <p class="text-[13px] font-semibold text-white/70">Sesi konsultasi selesai</p>
                        <p class="mt-1 text-[12px] text-white/50">
                            dari
                            <span data-count="{{ $stats['siswa'] }}">{{ number_format($stats['siswa'], 0, ',', '.') }}</span>
                            siswa terdaftar
                        </p>
                    </div>
                    <p class="lp-display text-5xl font-medium">
                        <span data-count="{{ $stats['konsultasi_selesai'] }}">{{ number_format($stats['konsultasi_selesai'], 0, ',', '.') }}</span>
                    </p>
                </article>
            </div>
            <p class="text-ink-400 mt-4 text-center text-xs">Angka diambil langsung dari sistem Ruang BK.</p>
        </section>

        {{-- ===================== Layanan ===================== --}}
        <section id="layanan" class="bg-surface/70 scroll-mt-24 py-16 sm:py-24">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-end">
                    <div data-reveal="left">
                        <p class="lp-label lp-mono">Layanan</p>
                        <h2 class="lp-display mt-4 max-w-2xl text-[2rem] leading-[1.1] font-medium sm:text-5xl">
                            Semua yang kamu butuhkan untuk <span class="lp-gradient-text">didampingi</span>
                        </h2>
                    </div>
                    <p class="text-ink-600 max-w-sm text-[15px] leading-7" data-reveal="right">
                        Dari pengajuan pertama sampai hasil akhir, setiap langkah tercatat rapi dan bisa kamu pantau.
                    </p>
                </div>

                <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5">
                    @foreach ($services as $i => [$icon, $title, $text, $tone])
                        <article
                            class="lp-card lp-tilt lp-spot border-line border bg-white"
                            data-tilt
                            data-reveal
                            style="--d: {{ ($i % 3) * 110 }}ms"
                        >
                            <span class="lp-icon-tile {{ $tone }}"><x-icon :name="$icon" class="size-6" /></span>
                            <h3 class="mt-6 text-lg font-bold tracking-tight">{{ $title }}</h3>
                            <p class="text-ink-600 mt-2 text-[14px] leading-6">{{ $text }}</p>
                            <span class="lp-mono text-ink-300 absolute top-6 right-6 text-[11px]">0{{ $i + 1 }}</span>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===================== Dua peran ===================== --}}
        <section id="peran" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-16 sm:px-8 sm:py-24">
            <div class="text-center" data-reveal>
                <p class="lp-label lp-mono justify-center" style="display: flex">Satu aplikasi, dua peran</p>
                <h2 class="lp-display mx-auto mt-4 max-w-2xl text-[2rem] leading-[1.1] font-medium sm:text-5xl">
                    Masing-masing hanya melihat yang menjadi bagiannya
                </h2>
            </div>

            <div class="mt-10 flex justify-center" data-reveal>
                <div class="lp-tabs" role="tablist" aria-label="Pilih peran" data-tabs data-active="0">
                    <span class="lp-tab-indicator" aria-hidden="true"></span>
                    <button
                        type="button"
                        role="tab"
                        id="tab-siswa"
                        aria-selected="true"
                        aria-controls="panel-siswa"
                        class="lp-tab"
                    >
                        Untuk siswa
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-guru"
                        aria-selected="false"
                        aria-controls="panel-guru"
                        tabindex="-1"
                        class="lp-tab"
                    >
                        Untuk Guru BK
                    </button>
                </div>
            </div>

            @foreach ([
                ['siswa', 'Didengar tanpa harus antre', [
                    ['calendar', 'Jadwal yang jelas', 'Lihat jam kosong Guru BK dan status pengajuanmu kapan saja.'],
                    ['message', 'Chat privat', 'Bercerita dengan nyaman dari ponselmu sendiri.'],
                    ['file-text', 'Laporan + bukti', 'Kirim laporan beserta foto atau PDF, aman dan rahasia.'],
                    ['bell', 'Selalu tahu perkembangannya', 'Notifikasi saat laporan dibaca, diproses, dan selesai.'],
                ], 'bg-white border border-line', 'bg-brand-50 text-brand-600'],
                ['guru', 'Semua kasus dalam satu tempat', [
                    ['folder', 'Kelola laporan & tindak lanjut', 'Proses aduan, catat tindakan, dan selesaikan dengan kesimpulan.'],
                    ['book', 'Buku kasus siswa', 'Riwayat lengkap per siswa, siap diekspor ke PDF.'],
                    ['clipboard', 'Surat panggilan otomatis', 'Buat surat panggilan orang tua yang langsung tercatat.'],
                    ['calendar', 'Atur & blokir jadwal', 'Terima pengajuan, dan tutup jadwal saat rapat atau cuti.'],
                ], 'bg-[#0d1b33] text-white', 'bg-white/10 text-[#d6f65e]'],
            ] as $index => [$key, $headline, $items, $panelTone, $iconTone])
                <div
                    id="panel-{{ $key }}"
                    role="tabpanel"
                    aria-labelledby="tab-{{ $key }}"
                    class="lp-panel {{ $index === 0 ? 'is-active' : '' }} mt-8 gap-5 lg:grid-cols-[0.9fr_1.1fr]"
                >
                    <div class="lp-card {{ $panelTone }} flex flex-col justify-between gap-8 p-8">
                        <div>
                            <p class="lp-mono text-[11px] {{ $index === 0 ? 'text-brand-600' : 'text-[#d6f65e]' }}">
                                {{ $index === 0 ? 'Siswa' : 'Guru BK' }}
                            </p>
                            <h3 class="lp-display mt-3 text-3xl leading-tight font-medium sm:text-4xl">
                                {{ $headline }}
                            </h3>
                        </div>
                        @guest
                            @if ($index === 0)
                                <a href="{{ route('register') }}" class="lp-btn lp-btn-ink w-fit" data-magnetic
                                    >Daftar sebagai siswa <x-icon name="arrow-right" class="size-4"
                                /></a>
                            @else
                                <p class="text-[13px] leading-6 text-white/60">
                                    Akun Guru BK dibuat oleh Guru BK lain melalui menu Data master, bukan lewat
                                    pendaftaran mandiri.
                                </p>
                            @endif
                        @endguest
                    </div>
                    <ul class="grid gap-4 sm:grid-cols-2">
                        @foreach ($items as $i => [$icon, $title, $text])
                            <li
                                class="lp-card lp-spot border-line border bg-white p-5"
                                style="animation: lp-fade-up .6s cubic-bezier(.16,1,.3,1) {{ $i * 80 }}ms both"
                            >
                                <span
                                    class="lp-icon-tile size-11 {{ $index === 0 ? 'bg-brand-50 text-brand-600' : 'bg-[#0d1b33] text-[#d6f65e]' }}"
                                    ><x-icon :name="$icon" class="size-5"
                                /></span>
                                <h4 class="mt-4 font-bold">{{ $title }}</h4>
                                <p class="text-ink-600 mt-1 text-[13.5px] leading-6">{{ $text }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </section>

        {{-- ===================== Alur ===================== --}}
        <section id="alur" class="border-line scroll-mt-24 border-y bg-white py-16 sm:py-24">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="max-w-2xl" data-reveal>
                    <p class="lp-label lp-mono">Cara kerja</p>
                    <h2 class="lp-display mt-4 text-[2rem] leading-[1.1] font-medium sm:text-5xl">
                        Empat langkah untuk mulai didampingi
                    </h2>
                </div>

                <ol class="relative mt-14 grid gap-10 lg:grid-cols-4 lg:gap-6" data-steps>
                    <span
                        class="lp-steps-line top-2 bottom-2 left-[1.35rem] w-[3px] lg:top-[1.35rem] lg:right-[calc(25%-1.5rem)] lg:bottom-auto lg:left-[1.5rem] lg:h-[3px] lg:w-auto"
                        aria-hidden="true"
                    ></span>
                    @foreach ($steps as $i => [$icon, $title, $text])
                        <li class="lp-step relative flex gap-5 lg:block" data-reveal style="--d: {{ $i * 120 }}ms">
                            <span
                                class="lp-step-dot border-line relative z-[1] grid size-12 shrink-0 place-items-center rounded-full border"
                                ><x-icon :name="$icon" class="size-5"
                            /></span>
                            <div class="lg:mt-6">
                                <p class="lp-mono text-brand-600 text-[11px]">Langkah {{ $i + 1 }}</p>
                                <h3 class="mt-1.5 text-lg font-bold">{{ $title }}</h3>
                                <p class="text-ink-600 mt-1.5 text-[14px] leading-6">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- ===================== Privasi ===================== --}}
        <section id="privasi" class="lp-night scroll-mt-24 overflow-hidden py-16 text-white sm:py-24">
            <div class="mx-auto grid max-w-6xl items-center gap-14 px-5 sm:px-8 lg:grid-cols-[0.85fr_1.15fr]">
                <div
                    class="relative mx-auto grid size-56 place-items-center sm:size-72"
                    data-reveal="zoom"
                    aria-hidden="true"
                >
                    <span class="lp-orbit"><span class="lp-orbit-dot"></span></span>
                    <span class="lp-pulse"></span>
                    <span class="lp-pulse" style="--d: 1.1s"></span>
                    <span class="lp-pulse" style="--d: 2.2s"></span>
                    <span class="relative grid size-28 place-items-center rounded-[2rem] bg-[#d6f65e] text-[#0d1b33] shadow-[0_0_60px_-10px_rgba(214,246,94,0.7)] sm:size-32">
                        <x-icon name="shield-check" class="size-14" />
                    </span>
                </div>
                <div>
                    <div data-reveal>
                        <p class="lp-mono text-[11.5px] text-[#d6f65e]">Privasi</p>
                        <h2 class="lp-display mt-4 text-[2rem] leading-[1.1] font-medium sm:text-5xl">
                            Yang kamu ceritakan tidak keluar dari ruang ini
                        </h2>
                    </div>
                    <ul class="mt-10 grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            ['lock', 'Akses terbatas', 'Laporan dan chat hanya terbuka untukmu dan Guru BK yang ditugaskan.'],
                            ['users', 'Sesuai peran', 'Siswa tidak bisa membuka data siswa lain, dan akun Guru BK tidak bisa didaftarkan sembarang orang.'],
                            ['file-text', 'Bukti disimpan privat', 'Lampiran tidak bisa dibuka lewat tautan langsung, hanya oleh pihak terkait.'],
                            ['shield', 'Sesi yang aman', 'Kata sandi terenkripsi dan percobaan masuk berulang dibatasi otomatis.'],
                        ] as $i => [$icon, $title, $text])
                            <li
                                class="lp-card lp-tilt rounded-2xl bg-white/[0.06] p-5 ring-1 ring-white/10 backdrop-blur"
                                data-tilt
                                data-reveal
                                style="--d: {{ $i * 100 }}ms"
                            >
                                <span class="grid size-10 place-items-center rounded-xl bg-white/10 text-[#d6f65e]"
                                    ><x-icon :name="$icon" class="size-5"
                                /></span>
                                <h3 class="mt-4 font-bold">{{ $title }}</h3>
                                <p class="mt-1.5 text-[13.5px] leading-6 text-white/65">{{ $text }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        {{-- ===================== FAQ ===================== --}}
        <section
            id="faq"
            class="mx-auto grid max-w-6xl scroll-mt-24 gap-10 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-[0.8fr_1.2fr]"
        >
            <div data-reveal="left">
                <p class="lp-label lp-mono">Pertanyaan umum</p>
                <h2 class="lp-display mt-4 text-[2rem] leading-[1.1] font-medium sm:text-5xl">
                    Masih ragu? Wajar kok.
                </h2>
                <p class="text-ink-600 mt-4 max-w-sm text-[15px] leading-7">
                    Berikut jawaban untuk hal yang paling sering ditanyakan siswa sebelum mulai.
                </p>
            </div>
            <div class="space-y-3">
                @foreach ($faqs as $i => [$question, $answer])
                    <div
                        class="lp-faq-item {{ $i === 0 ? 'is-open' : '' }}"
                        data-faq
                        data-reveal
                        style="--d: {{ $i * 70 }}ms"
                    >
                        <h3>
                            <button
                                type="button"
                                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-[15px] font-bold sm:px-6"
                                aria-expanded="{{ $i === 0 ? 'true' : 'false' }}"
                                aria-controls="faq-{{ $i }}"
                            >
                                {{ $question }}
                                <span
                                    class="lp-faq-plus bg-surface grid size-8 shrink-0 place-items-center rounded-full"
                                    ><x-icon name="plus" class="size-4"
                                /></span>
                            </button>
                        </h3>
                        <div id="faq-{{ $i }}" class="lp-faq-body">
                            <div class="overflow-hidden">
                                <p class="text-ink-600 px-5 pb-5 text-[14px] leading-7 sm:px-6">{{ $answer }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ===================== Ajakan ===================== --}}
        <section class="px-2 pb-2 sm:px-3 sm:pb-3">
            <div
                class="lp-hero relative !m-0 grid !min-h-0 place-items-center px-5 py-20 text-center sm:py-28"
                data-reveal="zoom"
            >
                @include('partials.landing.clouds', ['variant' => 'cta'])
                <div class="relative z-[5] max-w-2xl">
                    <h2 class="lp-display text-[2.2rem] leading-[1.05] font-medium text-white sm:text-6xl">
                        Tidak perlu menunggu masalah membesar.
                    </h2>
                    <p class="mx-auto mt-5 max-w-md text-[15px] leading-7 text-white/90">
                        Mulai dari satu cerita kecil. Guru BK SMK Wikrama Bogor siap mendengarkan.
                    </p>
                    <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                        @auth
                            <a href="{{ route('dashboard') }}" class="lp-btn lp-btn-lime pl-6" data-magnetic
                                >Buka dashboard
                                <span class="lp-btn-arrow"><x-icon name="arrow-up-right" class="size-4" /></span
                            ></a>
                        @else
                            <a href="{{ route('register') }}" class="lp-btn lp-btn-lime pl-6" data-magnetic
                                >Daftar sebagai siswa
                                <span class="lp-btn-arrow"><x-icon name="arrow-up-right" class="size-4" /></span
                            ></a>
                            <a href="{{ route('login') }}" class="lp-btn lp-btn-dark" data-magnetic
                                >Saya sudah punya akun</a>
                        @endauth
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- ===================== Footer ===================== --}}
    <footer class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-6 px-5 py-10 sm:flex-row sm:px-8">
        <x-logo :href="route('welcome')" />
        <nav
            class="text-ink-600 flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm font-semibold"
            aria-label="Tautan bawah"
        >
            @foreach ($navItems as [$href, $label])
                <a href="{{ $href }}" class="hover:text-brand-700 transition">{{ $label }}</a>
            @endforeach
        </nav>
        <p class="text-ink-400 text-xs">&copy; {{ now()->year }} Ruang BK &middot; SMK Wikrama Bogor</p>
    </footer>

    <button
        type="button"
        class="lp-to-top lp-btn lp-btn-ink size-12 !min-h-12 !px-0"
        data-to-top
        aria-label="Kembali ke atas"
    >
        <x-icon name="arrow-up-right" class="size-5 -rotate-45" />
    </button>
</body>
</html>
