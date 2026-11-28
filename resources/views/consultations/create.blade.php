{{-- Formulir pengajuan konsultasi siswa (pilih Guru BK, tanggal, dan slot jam). --}}
@php
    $preselected = old('id_guru_bk', request('guru', $teachers->count() === 1 ? $teachers->first()->id_guru_bk : null));
@endphp
<x-layouts.app title="Ajukan konsultasi" nav="schedule" :wide="true" size="full">
    <x-page-header
        title="Ajukan konsultasi"
        subtitle="Langkah kecil untuk merasa lebih baik"
        :back="route('consultations.index')"
    />

    <form
        method="POST"
        action="{{ route('consultations.store') }}"
        class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)]"
        novalidate
    >
        @csrf

        {{-- Detail pengajuan --}}
        <div class="card divide-line/80 divide-y lg:col-start-1 lg:row-start-1">
            <div class="flex items-center justify-between gap-3 p-4 sm:px-6">
                <span class="text-ink-500 flex items-center gap-2 text-sm"><x-icon name="calendar" class="text-brand-600 size-4.5" />Tanggal pengajuan</span>
                <span class="text-ink-900 text-sm font-semibold">{{ now()->translatedFormat('j F Y') }}</span>
            </div>

            <div class="space-y-5 p-4 sm:p-6">
                <div>
                    <label for="id_guru_bk" class="label">Guru BK</label>
                    <div class="relative">
                        <select
                            id="id_guru_bk"
                            name="id_guru_bk"
                            required
                            class="input appearance-none pr-11 @error('id_guru_bk') input-error @enderror"
                        >
                            <option value="" disabled @selected(! $preselected)>Pilih Guru BK</option>
                            @foreach ($teachers as $teacher)
                                <option
                                    value="{{ $teacher->id_guru_bk }}"
                                    @selected((string) $preselected === (string) $teacher->id_guru_bk)
                                >
                                    {{ $teacher->nama_guru }}{{ $teacher->isOnline() ? ' · Online' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <x-icon
                            name="chevron-down"
                            class="text-ink-400 pointer-events-none absolute top-1/2 right-3.5 size-5 -translate-y-1/2"
                        />
                    </div>
                    <x-field-error name="id_guru_bk" />
                </div>

                <div>
                    <label for="topik_konsultasi" class="label">Topik konsultasi</label>
                    <input
                        id="topik_konsultasi"
                        name="topik_konsultasi"
                        type="text"
                        maxlength="150"
                        required
                        value="{{ old('topik_konsultasi') }}"
                        placeholder="Contoh: Cemas menghadapi ujian"
                        class="input @error('topik_konsultasi') input-error @enderror"
                    />
                    <x-field-error name="topik_konsultasi" />
                </div>

                <fieldset>
                    <legend class="label">Metode konsultasi</legend>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach (\App\Enums\MetodeKonsultasi::cases() as $metode)
                            <label class="choice">
                                <input
                                    type="radio"
                                    name="metode"
                                    value="{{ $metode->value }}"
                                    required
                                    @checked(old('metode', 'online') === $metode->value)
                                />
                                <x-icon :name="$metode->icon()" class="size-5" />{{ $metode->label() }}
                            </label>
                        @endforeach
                    </div>
                    <x-field-error name="metode" />
                </fieldset>
            </div>
        </div>

        {{-- Pemilih jadwal --}}
        <fieldset class="lg:col-start-2 lg:row-span-2 lg:row-start-1">
            <legend class="sr-only">Pilih jadwal konsultasi</legend>
            <div
                class="card"
                data-schedule-picker
                data-teacher="#id_guru_bk"
                data-slots-url="{{ route('consultations.slots') }}"
                data-min="{{ $minDate }}"
                data-max="{{ $maxDate }}"
                data-working='@json($workingDays)'
            >
                <input type="hidden" name="tanggal" value="{{ old('tanggal') }}" data-date-input />
                <input type="hidden" name="jam" value="{{ old('jam') }}" data-time-input />

                <div class="border-line/80 flex items-center gap-3 border-b p-4 sm:px-6">
                    <span class="bg-brand-50 text-brand-600 grid size-9 shrink-0 place-items-center rounded-xl"
                        ><x-icon name="clock" class="size-4.5"
                    /></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-ink-900 text-[15px] font-bold">Pilih jadwal konsultasi</h2>
                        <p class="text-ink-500 text-xs">Tanggal lalu jam yang masih tersedia.</p>
                    </div>
                </div>

                <div class="grid gap-5 p-4 sm:p-6 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
                    <div>
                        <div class="flex items-center justify-between">
                            <button
                                type="button"
                                data-prev
                                class="icon-btn size-9 disabled:opacity-40"
                                aria-label="Bulan sebelumnya"
                            >
                                <x-icon name="chevron-left" class="size-4.5" />
                            </button>
                            <p class="text-ink-900 text-sm font-semibold" data-calendar-title aria-live="polite"></p>
                            <button
                                type="button"
                                data-next
                                class="icon-btn size-9 disabled:opacity-40"
                                aria-label="Bulan berikutnya"
                            >
                                <x-icon name="chevron-right" class="size-4.5" />
                            </button>
                        </div>

                        <div
                            class="[&_.cal-day]:aspect-auto [&_.cal-day]:h-10 [&_.cal-day]:rounded-xl mt-3 grid grid-cols-7 gap-1"
                            data-calendar-grid
                        ></div>
                    </div>

                    <div class="border-line border-t pt-4 xl:border-t-0 xl:border-l xl:pt-0 xl:pl-5">
                        <p class="text-ink-800 text-[13px] font-semibold">Jam tersedia · 30 menit</p>
                        <p class="muted mt-1" data-slot-hint aria-live="polite">
                            Pilih Guru BK terlebih dahulu untuk melihat jam yang tersedia.
                        </p>
                        <div
                            class="[&_.slot]:min-w-0 mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4 xl:grid-cols-3"
                            data-slot-box
                        ></div>
                    </div>
                </div>

                <div class="px-4 pb-4 sm:px-6 sm:pb-6">
                    <p class="bg-brand-50 flex items-center justify-between rounded-xl px-3.5 py-2.5 text-[13px]">
                        <span class="text-ink-600">Jadwal pilihanmu</span>
                        <span class="text-brand-700 font-semibold" data-summary>Belum dipilih</span>
                    </p>
                    <noscript><p class="error mt-3">Aktifkan JavaScript untuk memilih jadwal.</p></noscript>
                </div>
            </div>
            <x-field-error name="tanggal" />
            <x-field-error name="jam" />
        </fieldset>

        <div class="space-y-3 lg:col-start-1 lg:row-start-2">
            <div class="border-brand-100 bg-brand-50 flex items-start gap-3 rounded-2xl border p-4">
                <span class="text-brand-600 grid size-9 shrink-0 place-items-center rounded-xl bg-white"
                    ><x-icon name="lock"
                /></span>
                <p class="muted">Pengajuanmu hanya dapat dilihat oleh Guru BK yang kamu pilih.</p>
            </div>
            <button type="submit" class="btn-primary btn-block min-h-12">
                <x-icon name="arrow-right" class="size-4.5" />Kirim pengajuan
            </button>
        </div>
    </form>
</x-layouts.app>
