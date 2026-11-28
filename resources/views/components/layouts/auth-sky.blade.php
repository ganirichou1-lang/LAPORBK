{{--
    Layout halaman masuk & daftar: langit + awan bergerak, kartu terbelah (ilustrasi maskot | formulir).
    $panelTitle: daftar kata besar di panel ilustrasi. $mood: 'wave' (melambai) atau 'hello'.
--}}
@props(['title' => 'Masuk', 'panelTitle' => [], 'panelText' => null, 'mood' => 'hello', 'wide' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
    <link
        rel="stylesheet"
        href="https://fonts.bunny.net/css?family=space-grotesk:500,600,700|jetbrains-mono:500&display=swap"
    />
</head>
<body class="au-body" data-auth>
    {{-- Filter awan (sama dengan halaman muka) --}}
    <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
        <filter id="lp-cloud-back" x="-50%" y="-50%" width="200%" height="200%">
            <feTurbulence type="fractalNoise" baseFrequency="0.012" numOctaves="4" seed="7" />
            <feDisplacementMap in="SourceGraphic" scale="170" />
        </filter>
        <filter id="lp-cloud-mid" x="-50%" y="-50%" width="200%" height="200%">
            <feTurbulence type="fractalNoise" baseFrequency="0.014" numOctaves="3" seed="21" />
            <feDisplacementMap in="SourceGraphic" scale="150" />
        </filter>
    </svg>

    <div class="au-sky" aria-hidden="true">
        @include('partials.landing.clouds', ['variant' => 'auth'])
        @foreach ([[8, 14, '3.4s', '0s'], [26, 8, '4s', '1.4s'], [72, 12, '3.2s', '.7s'], [90, 30, '4.4s', '2.1s'], [60, 6, '3.8s', '2.8s']] as [$left, $top, $t, $d])
            <span class="lp-sparkle" style="left: {{ $left }}%; top: {{ $top }}%; --t: {{ $t }}; --d: {{ $d }}"></span>
        @endforeach
    </div>

    <a href="{{ route('welcome') }}" class="au-back">
        <x-icon name="arrow-left" class="size-4" /><span class="hidden sm:inline">Kembali ke beranda</span>
    </a>

    <main class="au-stage">
        <div class="au-card {{ $wide ? 'au-card-wide' : '' }}">
            {{-- Panel ilustrasi --}}
            <aside class="au-panel" aria-hidden="true">
                <div class="au-panel-sun"></div>
                <div class="au-panel-cloud au-panel-cloud-a"></div>
                <div class="au-panel-cloud au-panel-cloud-b"></div>

                <div class="au-chip au-chip-a">
                    <span class="au-chip-icon bg-brand-600 text-white"><x-icon name="bell" class="size-3.5" /></span
                    >Laporanmu sudah dibaca
                </div>
                <div class="au-chip au-chip-b">
                    <span class="au-chip-icon bg-[#d6f65e] text-[#0d1b33]"><x-icon name="lock" class="size-3.5" /></span
                    >Rahasia &amp; aman
                </div>

                @include('partials.auth.mascot', ['mood' => $mood])

                <div class="au-hill"></div>
                <p class="au-panel-title">
                    @foreach ($panelTitle as $i => $word)
                        <span style="--i: {{ $i }}">{{ $word }}</span>
                    @endforeach
                </p>
                @if ($panelText)
                    <p class="au-panel-text">{{ $panelText }}</p>
                @endif
            </aside>

            {{-- Formulir --}}
            <section class="au-form">{{ $slot }}</section>
        </div>
    </main>
</body>
</html>
