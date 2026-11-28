{{-- Halaman hasil sebuah sesi konsultasi. --}}
@php($isStudent = auth()->user()->isSiswa())
<x-layouts.app title="Hasil konsultasi" nav="schedule">
    <x-page-header title="Hasil konsultasi" :subtitle="$isStudent ? 'Catatan untuk langkahmu' : 'Catatan sesi untuk siswa'" :back="route('consultations.show', $consultation)" />

    {{-- Ringkasan sesi konsultasi --}}
    <section class="card card-pad">
        <div class="flex items-center justify-between gap-3">
            <x-badge :status="$consultation->status_konsultasi" :dot="true" />
            <span class="text-xs text-ink-500">Sesi {{ strtolower($consultation->metode->label()) }}@if ($consultation->jadwal_konsultasi) · {{ $consultation->jadwal_konsultasi->translatedFormat('j M Y') }}@endif</span>
        </div>
        <h2 class="mt-3 text-xl font-bold leading-7 text-ink-900">{{ $consultation->topik_konsultasi }}</h2>
        <div class="mt-3 flex items-center gap-3">
            <x-avatar :name="$isStudent ? ($consultation->guruBk?->nama_guru ?? '?') : ($consultation->siswa?->nama_siswa ?? '?')" size="sm" />
            <div>
                <p class="text-sm font-semibold text-ink-900">{{ $isStudent ? $consultation->guruBk?->nama_guru : $consultation->siswa?->nama_siswa }}</p>
                <p class="text-xs text-ink-500">
                    @if ($consultation->hasil?->tanggal_selesai)Selesai: {{ $consultation->hasil->tanggal_selesai->translatedFormat('j F Y, H.i') }}@else Belum selesai @endif
                </p>
            </div>
        </div>
    </section>

    {{-- Hasil konsultasi (jika sudah ditulis Guru BK) --}}
    @if ($consultation->hasil)
        @php($hasil = $consultation->hasil)

        <section class="card card-pad mt-4">
            <h3 class="flex items-center gap-2 text-[15px] font-semibold text-ink-900"><x-icon name="clipboard" class="size-5 text-brand-600" />Yang kita bicarakan</h3>
            <p class="mt-3 whitespace-pre-line text-sm leading-7 text-ink-700">{{ $hasil->rangkuman_masalah }}</p>
        </section>

        <section class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 sm:p-5">
            <h3 class="flex items-center gap-2 text-[15px] font-semibold text-emerald-900"><x-icon name="check-circle" class="size-5" />Langkah yang bisa dicoba</h3>
            <ul class="mt-3 space-y-3">
                @foreach ($hasil->langkah() as $step)
                    <li class="flex items-start gap-3 text-sm leading-6 text-emerald-950">
                        <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-emerald-600 text-white"><x-icon name="check" class="size-3.5" /></span>{{ $step }}
                    </li>
                @endforeach
            </ul>
        </section>

        @if ($hasil->tanggal_evaluasi)
            <section class="card card-pad mt-4 flex items-center gap-3.5">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="calendar" /></span>
                <div>
                    <p class="text-sm font-semibold text-ink-900">{{ $isStudent ? 'Kita cek perkembanganmu, ya.' : 'Jadwal evaluasi perkembangan' }}</p>
                    <p class="muted">Evaluasi dijadwalkan {{ $hasil->tanggal_evaluasi->translatedFormat('j F Y') }}</p>
                </div>
            </section>
        @endif

        <a href="{{ route('consultations.result.download', $consultation) }}" class="btn-primary btn-block mt-5 min-h-12" data-keep-enabled>
            <x-icon name="download" class="size-5" />Unduh catatan konsultasi
        </a>
    {{-- Hasil belum tersedia --}}
    @else
        <div class="mt-4">
            <x-empty-state icon="clipboard" title="Hasil konsultasi belum tersedia" text="Catatan akan muncul di sini setelah Guru BK menyelesaikan sesi.">
                @can('writeResult', $consultation)
                    <a href="{{ route('consultations.result.create', $consultation) }}" class="btn-primary">Tulis hasil konsultasi</a>
                @endcan
            </x-empty-state>
        </div>
    @endif
</x-layouts.app>
