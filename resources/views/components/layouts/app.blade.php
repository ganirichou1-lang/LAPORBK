{{-- Layout utama setelah masuk: sidebar, topbar (lonceng notifikasi), navigasi ponsel, pesan flash. --}}
{{-- $sky: true untuk menampilkan latar langit + awan bergerak (seperti halaman masuk), dipakai di dashboard. --}}
@props(['title' => 'Ruang BK', 'nav' => null, 'wide' => false, 'size' => null, 'sky' => false])
@php
    $user = auth()->user();
    $isTeacher = $user?->isGuruBk() ?? false;
    $isMentor = $user?->isPembimbing() ?? false;
    $roleLabel = $user?->role?->label() ?? 'Siswa';

    /* Ikon khusus untuk beberapa menu agar tidak kembar (Laporan & Master sama-sama "folder"). */
    $iconOverrides = ['master' => 'tag'];

    /* Siswa: tampilkan "Laporan" sebagai menu tersendiri (route reports.index sudah ada). */
    $menuItems = collect($navItems ?? []);
    if ($user?->isSiswa() && ! $menuItems->contains('key', 'reports')) {
        $menuItems = $menuItems->flatMap(fn (array $item) => $item['key'] === 'schedule'
            ? [$item, ['key' => 'reports', 'label' => 'Laporan', 'icon' => 'file-text', 'href' => route('reports.index')]]
            : [$item]);
    }
    $activeKey = ($user?->isSiswa() && request()->routeIs('reports.*')) ? 'reports' : $nav;
    $unread = (int) ($unreadCount ?? 0);

    /* Angka lencana pada menu: pesan belum dibaca, atau "count" dari NavigationComposer (mis. surat menunggu PS). */
    $menuItems = $menuItems->map(fn (array $item): array => $item + [
        'badge' => $item['key'] === 'messages' ? $unread : (int) ($item['count'] ?? 0),
    ]);

    $mainItems = $menuItems->reject(fn (array $item) => in_array($item['key'], ['master', 'profile'], true));
    $manageItems = $menuItems->where('key', 'master');
    $accountItems = $menuItems->where('key', 'profile');

    /* Lebar konten: "full" untuk dashboard; "wide" & default untuk halaman yang belum dirombak. */
    $maxWidth = match (true) {
        $size === 'full' => 'max-w-7xl',
        (bool) $wide => 'max-w-4xl',
        default => 'max-w-2xl',
    };

    $teacherProfile = $isTeacher ? $user->guruBk : null;
    $teacherOnline = $teacherProfile?->isOnline() ?? false;
    $mentorProfile = $isMentor ? $user->pembimbing : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body
    class="app-body {{ $sky ? 'app-body-sky' : '' }}"
    @if ($teacherProfile) data-presence-url="{{ route('presence.heartbeat') }}" @endif
