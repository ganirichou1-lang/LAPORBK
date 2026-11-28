{{-- Komponen <x-icon name="...">: kumpulan ikon SVG aplikasi. --}}
@props(['name'])
<svg
    {{ $attributes->merge(['class' => 'size-5']) }}
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.75"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    focusable="false"
>
    @switch ($name)
        @case ('home')
            <path d="M3 10.5 12 3l9 7.5"
            /><path d="M5 9.5V21h14V9.5"
            /><path d="M10 21v-6h4v6" />
            @break
        @case ('folder')
            <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z" />
            @break
        @case ('calendar')
            <rect x="3" y="4.5" width="18" height="16.5" rx="3"
            /><path d="M8 3v3M16 3v3M3 10h18" />
            @break
        @case ('message')
            <path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.6A8 8 0 1 1 21 12Z" />
            @break
        @case ('user')
            <circle cx="12" cy="8" r="4"
            /><path d="M4 20.5c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5" />
            @break
        @case ('users')
            <circle cx="9" cy="8" r="3.5"
            /><path d="M2.5 20c0-3.6 2.9-5.5 6.5-5.5s6.5 1.9 6.5 5.5"
            /><path d="M16 4.7a3.5 3.5 0 0 1 0 6.6M18 14.8c2.2.6 3.5 2.2 3.5 5.2" />
            @break
        @case ('pin')
            <path d="M12 21s6.5-5.7 6.5-11A6.5 6.5 0 0 0 5.5 10c0 5.3 6.5 11 6.5 11Z"
            /><circle cx="12" cy="10" r="2.3" />
            @break
        @case ('bell')
            <path d="M6 9a6 6 0 1 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9Z"
            /><path d="M10 20a2 2 0 0 0 4 0" />
            @break
        @case ('arrow-left')
            <path d="M19 12H5m6-6-6 6 6 6" />
            @break
        @case ('arrow-right')
            <path d="M5 12h14m-6-6 6 6-6 6" />
            @break
        @case ('arrow-up-right')
            <path d="M7 17 17 7M8 7h9v9" />
            @break
        @case ('video')
            <rect x="2.5" y="6" width="13" height="12" rx="3"
            /><path d="m15.5 10.5 6-3v9l-6-3" />
            @break
        @case ('check')
            <path d="m5 12.5 4.5 4.5L19 7.5" />
            @break
        @case ('check-circle')
            <circle cx="12" cy="12" r="9"
            /><path d="m8 12.3 2.8 2.8L16 9.5" />
            @break
        @case ('clock')
            <circle cx="12" cy="12" r="9"
            /><path d="M12 7v5l3 2" />
            @break
        @case ('heart')
            <path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.3a4.3 4.3 0 0 1 7.5 2.5C19.5 15.4 12 20 12 20Z" />
            @break
        @case ('shield')
            <path d="M12 3 4.5 6v6c0 4.5 3.2 7.6 7.5 9 4.3-1.4 7.5-4.5 7.5-9V6L12 3Z" />
            @break
        @case ('shield-check')
            <path d="M12 3 4.5 6v6c0 4.5 3.2 7.6 7.5 9 4.3-1.4 7.5-4.5 7.5-9V6L12 3Z"
            /><path d="m8.8 12 2.3 2.3 4-4.3" />
            @break
        @case ('lock')
            <rect x="4.5" y="10.5" width="15" height="10" rx="2.5"
            /><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5" />
            @break
        @case ('mail')
            <rect x="3" y="5" width="18" height="14" rx="3"
            /><path d="m3.5 7.5 8.5 6 8.5-6" />
            @break
        @case ('eye')
            <path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12Z"
            /><circle cx="12" cy="12" r="2.8" />
            @break
        @case ('eye-off')
            <path d="m3 3 18 18M10.6 5.6A10 10 0 0 1 12 5.5c6.4 0 10 6.5 10 6.5a17 17 0 0 1-3.2 3.9M6.5 7C3.9 8.8 2 12 2 12s3.6 6.5 10 6.5c1.5 0 2.8-.3 4-.8" />
            @break
        @case ('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case ('x')
            <path d="m6 6 12 12M18 6 6 18" />
            @break
        @case ('chevron-down')
            <path d="m6 9 6 6 6-6" />
            @break
        @case ('chevron-left')
            <path d="m15 6-6 6 6 6" />
            @break
        @case ('chevron-right')
            <path d="m9 6 6 6-6 6" />
            @break
        @case ('send')
            <path d="M21.5 3 2.5 10.5l7 3 3 7L21.5 3Z"
            /><path d="m9.5 13.5 5-5" />
            @break
        @case ('download')
            <path d="M12 4v11m-5-4 5 5 5-5M5 20h14" />
            @break
        @case ('file-text')
            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"
            /><path d="M14 3v5h5M9 13h6M9 17h6" />
            @break
        @case ('clipboard')
            <rect x="5" y="4.5" width="14" height="17" rx="2.5"
            /><path d="M9 4.5V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v.5M9 11h6M9 15h4" />
            @break
        @case ('log-out')
            <path d="M9 21H5.5A2.5 2.5 0 0 1 3 18.5v-13A2.5 2.5 0 0 1 5.5 3H9"
            /><path d="m16 7 5 5-5 5M21 12H9" />
            @break
        @case ('alert')
            <path d="M12 3.5 2.5 20h19L12 3.5Z"
            /><path d="M12 10v4.5M12 17.5v.1" />
            @break
        @case ('info')
            <circle cx="12" cy="12" r="9"
            /><path d="M12 11v5M12 8v.1" />
            @break
        @case ('edit')
            <path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4Z"
            /><path d="m13.5 6.5 4 4" />
            @break
        @case ('book')
            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"
            /><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5" />
            @break
        @case ('sparkle')
            <path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18" />
            @break
        @case ('more')
            <circle cx="5" cy="12" r="1.2" fill="currentColor"
            /><circle cx="12" cy="12" r="1.2" fill="currentColor"
            /><circle cx="19" cy="12" r="1.2" fill="currentColor" />
            @break
        @case ('inbox')
            <path
                d="M3 13.5 5.6 5.7A2 2 0 0 1 7.5 4.5h9a2 2 0 0 1 1.9 1.2L21 13.5V18a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4.5Z"

            /><path d="M3 13.5h5l1.5 2.5h5l1.5-2.5h5" />
            @break
        @case ('tag')
            <path d="M3 12V5a2 2 0 0 1 2-2h7l9 9-9 9-9-9Z"
            /><circle cx="8" cy="8" r="1.5" />
            @break
        @case ('table')
            <rect x="3" y="4" width="18" height="16" rx="2.5"
            /><path d="M3 10h18M3 15h18M9 10v10" />
            @break
        @case ('layout')
            <rect x="3" y="3" width="7.5" height="9" rx="2"
            /><rect x="13.5" y="3" width="7.5" height="5" rx="2"
            /><rect x="13.5" y="11" width="7.5" height="10" rx="2"
            /><rect x="3" y="15" width="7.5" height="6" rx="2" />
            @break
    @endswitch
</svg>
