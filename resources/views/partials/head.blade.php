{{-- Isi <head> bersama: meta, font, dan aset Vite. --}}
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
<meta name="theme-color" content="#f4f6fa" />
<meta name="color-scheme" content="light" />
<meta name="csrf-token" content="{{ csrf_token() }}" />
<meta
    name="description"
    content="Ruang BK SMK Wikrama Bogor — layanan bimbingan dan konseling yang aman dan rahasia."
/>
<link rel="icon" href="{{ asset('images/smk-wikrama-logo.png') }}" type="image/png" />
<link rel="preconnect" href="https://fonts.bunny.net" crossorigin />
<link rel="stylesheet" href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" />
<title>{{ $title ?? 'Ruang BK' }} · Ruang BK</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
