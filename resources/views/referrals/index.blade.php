{{-- Pembimbing Siswa: surat panggilan orang tua titipan Guru BK (terima → serahkan ke orang tua). --}}
@use('App\Enums\StatusRujukan')
<x-layouts.app title="Surat masuk" nav="referrals" wide>
    <x-page-header
        title="Surat panggilan orang tua"
        subtitle="Titipan surat dari Guru BK untuk diteruskan ke orang tua siswa bimbingan Anda."
    />

    {{-- Alur singkat --}}
    <ol class="mb-5 grid gap-2.5 sm:grid-cols-3" aria-label="Alur surat panggilan">
        @foreach ([
            ['inbox', 'Terima surat', 'Konfirmasi bahwa surat dari Guru BK sudah Anda terima.'],
            ['download', 'Cetak & serahkan', 'Unduh PDF, cetak, lalu serahkan ke orang tua/wali siswa.'],
            ['check-circle', 'Tandai diserahkan', 'Guru BK otomatis diberi tahu surat sudah sampai.'],
        ] as $i => [$icon, $step, $hint])
            <li class="card flex items-start gap-3 p-3.5">
                <span class="icon-tile bg-brand-50 text-brand-600 size-9 shrink-0"><x-icon :name="$icon" class="size-4.5" /></span>
                <span class="min-w-0">
                    <span class="text-ink-900 block text-[13px] font-semibold">{{ $i + 1 }}. {{ $step }}</span>
                    <span class="text-ink-500 block text-xs leading-5">{{ $hint }}</span>
                </span>
            </li>
        @endforeach
    </ol>

    {{-- Filter status --}}
    <nav class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" aria-label="Filter status surat">
        @foreach ($filters as $value => $label)
            @php($active = $filter === $value)
            <a
                href="{{ route('referrals.index', ['status' => $value]) }}"
                @if ($active) aria-current="page" @endif
                class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border px-4 text-[13px] font-semibold transition {{ $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-line bg-white text-ink-600 hover:border-brand-300' }}"
            >
                {{ $label }}
                <span class="rounded-full px-1.5 text-[11px] {{ $active ? 'bg-white/20' : 'bg-surface text-ink-500' }}">{{ $counts[$value] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="space-y-4">
        @forelse ($referrals as $referral)
            @php($student = $referral->siswaDipanggil())
            @php($letter = $referral->surat)
            @php($late = ! $referral->sudahDiserahkan() && $referral->tanggal_panggilan->isPast())
            <article id="rujukan-{{ $referral->id_rujukan }}" class="card scroll-mt-24 p-4 sm:p-5">
                <div class="flex items-start gap-3">
                    <x-avatar :name="$student?->nama_siswa ?? '?'" />
                    <div class="min-w-0 flex-1">
                        <p class="text-ink-900 truncate text-[15px] font-semibold">{{ $student?->nama_siswa ?? 'Siswa' }}</p>
                        <p class="muted">NIS {{ $student?->nis }} · {{ $student?->rombel }}</p>
                    </div>
                    <x-badge :status="$referral->status_rujukan" />
                </div>

                <dl class="mt-4 grid gap-x-6 gap-y-3 text-[13px] sm:grid-cols-2">
                    <div>
                        <dt class="text-ink-500 text-xs font-semibold">Nomor surat</dt>
                        <dd class="text-ink-900 font-semibold">{{ $letter?->nomor_surat }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-500 text-xs font-semibold">Ditujukan kepada</dt>
                        <dd class="text-ink-900">{{ $letter?->sapaan() }} ({{ $letter?->hubungan }})</dd>
                    </div>
                    <div>
                        <dt class="text-ink-500 text-xs font-semibold">Tanggal panggilan</dt>
                        <dd class="{{ $late ? 'font-semibold text-rose-700' : 'text-ink-900' }}">
                            {{ $referral->tanggal_panggilan->translatedFormat('l, j F Y · H.i') }}
                            @if ($late)
                                · sudah lewat
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-ink-500 text-xs font-semibold">Tempat</dt>
                        <dd class="text-ink-900">{{ $letter?->tempat }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-ink-500 text-xs font-semibold">Keperluan</dt>
                        <dd class="text-ink-800 leading-6">{{ $referral->laporan?->teksUntukSiswa($referral->keperluan, $student?->nis) ?? $referral->keperluan }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-ink-500 text-xs font-semibold">Dikirim oleh</dt>
                        <dd class="text-ink-900">
                            {{ $referral->laporan?->guruBk?->nama_guru ?? 'Guru BK' }} ·
                            {{ $referral->created_at?->translatedFormat('j M Y, H.i') }}
                        </dd>
                    </div>
                </dl>

                {{-- Jejak penyerahan --}}
                @if ($referral->tanggal_diterima || $referral->tanggal_diserahkan)
                    <ul class="border-line/70 text-ink-600 mt-4 space-y-1 border-t pt-3 text-xs">
                        @if ($referral->tanggal_diterima)
                            <li class="flex items-center gap-1.5">
                                <x-icon name="check" class="text-brand-600 size-3.5" />Diterima Anda
                                {{ $referral->tanggal_diterima->translatedFormat('j M Y, H.i') }}
                            </li>
                        @endif
                        @if ($referral->tanggal_diserahkan)
                            <li class="flex items-center gap-1.5">
                                <x-icon name="check-circle" class="size-3.5 text-emerald-600" />Diserahkan ke orang tua
                                {{ $referral->tanggal_diserahkan->translatedFormat('j M Y, H.i') }}
                            </li>
                        @endif
                    </ul>
                @endif
                @if ($referral->catatan_penyerahan)
                    <p class="bg-surface text-ink-700 mt-3 rounded-xl px-3.5 py-2.5 text-[13px] leading-5">
                        <span class="text-ink-500 font-semibold">Catatan penyerahan:</span> {{ $referral->catatan_penyerahan }}
                    </p>
                @endif

                {{-- Aksi --}}
                <div class="mt-4 flex flex-wrap items-start gap-2.5">
                    <a href="{{ route('referrals.letter', $referral) }}" class="btn-secondary btn-sm"
                        ><x-icon name="download" class="size-4" />Unduh surat (PDF)</a>

                    @if ($referral->status_rujukan === StatusRujukan::Menunggu)
                        <form method="POST" action="{{ route('referrals.receive', $referral) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-primary btn-sm">
                                <x-icon name="check" class="size-4" />Konfirmasi surat diterima
                            </button>
                        </form>
                    @endif
                </div>

                @if ($referral->status_rujukan === StatusRujukan::Diterima)
                    <form
                        method="POST"
                        action="{{ route('referrals.deliver', $referral) }}"
                        class="bg-surface mt-3 space-y-3 rounded-xl p-3.5"
                        novalidate
                    >
                        @csrf
                        @method('PATCH')
                        <label for="catatan-{{ $referral->id_rujukan }}" class="label"
                            >Catatan penyerahan <span class="text-ink-500 font-normal">(opsional)</span></label>
                        <textarea
                            id="catatan-{{ $referral->id_rujukan }}"
                            name="catatan_penyerahan"
                            rows="2"
                            maxlength="1000"
                            placeholder="Contoh: diserahkan langsung ke ayah siswa saat kunjungan rumah."
                            class="input"
                        ></textarea>
                        <button type="submit" class="btn-primary btn-sm">
                            <x-icon name="send" class="size-4" />Tandai sudah diserahkan ke orang tua
                        </button>
                    </form>
                @endif
            </article>
        @empty
            <x-empty-state
                icon="mail"
                :title="$filter === 'aktif' ? 'Tidak ada surat yang perlu ditindaklanjuti' : 'Belum ada surat'"
                text="Saat Guru BK memanggil orang tua siswa rayon Anda, suratnya dikirim ke sini terlebih dahulu."
            />
        @endforelse
    </div>

    <div class="mt-5">{{ $referrals->links() }}</div>
</x-layouts.app>
