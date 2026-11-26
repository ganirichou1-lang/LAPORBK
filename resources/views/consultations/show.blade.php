@php
    $user = auth()->user();
    $isStudent = $user->isSiswa();
    $other = $isStudent ? $consultation->guruBk : $consultation->siswa;
    $otherName = $isStudent ? $consultation->guruBk?->nama_guru : $consultation->siswa?->nama_siswa;
    $mineSender = $isStudent ? 'siswa' : 'guru_bk';
    $closed = $consultation->isClosed();
    $lastId = $consultation->pesan->max('id_pesan') ?? 0;
    $back = $isStudent ? route('consultations.index') : route('messages.index');
@endphp
<x-layouts.app title="Ruang chat" :nav="$isStudent ? 'schedule' : 'messages'">
    <header class="mb-4 flex items-center gap-3">
        <a href="{{ $back }}" class="icon-btn" aria-label="Kembali"><x-icon name="arrow-left" /></a>
        <x-avatar :name="$otherName ?? '?'" />
        <div class="min-w-0 flex-1">
            <h1 class="truncate text-[17px] font-bold leading-6 text-ink-900">{{ $otherName }}</h1>
            <p class="flex items-center gap-1.5 text-[13px] text-ink-500">
                @if ($isStudent && $consultation->guruBk?->isOnline())
                    <span class="size-2 rounded-full bg-emerald-500"></span>Online ·
                @endif
                {{ $isStudent ? 'Guru BK' : 'Siswa · '.$consultation->siswa?->rombel }}
            </p>
        </div>
        @if ($consultation->hasil)
            <a href="{{ route('consultations.result', $consultation) }}" class="icon-btn" aria-label="Lihat hasil konsultasi"><x-icon name="clipboard" /></a>
        @endif
    </header>

    {{-- Info sesi --}}
    <div class="flex items-center gap-3 rounded-2xl border border-brand-100 bg-brand-50 px-4 py-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-brand-600"><x-icon :name="$consultation->metode->icon()" /></span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-brand-900">{{ $consultation->topik_konsultasi }}</p>
            <p class="text-xs text-brand-800/80">
                Sesi {{ strtolower($consultation->metode->label()) }}
                @if ($consultation->jadwal_konsultasi) · {{ $consultation->jadwal_konsultasi->translatedFormat('j M') }}, {{ $consultation->rentangJam() }} @endif
            </p>
        </div>
        <x-badge :status="$consultation->status_konsultasi" />
    </div>

    {{-- Aksi Guru BK --}}
    @can('manage', $consultation)
        @unless ($closed)
            <div class="mt-3 flex flex-wrap gap-2">
                @if ($consultation->status_konsultasi === \App\Enums\StatusKonsultasi::Menunggu && $consultation->jadwal_konsultasi)
                    <form method="POST" action="{{ route('consultations.update', $consultation) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status_konsultasi" value="berlangsung">
                        <button type="submit" class="btn-primary btn-sm"><x-icon name="check" class="size-4" />Terima pengajuan</button>
                    </form>
                @endif
                <a href="{{ route('consultations.result.create', $consultation) }}" class="btn-soft btn-sm"><x-icon name="clipboard" class="size-4" />Akhiri & tulis hasil</a>
            </div>
        @endunless
    @endcan

    {{-- Percakapan --}}
    <section class="mt-4" data-chat data-poll-url="{{ route('consultations.messages.index', $consultation) }}"
             data-last-id="{{ $lastId }}" data-closed="{{ $closed ? 1 : 0 }}" aria-label="Percakapan">
        <div class="card max-h-[58vh] min-h-64 space-y-3 overflow-y-auto p-4" data-chat-list tabindex="0">
            @php($lastDate = null)
            @forelse ($consultation->pesan as $message)
                @php($date = $message->waktu_kirim?->toDateString())
                @if ($date !== $lastDate)
                    @php($lastDate = $date)
                    <p class="py-1 text-center text-xs text-ink-400">
                        {{ $message->waktu_kirim?->isToday() ? 'Hari ini' : $message->waktu_kirim?->translatedFormat('j F Y') }}
                    </p>
                @endif
                @php($mine = $message->pengirim === $mineSender)
                <div class="flex flex-col {{ $mine ? 'items-end' : 'items-start' }}">
                    <div class="bubble {{ $mine ? 'bubble-out' : 'bubble-in' }}">{{ $message->isi_pesan }}</div>
                    <span class="mt-1 px-1 text-[11px] text-ink-400">{{ $message->waktu_kirim?->format('H.i') }}</span>
                </div>
            @empty
                <div class="grid h-48 place-items-center text-center" data-chat-empty>
                    <div>
                        <span class="mx-auto grid size-12 place-items-center rounded-full bg-brand-50 text-brand-600"><x-icon name="message" class="size-6" /></span>
                        <p class="mt-3 text-sm font-semibold text-ink-900">Belum ada pesan</p>
                        <p class="muted mt-1">{{ $isStudent ? 'Sapa Guru BK untuk memulai percakapan.' : 'Siswa belum mengirim pesan.' }}</p>
                    </div>
                </div>
            @endforelse
        </div>

        <p class="mt-2 flex items-center justify-center gap-1.5 text-xs text-ink-400"><x-icon name="lock" class="size-3.5" />Percakapan ini bersifat pribadi dan aman</p>

        <div id="bawah" class="sticky bottom-24 z-10 mt-3 lg:bottom-4">
            @if ($closed)
                <div class="card card-pad flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-ink-600">
                        {{ $consultation->status_konsultasi === \App\Enums\StatusKonsultasi::Selesai ? 'Sesi ini sudah selesai, percakapan ditutup.' : 'Pengajuan ini dibatalkan, percakapan ditutup.' }}
                    </p>
                    @if ($consultation->hasil)
                        <a href="{{ route('consultations.result', $consultation) }}" class="btn-soft btn-sm">Lihat hasil konsultasi</a>
                    @endif
                </div>
            @else
                <form method="POST" action="{{ route('consultations.messages.store', $consultation) }}" class="card flex items-end gap-2 p-2 shadow-[0_12px_30px_-18px_rgba(26,33,80,0.35)]" data-allow-resubmit>
                    @csrf
                    <label for="isi_pesan" class="sr-only">Tulis pesan</label>
                    <textarea id="isi_pesan" name="isi_pesan" rows="1" maxlength="5000" required data-autogrow data-submit-on-enter
                              placeholder="Tulis pesan..." class="max-h-40 min-h-11 flex-1 resize-none rounded-xl bg-transparent px-3 py-2.5 text-sm text-ink-900 outline-none placeholder:text-ink-400">{{ old('isi_pesan') }}</textarea>
                    <button type="submit" class="grid size-11 shrink-0 place-items-center rounded-full bg-brand-600 text-white transition hover:bg-brand-700" aria-label="Kirim pesan">
                        <x-icon name="send" class="size-5" />
                    </button>
                </form>
            @endif
        </div>
    </section>
</x-layouts.app>
