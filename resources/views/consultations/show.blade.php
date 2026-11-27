{{-- Ruang chat konsultasi. --}}
@php
    $user = auth()->user();
    $isStudent = $user->isSiswa();
    $other = $isStudent ? $consultation->guruBk : $consultation->siswa;
    $otherName = $isStudent ? $consultation->guruBk?->nama_guru : $consultation->siswa?->nama_siswa;
    $mineSender = $isStudent ? 'siswa' : 'guru_bk';
    $closed = $consultation->isClosed();
    $lastId = $consultation->pesan->max('id_pesan') ?? 0;
    $back = $isStudent ? route('consultations.index') : route('messages.index');
    $canManage = $user->can('manage', $consultation);
@endphp
<x-layouts.app title="Ruang chat" :nav="$isStudent ? 'schedule' : 'messages'" :wide="true" size="full">
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_22rem]">
        {{-- Panel info sesi --}}
        <aside class="space-y-4 lg:sticky lg:top-24 lg:col-start-2 lg:row-start-1">
            <div class="card overflow-hidden">
                <div class="flex flex-col items-center bg-gradient-to-b from-brand-50 to-white px-5 pb-5 pt-6 text-center">
                    <x-avatar :name="$otherName ?? '?'" size="lg" />
                    <p class="mt-3 text-base font-bold text-ink-900">{{ $otherName }}</p>
                    <p class="mt-0.5 flex items-center gap-1.5 text-[13px] text-ink-500">
                        @if ($isStudent && $consultation->guruBk?->isOnline())
                            <span class="size-2 rounded-full bg-emerald-500"></span>Online ·
                        @endif
                        {{ $isStudent ? 'Guru BK' : 'Siswa · '.$consultation->siswa?->rombel }}
                    </p>
                </div>

                <dl class="divide-y divide-line/80 border-t border-line/80 text-[13px]">
                    <div class="flex items-start gap-3 px-5 py-3">
                        <dt class="flex w-20 shrink-0 items-center gap-1.5 text-ink-500"><x-icon name="tag" class="size-4" />Topik</dt>
                        <dd class="min-w-0 flex-1 break-words text-right font-semibold text-ink-900">{{ $consultation->topik_konsultasi }}</dd>
                    </div>
                    <div class="flex items-center gap-3 px-5 py-3">
                        <dt class="flex w-20 shrink-0 items-center gap-1.5 text-ink-500"><x-icon :name="$consultation->metode->icon()" class="size-4" />Metode</dt>
                        <dd class="flex-1 text-right font-semibold text-ink-900">Sesi {{ strtolower($consultation->metode->label()) }}</dd>
                    </div>
                    @if ($consultation->jadwal_konsultasi)
                        <div class="flex items-center gap-3 px-5 py-3">
                            <dt class="flex w-20 shrink-0 items-center gap-1.5 text-ink-500"><x-icon name="calendar" class="size-4" />Jadwal</dt>
                            <dd class="flex-1 text-right font-semibold text-ink-900">{{ $consultation->jadwal_konsultasi->translatedFormat('j M') }}, {{ $consultation->rentangJam() }}</dd>
                        </div>
                    @endif
                    <div class="flex items-center gap-3 px-5 py-3">
                        <dt class="flex w-20 shrink-0 items-center gap-1.5 text-ink-500"><x-icon name="info" class="size-4" />Status</dt>
                        <dd class="flex flex-1 justify-end"><x-badge :status="$consultation->status_konsultasi" /></dd>
                    </div>
                </dl>

                {{-- Aksi --}}
                @if (($canManage && ! $closed) || $consultation->hasil)
                    <div class="space-y-2 border-t border-line/80 p-4">
                        @if ($canManage && ! $closed)
                            @if ($consultation->status_konsultasi === \App\Enums\StatusKonsultasi::Menunggu && $consultation->jadwal_konsultasi)
                                <form method="POST" action="{{ route('consultations.update', $consultation) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status_konsultasi" value="berlangsung">
                                    <button type="submit" class="btn-primary btn-sm btn-block"><x-icon name="check" class="size-4" />Terima pengajuan</button>
                                </form>
                            @endif
                            <a href="{{ route('consultations.result.create', $consultation) }}" class="btn-soft btn-sm btn-block"><x-icon name="clipboard" class="size-4" />Akhiri & tulis hasil</a>
                        @endif
                        @if ($consultation->hasil)
                            <a href="{{ route('consultations.result', $consultation) }}" class="btn-soft btn-sm btn-block"><x-icon name="clipboard" class="size-4" />Lihat hasil konsultasi</a>
                        @endif
                    </div>
                @endif
            </div>

            <p class="flex items-center justify-center gap-1.5 text-xs text-ink-400"><x-icon name="lock" class="size-3.5" />Percakapan ini bersifat pribadi dan aman</p>
        </aside>

        {{-- Percakapan --}}
        <section class="card flex flex-col lg:col-start-1 lg:row-start-1 lg:h-[calc(100dvh-11rem)] lg:min-h-[32rem]" data-chat
                 data-poll-url="{{ route('consultations.messages.index', $consultation) }}"
                 data-last-id="{{ $lastId }}" data-closed="{{ $closed ? 1 : 0 }}" aria-label="Percakapan">
            <header class="flex items-center gap-3 border-b border-line/80 px-3 py-3 sm:px-5">
                <a href="{{ $back }}" class="icon-btn" aria-label="Kembali"><x-icon name="arrow-left" /></a>
                <x-avatar :name="$otherName ?? '?'" />
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-[17px] font-bold leading-6 text-ink-900">{{ $otherName }}</h1>
                    <p class="truncate text-[13px] text-ink-500">{{ $consultation->topik_konsultasi }}</p>
                </div>
            </header>

            <div class="max-h-[60vh] min-h-72 flex-1 space-y-3 overflow-y-auto bg-surface/60 px-4 py-5 sm:px-6 lg:max-h-none [&_.bubble]:max-w-[min(82%,42rem)]" data-chat-list tabindex="0">
                @php($lastDate = null)
                @forelse ($consultation->pesan as $message)
                    @php($date = $message->waktu_kirim?->toDateString())
                    @if ($date !== $lastDate)
                        @php($lastDate = $date)
                        <p class="py-1 text-center">
                            <span class="inline-block rounded-full bg-white px-3 py-1 text-[11px] font-medium text-ink-500 shadow-soft">
                                {{ $message->waktu_kirim?->isToday() ? 'Hari ini' : $message->waktu_kirim?->translatedFormat('j F Y') }}
                            </span>
                        </p>
                    @endif
                    @php($mine = $message->pengirim === $mineSender)
                    <div class="flex flex-col {{ $mine ? 'items-end' : 'items-start' }}">
                        <div class="bubble {{ $mine ? 'bubble-out' : 'bubble-in' }}">{{ $message->isi_pesan }}</div>
                        <span class="mt-1 px-1 text-[11px] text-ink-400">{{ $message->waktu_kirim?->format('H.i') }}</span>
                    </div>
                @empty
                    <div class="grid h-full min-h-48 place-items-center text-center" data-chat-empty>
                        <div>
                            <span class="mx-auto grid size-12 place-items-center rounded-full bg-brand-50 text-brand-600"><x-icon name="message" class="size-6" /></span>
                            <p class="mt-3 text-sm font-semibold text-ink-900">Belum ada pesan</p>
                            <p class="muted mt-1">{{ $isStudent ? 'Sapa Guru BK untuk memulai percakapan.' : 'Siswa belum mengirim pesan.' }}</p>
                        </div>
                    </div>
                @endforelse
            </div>

            <div id="bawah" class="border-t border-line/80 p-3 sm:p-4">
                @if ($closed)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-surface px-4 py-3">
                        <p class="text-sm text-ink-600">
                            {{ $consultation->status_konsultasi === \App\Enums\StatusKonsultasi::Selesai ? 'Sesi ini sudah selesai, percakapan ditutup.' : 'Pengajuan ini dibatalkan, percakapan ditutup.' }}
                        </p>
                        @if ($consultation->hasil)
                            <a href="{{ route('consultations.result', $consultation) }}" class="btn-soft btn-sm">Lihat hasil konsultasi</a>
                        @endif
                    </div>
                @else
                    <form method="POST" action="{{ route('consultations.messages.store', $consultation) }}" class="flex items-end gap-2 rounded-2xl border border-line bg-white p-1.5 transition focus-within:border-brand-300 focus-within:ring-4 focus-within:ring-brand-500/10" data-allow-resubmit>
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
    </div>
</x-layouts.app>
