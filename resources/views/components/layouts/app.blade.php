@props(['title' => 'Ruang BK', 'nav' => null, 'wide' => false])
@php($user = auth()->user())
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="app-body">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:shadow-float">Lewati ke konten</a>

    {{-- Konten utama — TANPA sidebar di semua ukuran layar --}}
    <div class="flex min-h-dvh flex-col">
        <main id="konten" class="page-enter mx-auto w-full flex-1 px-4 pb-28 pt-[max(1rem,env(safe-area-inset-top))] sm:px-6 {{ $wide ? 'max-w-2xl' : 'max-w-lg' }}">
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

    {{-- Bottom Navigation — tampil di semua layar --}}
    <nav class="bottom-nav" aria-label="Navigasi utama">
        <div class="bottom-nav-inner">
            @foreach ($navItems as $item)
                @php($isActive = ($nav === $item['key']))
                <a href="{{ $item['href'] }}"
                   class="bottom-nav-link"
                   @if ($isActive) aria-current="page" @endif>
                    <span class="nav-pill">
                        <x-icon :name="$item['icon']" class="size-6" />
                        @if ($item['key'] === 'messages' && $unreadCount > 0)
                            <span class="nav-badge">{{ $unreadCount }}</span>
                        @endif
                    </span>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
        {{-- Home indicator bar --}}
        <div class="mx-auto mb-2 h-1 w-32 rounded-full bg-ink-900/40"></div>
    </nav>
</body>
</html>
