@php
    $preselected = old('id_guru_bk', request('guru', $teachers->count() === 1 ? $teachers->first()->id_guru_bk : null));
@endphp
<x-layouts.app title="Ajukan konsultasi" nav="schedule">
    <x-page-header title="Ajukan konsultasi" subtitle="Langkah kecil untuk merasa lebih baik" :back="route('consultations.index')" />

    <form method="POST" action="{{ route('consultations.store') }}" class="space-y-6" novalidate>
        @csrf

        <div class="card card-pad flex items-center justify-between">
            <span class="text-sm text-ink-500">Tanggal pengajuan</span>
            <span class="text-sm font-semibold text-ink-900">{{ now()->translatedFormat('j F Y') }}</span>
        </div>

        <div>
            <label for="id_guru_bk" class="label">Guru BK</label>
            <div class="relative">
                <select id="id_guru_bk" name="id_guru_bk" required class="input appearance-none pr-11 @error('id_guru_bk') input-error @enderror">
                    <option value="" disabled @selected(! $preselected)>Pilih Guru BK</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id_guru_bk }}" @selected((string) $preselected === (string) $teacher->id_guru_bk)>
                            {{ $teacher->nama_guru }}{{ $teacher->isOnline() ? ' · Online' : '' }}
                        </option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 size-5 -translate-y-1/2 text-ink-400" />
            </div>
            <x-field-error name="id_guru_bk" />
        </div>

        <div>
            <label for="topik_konsultasi" class="label">Topik konsultasi</label>
            <input id="topik_konsultasi" name="topik_konsultasi" type="text" maxlength="150" required value="{{ old('topik_konsultasi') }}"
                   placeholder="Contoh: Cemas menghadapi ujian" class="input @error('topik_konsultasi') input-error @enderror">
            <x-field-error name="topik_konsultasi" />
        </div>

        {{-- Pemilih jadwal --}}
        <fieldset>
            <legend class="label">Pilih jadwal konsultasi</legend>
            <div class="card card-pad" data-schedule-picker data-teacher="#id_guru_bk"
                 data-slots-url="{{ route('consultations.slots') }}" data-min="{{ $minDate }}" data-max="{{ $maxDate }}"
                 data-working='@json($workingDays)'>
                <input type="hidden" name="tanggal" value="{{ old('tanggal') }}" data-date-input>
                <input type="hidden" name="jam" value="{{ old('jam') }}" data-time-input>

                <div class="flex items-center justify-between">
                    <button type="button" data-prev class="icon-btn size-9 disabled:opacity-40" aria-label="Bulan sebelumnya"><x-icon name="chevron-left" class="size-4.5" /></button>
                    <p class="text-sm font-semibold text-ink-900" data-calendar-title aria-live="polite"></p>
                    <button type="button" data-next class="icon-btn size-9 disabled:opacity-40" aria-label="Bulan berikutnya"><x-icon name="chevron-right" class="size-4.5" /></button>
                </div>

                <div class="mt-3 grid grid-cols-7 gap-y-1" data-calendar-grid></div>

                <div class="mt-5 border-t border-line pt-4">
                    <p class="text-[13px] font-semibold text-ink-800">Jam tersedia · 30 menit</p>
                    <p class="muted mt-1" data-slot-hint aria-live="polite">Pilih Guru BK terlebih dahulu untuk melihat jam yang tersedia.</p>
                    <div class="mt-3 flex flex-wrap gap-2" data-slot-box></div>
                </div>

                <p class="mt-4 flex items-center justify-between rounded-xl bg-brand-50 px-3.5 py-2.5 text-[13px]">
                    <span class="text-ink-600">Jadwal pilihanmu</span>
                    <span class="font-semibold text-brand-700" data-summary>Belum dipilih</span>
                </p>
                <noscript><p class="error mt-3">Aktifkan JavaScript untuk memilih jadwal.</p></noscript>
            </div>
            <x-field-error name="tanggal" />
            <x-field-error name="jam" />
        </fieldset>

        <fieldset>
            <legend class="label">Metode konsultasi</legend>
            <div class="grid grid-cols-2 gap-3">
                @foreach (\App\Enums\MetodeKonsultasi::cases() as $metode)
                    <label class="choice">
                        <input type="radio" name="metode" value="{{ $metode->value }}" required @checked(old('metode', 'online') === $metode->value)>
                        <x-icon :name="$metode->icon()" class="size-5" />{{ $metode->label() }}
                    </label>
                @endforeach
            </div>
            <x-field-error name="metode" />
        </fieldset>

        <button type="submit" class="btn-primary btn-block min-h-12"><x-icon name="arrow-right" class="size-4.5" />Kirim pengajuan</button>
    </form>
</x-layouts.app>
