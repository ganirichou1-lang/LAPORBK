{{--
    Lapisan awan bergerak. Setiap awan dibuat dari elemen ber-box-shadow yang diberi filter turbulensi SVG
    (lihat <svg> definisi filter di welcome.blade.php). Posisi memakai satuan vw agar ikut lebar layar.
    $variant: 'hero' (penuh) atau 'cta' (lebih ringkas).
--}}
@php
    $isHero = ($variant ?? 'hero') === 'hero';
    $layers = ($variant ?? null) === 'auth'
        ? [
            ['back', '95s', 0, [[-8, 250, 560, 180, 70, 0.75], [70, 230, 600, 190, 70, 0.7]]],
            ['mid', '75s', 0, [[-12, 420, 640, 210, 55, 1], [40, 460, 600, 200, 55, 0.95], [82, 420, 620, 210, 55, 1]]],
        ]
        : ($isHero
        ? [
            ['back', '90s', 14, [[-5, 60, 520, 170, 70, 0.7], [30, 20, 460, 150, 70, 0.55], [62, 50, 540, 170, 70, 0.65], [90, 10, 420, 150, 70, 0.55]]],
            ['mid', '70s', 28, [[-8, 210, 560, 190, 55, 0.95], [24, 260, 520, 170, 55, 0.9], [55, 220, 600, 200, 55, 0.95], [86, 250, 520, 180, 55, 0.9]]],
            ['front', '55s', 48, [[-12, 380, 640, 220, 45, 1], [20, 420, 620, 210, 45, 1], [50, 390, 700, 230, 45, 1], [80, 410, 640, 220, 45, 1]]],
        ]
        : [
            ['back', '80s', 0, [[-5, 260, 460, 150, 60, 0.6], [60, 240, 520, 160, 60, 0.5]]],
            ['mid', '60s', 0, [[-10, 420, 560, 180, 50, 0.95], [45, 450, 600, 200, 50, 0.95], [85, 410, 520, 180, 50, 0.9]]],
        ]);
@endphp
<div class="lp-clouds" aria-hidden="true">
    @foreach ($layers as [$depth, $speed, $parallax, $clouds])
        <div
            class="absolute inset-0"
            @if ($parallax) data-depth="{{ $parallax }}" @endif
            style="transition: transform 1s cubic-bezier(0.16, 1, 0.3, 1)"
        >
            <div class="lp-cloud-layer" style="--lp-speed: {{ $speed }}; animation-delay: -{{ $loop->index * 9 }}s">
                @foreach ($clouds as [$x, $y, $w, $h, $blur, $alpha])
                    <div
                        class="lp-cloud lp-cloud-{{ $depth }}"
                        style="--x: {{ $x }}vw; --y: {{ $y }}px; --w: {{ $w }}px; --h: {{ $h }}px; --blur: {{ $blur }}px; --a: {{ $alpha }}"
                    ></div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
