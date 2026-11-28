{{-- Halaman notifikasi (ikon lonceng). --}}
<x-layouts.app title="Notifikasi" wide>
    <x-page-header
        title="Notifikasi"
        :subtitle="$unreadTotal > 0 ? $unreadTotal.' notifikasi belum dibaca' : 'Semua notifikasi sudah dibaca'"
    >
        @if ($unreadTotal > 0)
            <x-slot:actions>
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn-secondary btn-sm">
                        <x-icon name="check" class="size-4" />Tandai semua dibaca
                    </button>
                </form>
            </x-slot:actions>
        @endif
    </x-page-header>

    {{-- Filter: semua / belum dibaca --}}
    <nav class="mb-4 flex gap-2" aria-label="Saring notifikasi">
        @foreach (['' => 'Semua', 'belum-dibaca' => 'Belum dibaca'] as $value => $label)
            @php $active = ($onlyUnread ? 'belum-dibaca' : '') === $value; @endphp
            <a
                href="{{ route('notifications.index', array_filter(['filter' => $value])) }}"
                @if ($active) aria-current="true" @endif
                class="inline-flex min-h-9 items-center rounded-full border px-4 text-[13px] font-semibold transition {{ $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-line bg-white text-ink-600 hover:border-brand-300' }}"
            >{{ $label }}</a>
        @endforeach
    </nav>

    {{-- Daftar notifikasi --}}
    <section class="card overflow-hidden">
        @forelse ($notifications as $notification)
            @php $unread = $notification->read_at === null; @endphp
            <form
                method="POST"
                action="{{ route('notifications.open', $notification->id) }}"
                class="border-line/70 border-b last:border-b-0"
                data-allow-resubmit
            >
                @csrf
                <button
                    type="submit"
                    class="flex w-full items-start gap-3.5 px-4 py-3.5 text-left transition hover:bg-surface sm:px-5 {{ $unread ? 'bg-brand-50/50' : '' }}"
                >
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $unread ? 'bg-brand-600 text-white' : 'bg-surface text-ink-500' }}">
                        <x-icon :name="$notification->data['ikon'] ?? 'bell'" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-start justify-between gap-3">
                            <span class="text-[14.5px] {{ $unread ? 'font-bold text-ink-900' : 'font-semibold text-ink-700' }}">{{ $notification->data['judul'] ?? 'Notifikasi' }}</span>
                            <span class="text-ink-400 shrink-0 text-xs">{{ $notification->created_at?->diffForHumans() }}</span>
                        </span>
                        <span class="text-ink-600 mt-0.5 block text-[13px] leading-5">{{ $notification->data['pesan'] ?? '' }}</span>
                    </span>
                    @if ($unread)
                        <span
                            class="bg-brand-600 mt-1.5 size-2.5 shrink-0 rounded-full"
                            aria-label="Belum dibaca"
                        ></span>
                    @endif
                </button>
            </form>
        @empty
            <x-empty-state
                icon="bell"
                :title="$onlyUnread ? 'Tidak ada notifikasi baru' : 'Belum ada notifikasi'"
                text="Pemberitahuan tentang laporan, jadwal konsultasi, dan pengingat akan muncul di sini."
                class="rounded-none border-0 shadow-none"
            />
        @endforelse
    </section>

    <div class="mt-5">{{ $notifications->links() }}</div>
</x-layouts.app>
