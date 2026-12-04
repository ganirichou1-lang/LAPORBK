{{-- Halaman "Atur jadwal" Guru BK: kalender & slot kosong, di sampingnya blokir jadwal & sesi.
     Antrean pengajuan konsultasi ada di halaman tersendiri: consultations/requests.blade.php. --}}
<x-layouts.app title="Atur jadwal" nav="schedule" :wide="true">
    <x-page-header title="Atur jadwal" subtitle="Kelola sesi konsultasi · Guru BK">
        <x-slot:actions>
            <a href="{{ route('results.index') }}" class="btn-secondary btn-sm"
                ><x-icon name="check-circle" class="size-4" />Rekap hasil</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[22rem_1fr] lg:items-start">
        {{-- Kalender & slot --}}
        <div class="space-y-4">
            {{-- Kalender bulanan --}}
            <section class="card card-pad" aria-label="Kalender">
                <div class="flex items-center justify-between">
                    <a
                        href="{{ route('consultations.index', ['tanggal' => $calendar->previous()->toDateString()]) }}"
                        class="icon-btn size-9"
                        aria-label="Bulan sebelumnya"
                        ><x-icon name="chevron-left" class="size-4.5"
                    /></a>
                    <h2 class="text-ink-900 text-sm font-semibold">{{ $calendar->title() }}</h2>
                    <a
                        href="{{ route('consultations.index', ['tanggal' => $calendar->next()->toDateString()]) }}"
                        class="icon-btn size-9"
                        aria-label="Bulan berikutnya"
                        ><x-icon name="chevron-right" class="size-4.5"
                    /></a>
                </div>

                <div class="mt-3 grid grid-cols-7 gap-y-1">
                    @foreach ($calendar->weekdayLabels() as $label)
                        <div class="text-ink-400 pb-1 text-center text-[11px] font-semibold">{{ $label }}</div>
                    @endforeach

                    @foreach ($calendar->weeks() as $week)
                        @foreach ($week as $day)
                            <a
                                href="{{ route('consultations.index', ['tanggal' => $day['date']->toDateString()]) }}"
                                aria-label="{{ $day['date']->translatedFormat('j F Y') }}{{ $day['count'] ? ', '.$day['count'].' sesi' : '' }}"
                                @if ($day['isSelected']) aria-current="date" @endif
                                class="cal-day {{ $day['isSelected'] ? 'cal-day-selected' : '' }} {{ ! $day['inMonth'] ? 'cal-day-muted' : '' }} {{ $day['isToday'] && ! $day['isSelected'] ? 'cal-day-today' : '' }}"
                            >
                                {{ $day['date']->day }}
                                @if ($day['count'] > 0)
                                    <span class="cal-dot"></span>
                                @endif
                            </a>
                        @endforeach
                    @endforeach
                </div>

                <p class="bg-brand-50 text-brand-800 mt-4 flex items-center gap-2 rounded-xl px-3.5 py-2.5 text-[13px] font-medium">
                    <x-icon name="check-circle" class="size-4.5" />{{ $date->translatedFormat('l, j F Y') }}
                </p>
            </section>

            {{-- Slot jam kosong pada tanggal terpilih --}}
            <section class="card card-pad" aria-labelledby="slot-title">
                <div class="flex items-baseline justify-between">
                    <h2 id="slot-title" class="section-title">Slot jam kosong</h2>
                    <span class="text-brand-600 text-xs font-medium">Durasi {{ $duration }} menit</span>
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    @forelse ($freeSlots as $slot)
                        <span class="slot cursor-default">{{ $slot['time'] }}</span>
                    @empty
                        <p class="muted">
                            Tidak ada slot kosong pada tanggal ini{{ ! in_array($date->dayOfWeekIso, config('bk.working_days'), true) ? ' (bukan hari sekolah)' : '' }}.
                        </p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Blokir jadwal (di samping kalender, menggantikan antrean pengajuan) & sesi --}}
        <div class="space-y-7">
            {{-- Blokir jadwal (rapat, cuti, dll.) --}}
            <section class="card card-pad" aria-labelledby="blokir-title">
                <h2 id="blokir-title" class="section-title">Blokir jadwal</h2>
                <p class="text-ink-500 mt-1 text-xs">
                    Tutup tanggal atau jam saat Anda cuti/rapat. Siswa tidak dapat mengajukan konsultasi pada waktu
                    tersebut.
                </p>

                @if ($blocks->isNotEmpty())
                    <ul class="mt-3 space-y-2">
                        @foreach ($blocks as $block)
                            <li class="border-line bg-surface/60 flex items-center gap-3 rounded-xl border px-3 py-2.5">
                                <div class="min-w-0 flex-1">
                                    <p class="text-ink-900 text-[13px] font-semibold">
                                        {{ $block->tanggal->translatedFormat('D, j M Y') }} · {{ $block->rentangLabel() }}
                                    </p>
                                    <p class="text-ink-500 truncate text-xs">{{ $block->alasan }}</p>
                                </div>
                                <form
                                    method="POST"
                                    action="{{ route('schedule.blocks.destroy', $block) }}"
                                    data-confirm="Buka kembali jadwal {{ $block->tanggal->translatedFormat('j M') }}?"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="icon-btn size-9"
                                        aria-label="Hapus blokir {{ $block->tanggal->translatedFormat('j M') }}"
                                    >
                                        <x-icon name="x" class="size-4" />
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <form method="POST" action="{{ route('schedule.blocks.store') }}" class="mt-4 space-y-3" novalidate>
                    @csrf
                    <div>
                        <label for="blokir-tanggal" class="label">Tanggal</label>
                        <input
                            id="blokir-tanggal"
                            type="date"
                            name="tanggal"
                            min="{{ now()->toDateString() }}"
                            value="{{ old('tanggal', $date->toDateString()) }}"
                            required
                            class="input @error('tanggal') input-error @enderror"
                        />
                        <x-field-error name="tanggal" />
                    </div>
                    <label class="text-ink-700 flex items-center gap-2 text-[13px] font-medium">
                        <input
                            type="checkbox"
                            name="seharian"
                            value="1"
                            @checked(old('seharian', true))
                            class="border-line text-brand-600 size-4 rounded"
                            onchange="document.getElementById('blokir-jam').classList.toggle('hidden', this.checked)"
                        />
                        Seharian penuh
                    </label>
                    <div id="blokir-jam" class="grid grid-cols-2 gap-2.5 {{ old('seharian', true) ? 'hidden' : '' }}">
                        <div>
                            <label for="blokir-mulai" class="label">Mulai</label>
                            <input
                                id="blokir-mulai"
                                type="time"
                                name="jam_mulai"
                                value="{{ old('jam_mulai', '08:00') }}"
                                class="input @error('jam_mulai') input-error @enderror"
                            />
                            <x-field-error name="jam_mulai" />
                        </div>
                        <div>
                            <label for="blokir-selesai" class="label">Selesai</label>
                            <input
                                id="blokir-selesai"
                                type="time"
                                name="jam_selesai"
                                value="{{ old('jam_selesai', '12:00') }}"
                                class="input @error('jam_selesai') input-error @enderror"
                            />
                            <x-field-error name="jam_selesai" />
                        </div>
                    </div>
                    <div>
                        <label for="blokir-alasan" class="label">Alasan</label>
                        <input
                            id="blokir-alasan"
                            name="alasan"
                            value="{{ old('alasan') }}"
                            maxlength="150"
                            required
                            placeholder="Contoh: Rapat dinas"
                            class="input @error('alasan') input-error @enderror"
                        />
                        <x-field-error name="alasan" />
                    </div>
                    <button type="submit" class="btn-secondary btn-block">Tutup jadwal</button>
                </form>
            </section>

            {{-- Sesi pada tanggal terpilih --}}
            <section aria-labelledby="sesi-title">
                <div class="section-head">
                    <h2 id="sesi-title" class="section-title">
                        Sesi {{ $date->isToday() ? 'hari ini' : 'pada '.$date->translatedFormat('j F') }}
                    </h2>
                </div>

                @forelse ($sessions as $session)
                    {{-- Sesi yang sudah diterima tetap bisa dijadwalkan ulang (mis. ada acara dadakan). --}}
                    <article class="card card-pad mb-3">
                        <div class="flex items-center gap-3.5">
                            <a
                                href="{{ route('consultations.show', $session) }}"
                                class="flex min-w-0 flex-1 items-center gap-3.5"
                            >
                                <span class="bg-brand-50 text-brand-600 grid size-11 shrink-0 place-items-center rounded-xl"
                                    ><x-icon :name="$session->metode->icon()"
                                /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-ink-900 truncate text-[15px] font-semibold">
                                        {{ $session->siswa?->nama_siswa }}
                                    </p>
                                    <p class="muted truncate">
                                        {{ $session->rentangJam() }} · {{ $session->topik_konsultasi }}
                                    </p>
                                </div>
                                <x-badge :status="$session->status_konsultasi" />
                            </a>
                            <button
                                type="button"
                                class="icon-btn size-9"
                                data-toggle-target="ubah-jadwal-{{ $session->id_konsultasi }}"
                                aria-expanded="false"
                                aria-controls="ubah-jadwal-{{ $session->id_konsultasi }}"
                                aria-label="Ubah jadwal sesi {{ $session->siswa?->nama_siswa }}"
                                title="Ubah jadwal"
                            >
                                <x-icon name="clock" class="size-4" />
                            </button>
                        </div>

                        @include('consultations.partials.reschedule-form', [
                            'consultation' => $session,
                            'formId' => 'ubah-jadwal-'.$session->id_konsultasi,
                        ])
                    </article>
                @empty
                    <div class="card card-pad text-center">
                        <p class="muted">Belum ada sesi terkonfirmasi pada tanggal ini.</p>
                    </div>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
