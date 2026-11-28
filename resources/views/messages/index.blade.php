{{-- Kotak masuk pesan (daftar percakapan konsultasi, baris panjang seperti WhatsApp). --}}
@php($isStudent = auth()->user()->isSiswa())
<x-layouts.app title="Pesan" nav="messages" :wide="true" size="full">
    <x-page-header
        title="Pesan"
        :subtitle="$isStudent ? 'Percakapan pribadimu dengan Guru BK' : 'Percakapan dengan siswa'"
    />

    @if ($threads->isEmpty())
        <x-empty-state
            icon="message"
            title="Belum ada percakapan"
            :text="$isStudent ? 'Percakapan dimulai setelah kamu mengajukan konsultasi dan mengirim pesan.' : 'Percakapan akan muncul saat siswa mengirim pesan.'"
        >
            @if ($isStudent)
                <a href="{{ route('consultations.create') }}" class="btn-primary"
                    ><x-icon name="plus" class="size-4" />Ajukan konsultasi</a>
            @endif
        </x-empty-state>
    @else
        <div class="card divide-line/80 divide-y overflow-hidden">
            @foreach ($threads as $thread)
                @php($name = $isStudent ? $thread->guruBk?->nama_guru : $thread->siswa?->nama_siswa)
                @php($last = $thread->pesanTerakhir)
                <a
                    href="{{ route('consultations.show', $thread) }}"
                    class="hover:bg-brand-50/60 flex items-center gap-3.5 px-4 py-3.5 transition-colors sm:px-5"
                >
                    <x-avatar :name="$name ?? '?'" size="lg" />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-baseline justify-between gap-2">
                            <p class="text-ink-900 truncate text-[15px] font-semibold">{{ $name }}</p>
                            <span class="shrink-0 text-[11px] {{ $thread->unread_count ? 'font-semibold text-brand-600' : 'text-ink-400' }}">{{ $last?->waktu_kirim?->isToday() ? $last->waktu_kirim->format('H.i') : $last?->waktu_kirim?->translatedFormat('j M') }}</span>
                        </div>
                        <div class="mt-0.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-brand-700 truncate text-xs font-medium">
                                    {{ $thread->topik_konsultasi }}
                                </p>
                                <p class="mt-0.5 truncate text-[13px] {{ $thread->unread_count ? 'font-semibold text-ink-800' : 'text-ink-500' }}">
                                    @if ($last)
                                        {{ $last->pengirim === ($isStudent ? 'siswa' : 'guru_bk') ? 'Kamu: ' : '' }}{{ $last->isi_pesan }}
                                    @endif
                                </p>
                            </div>
                            @if ($thread->unread_count)
                                <span
                                    class="bg-brand-600 grid min-w-5 shrink-0 place-items-center rounded-full px-1.5 text-[11px] leading-5 font-bold text-white"
                                    aria-label="{{ $thread->unread_count }} pesan belum dibaca"
                                >{{ $thread->unread_count }}</span>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</x-layouts.app>
