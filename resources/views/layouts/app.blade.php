{{-- Pembungkus lama yang meneruskan ke komponen layout utama. --}}
<x-layouts.app :title="$title ?? 'Ruang BK'" :nav="$nav ?? 'home'" :wide="true">
    @yield('content')
</x-layouts.app>
