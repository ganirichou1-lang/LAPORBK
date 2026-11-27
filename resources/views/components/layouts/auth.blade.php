{{-- Layout sederhana untuk halaman lupa/atur ulang kata sandi. --}}
@props(['title' => 'Masuk', 'wide' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="app-body auth-bg">
    <main class="page-enter mx-auto flex min-h-dvh w-full {{ $wide ? 'max-w-xl' : 'max-w-md' }} flex-col px-5 pb-8 pt-[max(1.5rem,env(safe-area-inset-top))] sm:justify-center sm:py-10">
        {{ $slot }}
    </main>
</body>
</html>
