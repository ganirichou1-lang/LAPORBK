{{-- Kotak masuk pesan (daftar percakapan konsultasi). --}}
@php($isStudent = auth()->user()->isSiswa())
<x-layouts.app title="Pesan" nav="messages" :wide="true" size="full">
    <x-page-header title="Pesan" :subtitle="$isStudent ? 'Percakapan pribadimu dengan Guru BK' : 'Percakapan dengan siswa'" />

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
    @forelse ($threads as $thread)
        @php($name = $isStudent ? $thread->guruBk?->nama_guru : $thread->siswa?->nama_siswa)
        @php($last = $thread->pesanTerakhir)
        <a href="{{ route('consultations.show', $thread) }}" class="card card-pad card-link flex items-center gap-3.5">
            <x-avatar :name="$name ?? '?'" size="lg" />
            <div class="min-w-0 flex-1">
                <div class="flex items-baseline justify-between gap-2">
                    <p class="truncate text-[15px] font-semibold text-ink-900">{{ $name }}</p>
                    <span class="shrink-0 text-[11px] text-ink-400">{{ $last?->waktu_kirim?->isToday() ? $last->waktu_kirim->format('H.i') : $last?->waktu_kirim?->translatedFormat('j M') }}</span>
                </div>
                <p class="truncate text-xs font-medium text-brand-700">{{ $thread->topik_konsultasi }}</p>
                <p class="mt-0.5 truncate text-[13px] {{ $thread->unread_count ? 'font-semibold text-ink-800' : 'text-ink-500' }}">
                    @if ($last)
                        {{ $last->pengirim === ($isStudent ? 'siswa' : 'guru_bk') ? 'Kamu: ' : '' }}{{ $last->isi_pesan }}
                    @endif
                </p>
            </div>
            @if ($thread->unread_count)
                <span class="grid min-w-5 place-items-center rounded-full bg-brand-600 px-1.5 text-[11px] font-bold leading-5 text-white" aria-label="{{ $thread->unread_count }} pesan belum dibaca">{{ $thread->unread_count }}</span>
            @endif
        </a>
    @empty
        <x-empty-state class="md:col-span-2 xl:col-span-3" icon="message" title="Belum ada percakapan"
                       :text="$isStudent ? 'Percakapan dimulai setelah kamu mengajukan konsultasi dan mengirim pesan.' : 'Percakapan akan muncul saat siswa mengirim pesan.'">
            @if ($isStudent)
                <a href="{{ route('consultations.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" />Ajukan konsultasi</a>
            @endif
        </x-empty-state>
    @endforelse
    </div>
</x-layouts.app>
