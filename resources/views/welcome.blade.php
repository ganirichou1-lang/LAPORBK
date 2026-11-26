<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => 'SMK Wikrama Bogor'])
    <style>
        @keyframes heroEntrance {
            0% {
                opacity: 0;
                transform: translateY(22px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes heroScaleIn {
            0% {
                opacity: 0;
                transform: scale(0.93) translateY(12px);
            }
            100% {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }
        .hero-badge-anim {
            animation: heroScaleIn 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .hero-title-anim {
            opacity: 0;
            animation: heroEntrance 0.85s cubic-bezier(0.16, 1, 0.3, 1) 0.12s forwards;
        }
        .hero-desc-anim {
            opacity: 0;
            animation: heroEntrance 0.85s cubic-bezier(0.16, 1, 0.3, 1) 0.25s forwards;
        }
        .hero-cta-anim {
            opacity: 0;
            animation: heroEntrance 0.85s cubic-bezier(0.16, 1, 0.3, 1) 0.38s forwards;
        }
        .hero-trust-anim {
            opacity: 0;
            animation: heroEntrance 0.85s cubic-bezier(0.16, 1, 0.3, 1) 0.52s forwards;
        }
    </style>
</head>
<body class="app-body">
    <a href="#utama" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:shadow-lg">Lewati ke konten</a>

    {{-- Header --}}
    <header class="sticky top-0 z-40 border-b border-line/80 bg-white/95 backdrop-blur">
        <div class="flex w-full items-center justify-between px-6 py-3.5 sm:px-10 lg:px-14">
            <x-logo :href="route('welcome')" />

            <nav class="hidden items-center gap-1.5 md:flex" aria-label="Bagian halaman">
                <a href="#cara-kerja" class="rounded-xl px-4 py-2 text-[15px] font-semibold text-ink-700 transition hover:bg-brand-50 hover:text-brand-700">Cara kerja</a>
                <a href="#layanan" class="rounded-xl px-4 py-2 text-[15px] font-semibold text-ink-700 transition hover:bg-brand-50 hover:text-brand-700">Layanan</a>
                <a href="#privasi" class="rounded-xl px-4 py-2 text-[15px] font-semibold text-ink-700 transition hover:bg-brand-50 hover:text-brand-700">Privasi</a>
            </nav>

            <div class="flex items-center gap-2.5 sm:gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary min-h-11 px-5 text-[15px] font-semibold shadow-sm">Buka dashboard</a>
                    <form method="POST" action="{{ route('logout') }}" data-allow-resubmit>@csrf
                        <button type="submit" class="btn-outline min-h-11 px-5 text-[15px] font-semibold">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn-outline min-h-11 px-6 text-[15px] font-semibold">Masuk</a>
                    <a href="{{ route('register') }}" class="btn-primary min-h-11 px-6 text-[15px] font-semibold shadow-sm hidden sm:inline-flex">Daftar siswa</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="utama">
        {{-- Hero --}}
        <section class="relative mx-auto max-w-4xl px-5 pb-24 pt-16 sm:px-8 sm:pb-32 sm:pt-24 text-center flex flex-col items-center">
            {{-- Ambient Glow Dekoratif --}}
            <div class="pointer-events-none absolute inset-x-0 -top-24 -z-10 flex justify-center overflow-hidden [mask-image:radial-gradient(ellipse_at_center,transparent_20%,black)]" aria-hidden="true">
                <div class="h-[28rem] w-[52rem] flex-none bg-gradient-to-tr from-brand-200/50 via-brand-100/40 to-transparent blur-3xl"></div>
            </div>

            <div class="hero-badge-anim inline-flex items-center gap-2 rounded-full border border-brand-200/80 bg-white px-4 py-2 text-xs sm:text-[13px] font-semibold text-brand-700 shadow-sm transition hover:border-brand-300">
                <x-icon name="heart" class="size-4 text-brand-600" />
                <span>Layanan Bimbingan dan Konseling · SMK Wikrama Bogor</span>
            </div>

            <h1 class="hero-title-anim mt-7 text-4xl font-extrabold tracking-tight text-ink-900 sm:text-6xl lg:text-[4.35rem] leading-[1.12]">
                Ceritamu berarti.<br class="hidden sm:inline">
                <span class="text-brand-600">Kamu tidak sendiri.</span>
            </h1>

            <p class="hero-desc-anim mt-6 max-w-2xl text-base leading-relaxed text-ink-600 sm:text-xl sm:leading-8">
                Ruang aman untuk bertanya, bercerita, dan mendapatkan pendampingan dari Guru BK SMK Wikrama Bogor.
            </p>

            <div class="hero-cta-anim mt-9 flex w-full flex-col items-center justify-center gap-3.5 sm:w-auto sm:flex-row">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary min-h-12 w-full px-7 text-base shadow-md transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg sm:w-auto">
                        Buka dashboard {{ auth()->user()->isGuruBk() ? 'Guru BK' : 'siswa' }}<x-icon name="arrow-right" class="size-4.5" />
                    </a>
                @else
                    <a href="{{ route('register') }}" class="btn-primary min-h-12 w-full px-7 text-base shadow-md transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg sm:w-auto">
                        Buat akun siswa<x-icon name="arrow-right" class="size-4.5" />
                    </a>
                    <a href="{{ route('login') }}" class="btn-outline min-h-12 w-full px-7 text-base transition-all duration-200 hover:-translate-y-0.5 sm:w-auto">
                        Saya sudah punya akun
                    </a>
                @endauth
            </div>

            {{-- Kartu Jaminan Keamanan & Kerahasiaan --}}
            <div class="hero-trust-anim mt-16 sm:mt-20 flex w-full max-w-xl flex-col items-center gap-3 rounded-2xl border border-emerald-200/90 bg-gradient-to-b from-white via-white to-emerald-50/50 p-5 sm:p-6 shadow-[0_10px_35px_-12px_rgba(16,185,129,0.18)] backdrop-blur transition hover:border-emerald-300">
                <div class="flex items-center gap-2.5 text-emerald-800">
                    <span class="grid size-8 place-items-center rounded-xl bg-emerald-600 text-white shadow-sm">
                        <x-icon name="shield-check" class="size-4.5" />
                    </span>
                    <span class="text-sm sm:text-base font-bold tracking-tight">Kerahasiaan Terjamin & Aman</span>
                </div>
                <p class="text-xs sm:text-sm leading-relaxed text-ink-600 max-w-md">
                    Cerita dan konsultasimu dijaga kerahasiaannya secara profesional oleh Guru BK SMK Wikrama Bogor.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-4 pt-1.5 text-xs font-semibold text-emerald-700">
                    <span class="flex items-center gap-1.5"><x-icon name="check" class="size-3.5 text-emerald-600" /> Ruang Privat</span>
                    <span class="flex items-center gap-1.5"><x-icon name="check" class="size-3.5 text-emerald-600" /> Tanpa Penghakiman</span>
                    <span class="flex items-center gap-1.5"><x-icon name="check" class="size-3.5 text-emerald-600" /> Pendampingan Tulus</span>
                </div>
            </div>
        </section>

        {{-- Cara kerja: urutan nyata, sehingga memakai nomor --}}
        <section id="cara-kerja" class="border-y border-line bg-white">
            <div class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-20">
                <div class="max-w-2xl">
                    <h2 class="text-3xl font-bold tracking-tight text-ink-900 sm:text-4xl">Tiga langkah untuk mulai didampingi</h2>
                    <p class="mt-3 text-base leading-7 text-ink-600">Tidak perlu antre di ruang BK. Semua dimulai dari ponselmu.</p>
                </div>

                <ol class="mt-10 grid gap-5 md:grid-cols-3">
                    @foreach ([
                        ['Ajukan konsultasi', 'Pilih Guru BK, tulis topik singkat, lalu tentukan tanggal dan jam yang masih kosong. Bisa online maupun tatap muka.'],
                        ['Guru BK mengonfirmasi', 'Guru BK menerima pengajuanmu atau mengusulkan waktu lain. Statusnya bisa kamu pantau kapan saja.'],
                        ['Bercerita dan tindak lanjut', 'Ngobrol lewat ruang chat privat atau bertemu langsung. Setelah sesi, kamu mendapat catatan langkah yang bisa dicoba.'],
                    ] as $i => [$title, $text])
                        <li class="rounded-2xl border border-line bg-surface p-6">
                            <span class="grid size-10 place-items-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ $i + 1 }}</span>
                            <h3 class="mt-5 text-lg font-semibold text-ink-900">{{ $title }}</h3>
                            <p class="mt-2 text-[15px] leading-7 text-ink-600">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Layanan --}}
        <section id="layanan" class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-20">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-bold tracking-tight text-ink-900 sm:text-4xl">Dibuat untuk siswa dan Guru BK</h2>
                <p class="mt-3 text-base leading-7 text-ink-600">Satu aplikasi, dua tampilan. Masing-masing hanya melihat yang memang menjadi bagiannya.</p>
            </div>

            <div class="mt-10 grid gap-5 lg:grid-cols-2">
                <article class="rounded-3xl border border-line bg-white p-7">
                    <h3 class="text-xl font-bold text-ink-900">Untuk siswa</h3>
                    <ul class="mt-5 space-y-4">
                        @foreach ([
                            ['calendar', 'Jadwal konsultasi yang jelas', 'Pilih jam kosong Guru BK dan lihat status pengajuanmu: menunggu, berlangsung, selesai.'],
                            ['message', 'Ruang chat privat', 'Bercerita dengan nyaman. Percakapan hanya bisa dibuka olehmu dan Guru BK yang dituju.'],
                            ['clipboard', 'Catatan setelah konsultasi', 'Rangkuman pembicaraan dan langkah kecil yang bisa dicoba, bisa diunduh kapan saja.'],
                            ['file-text', 'Laporan pribadi', 'Sampaikan masalah yang sulit diceritakan langsung, lengkap dengan kategorinya.'],
                        ] as [$icon, $title, $text])
                            <li class="flex gap-4">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-5" /></span>
                                <div><h4 class="font-semibold text-ink-900">{{ $title }}</h4><p class="mt-0.5 text-sm leading-6 text-ink-600">{{ $text }}</p></div>
                            </li>
                        @endforeach
                    </ul>
                </article>

                <article class="rounded-3xl bg-brand-600 p-7 text-white">
                    <h3 class="text-xl font-bold">Untuk Guru BK</h3>
                    <ul class="mt-5 space-y-4">
                        @foreach ([
                            ['calendar', 'Atur jadwal dan slot', 'Terima, ubah waktu, atau batalkan pengajuan dari satu halaman kalender.'],
                            ['folder', 'Kelola laporan dan aduan', 'Tinjau aduan siswa atau catat laporan tentang siswa, lalu tentukan kategori dan tindak lanjutnya.'],
                            ['check-circle', 'Linimasa tindak lanjut', 'Catat setiap tindakan dan hasilnya agar pendampingan berkesinambungan.'],
                            ['users', 'Status siap mendampingi', 'Tandai dirimu online agar siswa tahu kapan Guru BK bisa dihubungi.'],
                        ] as [$icon, $title, $text])
                            <li class="flex gap-4">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white/15 text-white"><x-icon :name="$icon" class="size-5" /></span>
                                <div><h4 class="font-semibold">{{ $title }}</h4><p class="mt-0.5 text-sm leading-6 text-white/80">{{ $text }}</p></div>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-7 rounded-2xl bg-white/10 px-4 py-3 text-sm leading-6 text-white/90">Akun Guru BK dibuat oleh admin sekolah, bukan lewat pendaftaran mandiri.</p>
                </article>
            </div>
        </section>

        {{-- Privasi --}}
        <section id="privasi" class="border-t border-line bg-white">
            <div class="mx-auto grid max-w-6xl items-center gap-10 px-5 py-16 sm:px-8 sm:py-20 lg:grid-cols-[0.9fr_1.1fr]">
                <div>
                    <span class="grid size-12 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-icon name="shield-check" class="size-6" /></span>
                    <h2 class="mt-5 text-3xl font-bold tracking-tight text-ink-900 sm:text-4xl">Yang kamu ceritakan tidak keluar dari ruang ini</h2>
                    <p class="mt-3 text-base leading-7 text-ink-600">Privasi bukan fitur tambahan. Itu dasar dari cara Ruang BK dibangun.</p>
                </div>
                <ul class="grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['Akses laporan yang terbatas', 'Aduan dan laporan hanya dapat dilihat siswa terkait serta Guru BK yang ditugaskan.'],
                        ['Akses sesuai peran', 'Siswa tidak bisa membuka data siswa lain, dan akun Guru BK tidak bisa didaftarkan sembarang orang.'],
                        ['Sesi yang aman', 'Kata sandi disimpan terenkripsi dan percobaan masuk yang berulang dibatasi otomatis.'],
                        ['Catatan milikmu', 'Hasil konsultasi hanya tampil untukmu dan bisa kamu unduh sendiri.'],
                    ] as [$title, $text])
                        <li class="rounded-2xl border border-line bg-surface p-5">
                            <h3 class="font-semibold text-ink-900">{{ $title }}</h3>
                            <p class="mt-1.5 text-sm leading-6 text-ink-600">{{ $text }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Ajakan --}}
        @guest
            <section class="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-20">
                <div class="flex flex-col items-start justify-between gap-6 rounded-3xl bg-ink-900 px-7 py-10 text-white sm:px-12 md:flex-row md:items-center">
                    <div class="max-w-xl">
                        <h2 class="text-3xl font-bold tracking-tight">Satu langkah kecil bisa membawa perubahan.</h2>
                        <p class="mt-2 text-white/70">Buat akun siswa dan ajukan konsultasi pertamamu hari ini.</p>
                    </div>
                    <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
                        <a href="{{ route('register') }}" class="btn-white min-h-12 px-6">Buat akun siswa</a>
                        <a href="{{ route('login') }}" class="btn min-h-12 border border-white/25 px-6 text-white hover:bg-white/10">Masuk</a>
                    </div>
                </div>
            </section>
        @endguest
    </main>

    <footer class="border-t border-line bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-3 px-5 py-6 text-[13px] text-ink-500 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <span>© {{ date('Y') }} Ruang BK · SMK Wikrama Bogor</span>
            <span>Tempat aman untuk didengar dan bertumbuh.</span>
        </div>
    </footer>
</body>
</html>
