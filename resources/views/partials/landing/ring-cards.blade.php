{{-- Kartu-kartu mini (tiruan UI Ruang BK) yang berputar pada cincin 3D di hero. Ukuran teks memakai "em" agar ikut ukuran kartu. --}}
@php
    $cards = ['report', 'chart', 'teacher', 'secure', 'apply', 'chat', 'slots', 'notify', 'result', 'attach', 'category', 'letter'];
@endphp
@foreach ($cards as $i => $card)
    <div class="lp-ring-item" style="--i: {{ $i }}">
        <div class="lp-ring-bob" style="--i: {{ $i }}">
            @switch ($card)
                @case ('report')
                    <div class="lp-mini" style="min-height: 11.7em">
                        <p class="lp-mini-sub">Laporan BK-024</p>
                        <p class="lp-mini-title mt-[0.4em]">Aduan perundungan</p>
                        <div class="mt-[0.8em] flex gap-[0.3em]">
                            <span class="h-[0.45em] flex-1 rounded-full bg-[#335ac2]"></span>
                            <span class="h-[0.45em] flex-1 rounded-full bg-[#335ac2]"></span>
                            <span class="h-[0.45em] flex-1 rounded-full bg-[#9fc0f5]"></span>
                            <span class="h-[0.45em] flex-1 rounded-full bg-[#e1e6ef]"></span>
                        </div>
                        <p class="mt-[0.6em] inline-flex rounded-full bg-[#eef3fd] px-[0.6em] py-[0.2em] text-[0.75em] font-bold text-[#2b4a9e]">
                            Diproses
                        </p>
                    </div>
                    @break
                @case ('chart')
                    <div class="lp-mini" style="min-height: 13em">
                        <p class="lp-mini-title">Laporan tertangani</p>
                        <p class="lp-mini-sub">6 bulan terakhir</p>
                        <svg viewBox="0 0 120 50" class="mt-[0.6em] w-full" aria-hidden="true">
                            <defs>
                                <linearGradient id="lp-area" x1="0" x2="0" y1="0" y2="1">
                                    <stop offset="0" stop-color="#5aaef6" stop-opacity=".45" />
                                    <stop offset="1" stop-color="#5aaef6" stop-opacity="0" />
                                </linearGradient>
                            </defs>
                            <path d="M0 42 L20 34 L40 37 L60 22 L80 26 L100 12 L120 8 L120 50 L0 50Z" fill="url(#lp-area)" />
                            <path class="lp-spark-line" d="M0 42 L20 34 L40 37 L60 22 L80 26 L100 12 L120 8" fill="none" stroke="#2f86ec" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    @break
                @case ('teacher')
                    <div class="lp-mini lp-mini-blue" style="min-height: 13.7em">
                        <div class="grid size-[3.2em] place-items-center rounded-full bg-white/25 text-[1.2em] font-bold ring-2 ring-white/60">
                            BK
                        </div>
                        <p class="lp-mini-title mt-[0.7em]">Guru BK</p>
                        <p class="mt-[0.3em] inline-flex items-center gap-[0.35em] rounded-full bg-white px-[0.6em] py-[0.25em] text-[0.75em] font-bold text-[#41593c]">
                            <span class="size-[0.55em] rounded-full bg-[#6a8d60]"></span>Online
                        </p>
                    </div>
                    @break
                @case ('secure')
                    <div class="lp-mini lp-mini-dark" style="min-height: 12.3em">
                        <p class="lp-mini-title text-[1.1em]">
                            Ruang
                            <span class="inline-block size-[0.6em] rounded-full bg-[#d6f65e] align-middle"></span>
                            privat,
                        </p>
                        <p class="lp-mini-title text-[1.1em] text-white/60">aman &amp; tanpa</p>
                        <p class="lp-mini-title text-[1.1em]">penghakiman</p>
                    </div>
                    @break
                @case ('apply')
                    <div class="lp-mini lp-mini-blue grid place-items-center text-center" style="min-height: 13em">
                        <span class="grid size-[2.6em] place-items-center rounded-full bg-white/25 text-[1.4em] font-light ring-2 ring-white/50">+</span>
                        <p class="lp-mini-title mt-[0.5em]">Ajukan konsultasi</p>
                        <p class="lp-mini-sub text-white">Online / tatap muka</p>
                    </div>
                    @break
                @case ('chat')
                    <div class="lp-mini space-y-[0.45em]" style="min-height: 13em">
                        <p class="max-w-[85%] rounded-[0.9em] rounded-bl-[0.3em] bg-[#f4f6fa] px-[0.7em] py-[0.45em] text-[0.8em]">
                            Halo, apa yang sedang kamu rasakan?
                        </p>
                        <p class="ml-auto max-w-[80%] rounded-[0.9em] rounded-br-[0.3em] bg-[#335ac2] px-[0.7em] py-[0.45em] text-[0.8em] text-white">
                            Saya cemas soal ujian, Bu.
                        </p>
                        <p class="lp-typing inline-flex gap-[0.25em] rounded-full bg-[#f4f6fa] px-[0.7em] py-[0.55em] text-[#8e98af]">
                            <span></span><span></span><span></span>
                        </p>
                    </div>
                    @break
                @case ('slots')
                    <div class="lp-mini" style="min-height: 12.3em">
                        <p class="lp-mini-title">Pilih jam</p>
                        <div class="mt-[0.6em] grid grid-cols-2 gap-[0.35em] text-center text-[0.75em] font-semibold">
                            <span class="rounded-[0.5em] bg-[#f4f6fa] py-[0.35em]">08.00</span>
                            <span class="rounded-[0.5em] bg-[#d6f65e] py-[0.35em]">09.30</span>
                            <span class="rounded-[0.5em] bg-[#f4f6fa] py-[0.35em] text-[#c5ccda] line-through">10.00</span>
                            <span class="rounded-[0.5em] bg-[#f4f6fa] py-[0.35em]">13.00</span>
                        </div>
                    </div>
                    @break
                @case ('notify')
                    <div class="lp-mini" style="min-height: 11.1em">
                        <div class="flex items-center gap-[0.5em]">
                            <span class="grid size-[2.2em] place-items-center rounded-[0.7em] bg-[#335ac2] text-white"
                                ><x-icon name="bell" class="size-[1.1em]"
                            /></span>
                            <span class="size-[0.55em] animate-pulse rounded-full bg-[#e11d48]"></span>
                        </div>
                        <p class="lp-mini-title mt-[0.6em]">Laporanmu sudah dibaca Guru BK</p>
                        <p class="lp-mini-sub">Baru saja</p>
                    </div>
                    @break
                @case ('result')
                    <div class="lp-mini lp-mini-lime" style="min-height: 13em">
                        <p class="lp-mini-sub opacity-80">Hasil konsultasi</p>
                        <p class="lp-display mt-[0.2em] text-[2.2em] leading-none font-semibold">3</p>
                        <p class="lp-mini-title mt-[0.3em]">langkah kecil untuk dicoba</p>
                    </div>
                    @break
                @case ('attach')
                    <div class="lp-mini" style="min-height: 11.7em">
                        <p class="lp-mini-title">Lampiran bukti</p>
                        <div class="mt-[0.6em] flex items-center gap-[0.5em] rounded-[0.7em] bg-[#f4f6fa] p-[0.5em]">
                            <span class="grid size-[2em] place-items-center rounded-[0.5em] bg-[#fff1f2] text-[#e11d48]"
                                ><x-icon name="file-text" class="size-[1em]"
                            /></span>
                            <span class="min-w-0 text-[0.75em]"><b class="block truncate">bukti-chat.png</b>1,2 MB</span>
                        </div>
                        <p class="mt-[0.5em] inline-flex items-center gap-[0.3em] text-[0.72em] font-semibold text-[#41593c]">
                            <x-icon name="lock" class="size-[1em]" />Hanya pihak terkait
                        </p>
                    </div>
                    @break
                @case ('category')
                    <div class="lp-mini" style="min-height: 12.3em">
                        <p class="lp-mini-title">Kategori</p>
                        <div class="mt-[0.6em] flex flex-wrap gap-[0.3em] text-[0.72em] font-semibold">
                            <span class="rounded-full bg-[#eef3fd] px-[0.6em] py-[0.2em] text-[#2b4a9e]">Akademik</span>
                            <span class="rounded-full bg-[#d6f65e] px-[0.6em] py-[0.2em]">Karier</span>
                            <span class="rounded-full bg-[#f4f6fa] px-[0.6em] py-[0.2em]">Sosial</span>
                            <span class="rounded-full bg-[#f5f3fe] px-[0.6em] py-[0.2em] text-[#5a40a3]">Keluarga</span>
                        </div>
                    </div>
                    @break
                @case ('letter')
                    <div class="lp-mini lp-mini-dark" style="min-height: 12.3em">
                        <p class="lp-mini-sub text-white">Surat panggilan</p>
                        <p class="lp-mini-title mt-[0.3em]">Orang tua / wali</p>
                        <p class="lp-mono mt-[0.7em] text-[0.6em] text-[#d6f65e]">001/BK/SMK-WK</p>
                    </div>
                    @break
            @endswitch
        </div>
    </div>
@endforeach
