{{-- Halaman "Pengajuan konsultasi" Guru BK: terima, ubah waktu, atau batalkan pengajuan siswa. --}}
<x-layouts.app title="Pengajuan konsultasi" nav="requests" :wide="true">
    <x-page-header
        title="Pengajuan konsultasi"
        :subtitle="$pending->count().' pengajuan menunggu ditinjau · Guru BK'"
    />

    @forelse ($pending as $item)
        <article id="pengajuan-{{ $item->id_konsultasi }}" class="card card-pad mb-3.5 scroll-mt-24">
            <div class="flex items-center gap-3">
                <x-avatar :name="$item->siswa?->nama_siswa ?? '?'" />
                <div class="min-w-0 flex-1">
                    <p class="text-ink-900 truncate text-[15px] font-semibold">
                        {{ $item->siswa?->nama_siswa }}
                    </p>
                    <p class="muted">NIS {{ $item->nis }} · {{ $item->siswa?->rombel }}</p>
                </div>
                <x-badge :status="$item->status_konsultasi" />
            </div>

            <h3 class="text-ink-900 mt-3 text-[15px] font-semibold">{{ $item->topik_konsultasi }}</h3>
            <p class="text-ink-500 mt-1 flex items-center gap-1.5 text-[13px]">
                <x-icon :name="$item->metode->icon()" class="size-4" />
                {{ $item->metode->label() }}
                @if ($item->jadwal_konsultasi) ·{{ $item->jadwal_konsultasi->translatedFormat('j M Y') }}·{{ $item->rentangJam() }} @else ·
                belum ada jadwal @endif
            </p>

            <div class="mt-4 grid grid-cols-3 gap-2">
                @if ($item->jadwal_konsultasi)
                    <form method="POST" action="{{ route('consultations.update', $item) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status_konsultasi" value="berlangsung" />
                        <button type="submit" class="btn-primary btn-sm w-full">
                            <x-icon name="check" class="size-4" />Terima
                        </button>
                    </form>
                @else
                    <span
                        class="btn-outline btn-sm w-full cursor-not-allowed opacity-50"
                        aria-disabled="true"
                    >Terima</span>
                @endif

                <button
                    type="button"
                    class="btn-soft btn-sm w-full"
                    data-toggle-target="reschedule-{{ $item->id_konsultasi }}"
                    aria-expanded="false"
                    aria-controls="reschedule-{{ $item->id_konsultasi }}"
                >
                    <x-icon name="clock" class="size-4" />Ubah waktu
                </button>

                <form
                    method="POST"
                    action="{{ route('consultations.update', $item) }}"
                    data-confirm="Batalkan pengajuan dari {{ $item->siswa?->nama_siswa }}?"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status_konsultasi" value="dibatalkan" />
                    <button type="submit" class="btn-danger-soft btn-sm w-full">Batalkan</button>
                </form>
            </div>

            @include('consultations.partials.reschedule-form', [
                'consultation' => $item,
                'formId' => 'reschedule-'.$item->id_konsultasi,
            ])
        </article>
    @empty
        <x-empty-state
            icon="check-circle"
            title="Tidak ada pengajuan menunggu"
            text="Pengajuan baru dari siswa akan muncul di sini."
        />
    @endforelse
</x-layouts.app>
