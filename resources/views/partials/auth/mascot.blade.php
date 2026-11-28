{{--
    Maskot "Awan" (ilustrasi orisinal Ruang BK). Dikendalikan auth.js lewat atribut data-state pada .au-mascot:
      idle    → mata mengikuti kursor & berkedip
      look    → melirik ke kolom yang sedang diisi
      shy     → menutup mata dengan tangan (saat mengetik kata sandi)
      peek    → mengintip (kata sandi sedang ditampilkan)
      sad     → login gagal
      happy   → formulir dikirim
--}}
<div class="au-mascot" data-mascot data-state="{{ ($mood ?? 'hello') === 'wave' ? 'happy' : 'idle' }}">
    <svg viewBox="0 0 240 220" class="au-mascot-svg" role="img" aria-label="Maskot Awan">
        <defs>
            <radialGradient id="au-body" cx="40%" cy="30%" r="75%">
                <stop offset="0" stop-color="#ffffff" />
                <stop offset="0.7" stop-color="#eef6ff" />
                <stop offset="1" stop-color="#cfe3fb" />
            </radialGradient>
            <radialGradient id="au-cheek" cx="50%" cy="50%" r="50%">
                <stop offset="0" stop-color="#ff9fb4" stop-opacity=".8" />
                <stop offset="1" stop-color="#ff9fb4" stop-opacity="0" />
            </radialGradient>
        </defs>

        <ellipse class="au-shadow" cx="120" cy="208" rx="62" ry="8" fill="#0d1b33" opacity=".12" />

        <g class="au-body-group">
            {{-- Tangan kiri (melambai) --}}
            <g class="au-arm au-arm-left">
                <ellipse cx="44" cy="128" rx="20" ry="16" fill="url(#au-body)" stroke="#bcd5f5" stroke-width="2" />
            </g>

            {{-- Badan awan --}}
            <path
                d="M60 170c-26 0-40-18-36-38 3-18 20-28 36-26 2-30 26-50 56-48 22 2 38 16 44 34 20-4 42 10 44 34 3 26-16 44-40 44z"
                fill="url(#au-body)"
                stroke="#bcd5f5"
                stroke-width="2.5"
                stroke-linejoin="round"
            />

            {{-- Wajah --}}
            <g class="au-face">
                <ellipse cx="88" cy="128" rx="13" ry="8" fill="url(#au-cheek)" />
                <ellipse cx="158" cy="128" rx="13" ry="8" fill="url(#au-cheek)" />

                <g class="au-eyes">
                    <g class="au-eye">
                        <ellipse cx="100" cy="110" rx="11" ry="13" fill="#0d1b33" />
                        <g class="au-pupil">
                            <circle cx="104" cy="105" r="4" fill="#fff" />
                            <circle cx="97" cy="114" r="1.8" fill="#fff" opacity=".7" />
                        </g>
                    </g>
                    <g class="au-eye">
                        <ellipse cx="146" cy="110" rx="11" ry="13" fill="#0d1b33" />
                        <g class="au-pupil">
                            <circle cx="150" cy="105" r="4" fill="#fff" />
                            <circle cx="143" cy="114" r="1.8" fill="#fff" opacity=".7" />
                        </g>
                    </g>
                </g>
                {{-- Mata tertutup (dipakai saat malu/bahagia) --}}
                <g class="au-eyes-closed" fill="none" stroke="#0d1b33" stroke-width="4" stroke-linecap="round">
                    <path d="M90 112q10 8 20 0" />
                    <path d="M136 112q10 8 20 0" />
                </g>

                <path class="au-mouth au-mouth-smile" d="M112 132q11 11 22 0" fill="none" stroke="#0d1b33" stroke-width="4" stroke-linecap="round" />
                <path class="au-mouth au-mouth-o" d="M123 136a5 6 0 1 0 .1 0" fill="#0d1b33" />
                <path class="au-mouth au-mouth-sad" d="M112 140q11-10 22 0" fill="none" stroke="#0d1b33" stroke-width="4" stroke-linecap="round" />
            </g>

            {{-- Tangan yang menutup mata --}}
            <g class="au-hands">
                <ellipse class="au-hand au-hand-l" cx="100" cy="112" rx="21" ry="17" fill="url(#au-body)" stroke="#bcd5f5" stroke-width="2.5" />
                <ellipse class="au-hand au-hand-r" cx="146" cy="112" rx="21" ry="17" fill="url(#au-body)" stroke="#bcd5f5" stroke-width="2.5" />
            </g>

            {{-- Tangan kanan --}}
            <g class="au-arm au-arm-right">
                <ellipse cx="200" cy="124" rx="20" ry="16" fill="url(#au-body)" stroke="#bcd5f5" stroke-width="2" />
            </g>

            {{-- Pita lencana BK --}}
            <g class="au-badge">
                <circle cx="168" cy="150" r="13" fill="#d6f65e" stroke="#0d1b33" stroke-width="2" />
                <text x="168" y="155" text-anchor="middle" font-family="Space Grotesk, sans-serif" font-size="11" font-weight="700" fill="#0d1b33">
                    BK
                </text>
            </g>
        </g>
    </svg>
    <span class="au-bubble" data-mascot-bubble>Hai! Senang kamu datang 👋</span>
</div>