>
    {{-- ===================== Latar langit & awan (khusus dashboard) ===================== --}}
    @if ($sky)
        {{-- Lapisan langit ringan: awan statis dari gradasi (tanpa filter SVG) + kilau kecil.
             Format awan: [kiri (vw), atas (vh), lebar (px), transparansi]. --}}
        <div class="app-sky" aria-hidden="true">
            @foreach ([[-6, 4, 520, 0.7], [62, 10, 600, 0.6], [-10, 72, 760, 0.95], [30, 80, 820, 1], [70, 70, 780, 0.95]] as [$x, $y, $w, $a])
                <span
                    class="app-sky-cloud"
                    style="--x: {{ $x }}vw; --y: {{ $y }}vh; --w: {{ $w }}px; --a: {{ $a }}"
                ></span>
            @endforeach
            @foreach ([[34, 9, '3.4s', '0s'], [58, 5, '4s', '1.4s'], [88, 22, '4.4s', '2.1s']] as [$left, $top, $t, $d])
                <span
                    class="lp-sparkle"
                    style="left: {{ $left }}%; top: {{ $top }}%; --t: {{ $t }}; --d: {{ $d }}"
                ></span>
            @endforeach
        </div>
    @endif

    <a
        href="#konten"
        class="focus:shadow-float sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold"
    >Lewati ke konten</a>

    {{-- ===================== Sidebar (desktop) ===================== --}}
    <aside class="sidebar" aria-label="Navigasi samping">
        <div class="sidebar-brand">
            <x-logo />
        </div>

        <nav class="sidebar-scroll" aria-label="Navigasi utama">
            <div>
                <p class="side-group-label">Menu</p>
                <ul class="space-y-1">
                    @foreach ($mainItems as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                class="side-link"
                                @if ($activeKey === $item['key']) aria-current="page" @endif
                            >
                                <x-icon :name="$iconOverrides[$item['key']] ?? $item['icon']" />
                                <span class="truncate">{{ $item['label'] }}</span>
                                @if ($item['badge'] > 0)
                                    <span
                                        class="side-count"
                                        aria-label="{{ $item['badge'] }} {{ $item['key'] === 'messages' ? 'pesan belum dibaca' : 'menunggu tindakan' }}"
                                    >{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if ($manageItems->isNotEmpty())
                <div>
                    <p class="side-group-label">Kelola</p>
                    <ul class="space-y-1">
                        @foreach ($manageItems as $item)
                            <li>
                                <a
                                    href="{{ $item['href'] }}"
                                    class="side-link"
                                    @if ($activeKey === $item['key']) aria-current="page" @endif
                                >
                                    <x-icon :name="$iconOverrides[$item['key']] ?? $item['icon']" />
                                    <span class="truncate">Data master</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($accountItems->isNotEmpty())
                <div>
                    <p class="side-group-label">Akun</p>
                    <ul class="space-y-1">
                        @foreach ($accountItems as $item)
                            <li>
                                <a
                                    href="{{ $item['href'] }}"
                                    class="side-link"
                                    @if ($activeKey === $item['key']) aria-current="page" @endif
                                >
                                    <x-icon :name="$item['icon']" />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </nav>

        <div class="sidebar-foot">
            @if ($teacherProfile)
                {{-- Status layanan Guru BK: otomatis online saat website dibuka, offline saat ditutup (tanpa tombol) --}}
                <div class="border-line bg-surface/70 flex items-center gap-3 rounded-2xl border p-3">
                    <span class="relative">
                        <x-avatar :name="$user->name" size="sm" />
                        <span class="presence-dot {{ $teacherOnline ? 'bg-sage-500' : 'bg-ink-300' }}"></span>
                    </span>
                    <div class="min-w-0 flex-1 leading-tight">
                        <p class="text-ink-900 text-[13px] font-semibold">
                            {{ $teacherOnline ? 'Online' : 'Offline' }}
                        </p>
                        <p class="text-ink-500 mt-0.5 truncate text-[11.5px]">
                            {{ $teacherOnline ? 'Siap mendampingi' : 'Tidak menerima sesi baru' }}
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
            @elseif ($mentorProfile)
                {{-- Pembimbing Siswa: rayon yang dipegang + pintasan surat panggilan --}}
                <div class="bg-brand-50 rounded-2xl p-4">
                    <span class="text-brand-600 grid size-9 place-items-center rounded-xl bg-white shadow-sm"
                        ><x-icon name="shield" class="size-4.5"
                    /></span>
                    <p class="text-ink-900 mt-3 text-sm font-bold">Rayon {{ $mentorProfile->rayon }}</p>
                    <p class="text-ink-600 mt-1 text-xs leading-5">
                        Surat panggilan dari Guru BK sampai ke orang tua lewat Anda.
                    </p>
                    <a href="{{ route('referrals.index') }}" class="btn-primary btn-sm btn-block mt-3.5"
                        >Lihat surat masuk</a>
                </div>
            @elseif ($user?->isSiswa())
                <div class="bg-brand-50 rounded-2xl p-4">
                    <span class="text-brand-600 grid size-9 place-items-center rounded-xl bg-white shadow-sm"
                        ><x-icon name="heart" class="size-4.5"
                    /></span>
                    <p class="text-ink-900 mt-3 text-sm font-bold">Butuh teman bicara?</p>
                    <p class="text-ink-600 mt-1 text-xs leading-5">
                        Ceritakan yang kamu rasakan. Kami siap mendengarkan.
                    </p>
                    <a href="{{ route('consultations.create') }}" class="btn-primary btn-sm btn-block mt-3.5"
                        >Ajukan konsultasi</a>
                </div>
            @endif
        </div>
    </aside>

    <div class="app-shell">
        {{-- ===================== Topbar ===================== --}}
        <header class="topbar">
            <div class="topbar-inner">
                <div class="min-w-0 lg:hidden">
                    <x-logo />
                </div>

                <div class="hidden min-w-0 lg:block">
                    <p class="text-ink-900 truncate text-[15px] font-bold tracking-tight">{{ $title }}</p>
                    <p class="text-ink-500 mt-0.5 text-xs">{{ now()->translatedFormat('l, j F Y') }}</p>
                </div>

                <div class="ml-auto flex items-center gap-2 sm:gap-3">
                    @php $notificationTotal = (int) ($notificationCount ?? 0); @endphp
                    <a
                        href="{{ route('notifications.index') }}"
                        class="icon-btn"
                        aria-label="Notifikasi{{ $notificationTotal > 0 ? ' ('.$notificationTotal.' belum dibaca)' : '' }}"
                    >
                        <x-icon name="bell" class="size-5" />
                        @if ($notificationTotal > 0)
                            <span class="nav-badge">{{ $notificationTotal > 9 ? '9+' : $notificationTotal }}</span>
                        @endif
                    </a>

                    @if ($user)
                        <details class="dropdown" data-dropdown>
                            <summary class="dropdown-trigger" aria-label="Menu akun">
                                <x-avatar :name="$user->name" size="sm" />
                                <span class="hidden max-w-40 text-left leading-tight sm:block">
                                    <span class="text-ink-900 block truncate text-[13px] font-semibold">{{ $user->name }}</span>
                                    <span class="text-ink-500 block text-[11.5px]">{{ $roleLabel }}</span>
                                </span>
                                <x-icon name="chevron-down" class="dropdown-chevron" />
                            </summary>

                            <div class="dropdown-menu">
                                <div class="px-3 pt-2 pb-2.5">
                                    <p class="text-ink-900 truncate text-sm font-semibold">{{ $user->name }}</p>
                                    <p class="text-ink-500 truncate text-xs">{{ $user->email }}</p>
                                </div>
                                <div class="bg-line mx-1.5 mb-1.5 h-px"></div>
                                <a href="{{ route('profile.show') }}" class="dropdown-item"
                                    ><x-icon name="user" />Profil & kata sandi</a>
                                @unless ($isMentor)
                                    <a href="{{ route('messages.index') }}" class="dropdown-item">
                                        <x-icon name="message" />Pesan
                                        @if ($unread > 0)
                                            <span class="nav-count ml-auto">{{ $unread }}</span>
                                        @endif
                                    </a>
                                @endunless
                                <div class="bg-line mx-1.5 my-1.5 h-px"></div>
                                <form method="POST" action="{{ route('logout') }}" data-allow-resubmit>
                                    @csrf
                                    <button type="submit" class="dropdown-item dropdown-item-danger">
                                        <x-icon name="log-out" />Keluar
                                    </button>
                                </form>
                            </div>
                        </details>
                    @endif
                </div>
            </div>
        </header>

        {{-- ===================== Konten ===================== --}}
        <main
            id="konten"
            class="page-enter mx-auto w-full flex-1 px-4 pb-28 pt-5 sm:px-6 sm:pt-6 lg:px-10 lg:pb-14 lg:pt-8 {{ $maxWidth }}"
        >
            @if (session('status'))
                <div class="alert alert-success" role="status">
                    <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0" />
                    <p>{{ session('status') }}</p>
                </div>
            @endif

            @if (session('warning'))
                <div class="alert alert-warning" role="alert">
                    <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                    <p>{{ session('warning') }}</p>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                    <div>
                        <p class="font-semibold">Ada data yang perlu diperbaiki.</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach (collect($errors->all())->unique() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    {{-- ===================== Navigasi bawah (ponsel & tablet) ===================== --}}
    <nav class="bottom-nav" aria-label="Navigasi utama (ponsel)">
        <div class="bottom-nav-inner">
            @foreach ($menuItems as $item)
                <a
                    href="{{ $item['href'] }}"
                    class="bottom-nav-link"
                    @if ($activeKey === $item['key']) aria-current="page" @endif
                >
                    <span class="nav-pill">
                        <x-icon :name="$iconOverrides[$item['key']] ?? $item['icon']" class="size-5.5" />
                        @if ($item['badge'] > 0)
                            <span class="nav-badge">{{ $item['badge'] > 9 ? '9+' : $item['badge'] }}</span>
                        @endif
                    </span>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
</body>
</html>
