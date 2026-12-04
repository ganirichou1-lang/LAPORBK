{{-- Halaman profil: data akun, status online otomatis Guru BK, ganti kata sandi, daftar kasus. --}}
@php
    $siswa = $user->siswa;
    $guru = $user->guruBk;
    $pembimbing = $user->pembimbing;
@endphp
<x-layouts.app title="Profil" nav="profile" :wide="true" size="full">
    <x-page-header title="Profil" subtitle="Akun dan keamananmu" />

    <div class="grid items-start gap-5 lg:grid-cols-[20rem_minmax(0,1fr)] xl:grid-cols-[22rem_minmax(0,1fr)]">
        {{-- Kolom samping: identitas & akun --}}
        <aside class="space-y-4">
            <section class="card overflow-hidden" aria-label="Data akun">
                <div class="from-brand-50 flex flex-col items-center bg-gradient-to-b to-white px-5 pt-6 pb-5 text-center">
                    <x-avatar :name="$user->name" size="xl" />
                    <h2 class="text-ink-900 mt-3 max-w-full truncate text-lg font-bold">{{ $user->name }}</h2>
                    <p class="muted max-w-full truncate">{{ $user->email }}</p>
                    <x-badge tone="info" :label="$user->role->label()" class="mt-2" />
                </div>

                <dl class="divide-line/80 border-line/80 divide-y border-t text-sm">
                    @if ($user->isSiswa())
                        <div class="flex items-center justify-between gap-3 px-5 py-3">
                            <dt class="text-ink-500 flex items-center gap-2">
                                <x-icon name="user" class="size-4" />NIS
                            </dt>
                            <dd class="text-ink-900 font-semibold">{{ $siswa?->nis ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 px-5 py-3">
                            <dt class="text-ink-500 flex items-center gap-2">
                                <x-icon name="users" class="size-4" />Rombel
                            </dt>
                            <dd class="text-ink-900 font-semibold">{{ $siswa?->rombel ?? '—' }}</dd>
                        </div>
                    @endif
                    @if ($user->isPembimbing())
                        <div class="flex items-center justify-between gap-3 px-5 py-3">
                            <dt class="text-ink-500 flex items-center gap-2">
                                <x-icon name="pin" class="size-4" />Rayon
                            </dt>
                            <dd class="text-ink-900 font-semibold">{{ $pembimbing?->rayon ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 px-5 py-3">
                            <dt class="text-ink-500 flex items-center gap-2">
                                <x-icon name="users" class="size-4" />Siswa bimbingan
                            </dt>
                            <dd class="text-ink-900 font-semibold">{{ $pembimbing?->siswa_count ?? 0 }}</dd>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <dt class="text-ink-500 flex items-center gap-2">
                            <x-icon name="shield" class="size-4" />Peran
                        </dt>
                        <dd class="text-ink-900 font-semibold">{{ $user->role->label() }}</dd>
                    </div>
                </dl>

                @if ($user->isGuruBk())
                    <div class="border-line/80 flex items-center justify-between gap-3 border-t px-5 py-3.5">
                        <div>
                            <p class="text-ink-900 text-sm font-semibold">Siap mendampingi</p>
                            <p class="muted">
                                {{ $guru?->isOnline() ? 'Online — siswa melihat kamu tersedia.' : 'Offline — kamu ditandai tidak tersedia.' }}
                            </p>
                            <p class="text-ink-400 mt-1 text-xs">
                                Diatur otomatis: online saat kamu membuka Ruang BK, offline sekitar 2 menit setelah
                                ditutup atau saat keluar.
                            </p>
                        </div>
                        @if ($guru)
                            <span
                                class="text-ink-500 ring-line inline-flex shrink-0 items-center gap-1 rounded-full bg-white px-2 py-1 text-[10.5px] font-semibold ring-1"
                                title="Status online diatur otomatis: online saat Anda membuka Ruang BK, offline saat ditutup."
                            >
                                <span class="relative flex size-1.5"
                                    ><span
                                        class="bg-sage-400 absolute inline-flex size-full animate-ping rounded-full opacity-75"
                                    ></span
                                    ><span class="bg-sage-500 relative inline-flex size-1.5 rounded-full"></span></span
                                >Otomatis
                            </span>
                        @endif
                    </div>
                @endif
            </section>

            {{-- Peringatan: akun belum tertaut ke data siswa / Guru BK / Pembimbing Siswa --}}
            @if (! $user->hasLinkedProfile())
                <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                    <p>
                        Akunmu belum tertaut ke data {{ $user->isSiswa() ? 'siswa' : $user->role->label() }}. Hubungi
                        admin sekolah agar fitur layanan dapat dipakai.
                    </p>
                </div>
            @endif

            {{-- Ganti kata sandi --}}
            <section class="card card-pad" aria-labelledby="sandi-title">
                <h2 id="sandi-title" class="text-ink-900 flex items-center gap-2 text-[15px] font-bold">
                    <x-icon name="lock" class="text-brand-600 size-4.5" />Ubah kata sandi
                </h2>
                <form method="POST" action="{{ route('profile.password') }}" class="mt-4 space-y-4" novalidate>
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="current_password" class="label">Kata sandi saat ini</label>
                        <x-password-input
                            id="current_password"
                            name="current_password"
                            autocomplete="current-password"
                            placeholder="Kata sandi saat ini"
                        />
                        <x-field-error name="current_password" />
                    </div>
                    <div>
                        <label for="new_password" class="label">Kata sandi baru</label>
                        <x-password-input
                            id="new_password"
                            name="password"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            minlength="8"
                        />
                        <x-field-error name="password" />
                    </div>
                    <div>
                        <label for="new_password_confirmation" class="label">Ulangi kata sandi baru</label>
                        <x-password-input
                            id="new_password_confirmation"
                            name="password_confirmation"
                            autocomplete="new-password"
                            placeholder="Ketik ulang"
                            minlength="8"
                        />
                    </div>
                    <button type="submit" class="btn-primary btn-block">Simpan kata sandi</button>
                </form>
            </section>

            <p class="text-ink-500 flex items-center justify-center gap-1.5 text-center text-xs">
                <x-icon name="lock" class="size-3.5" />Kesulitan dengan akunmu? Hubungi admin sekolah.
            </p>
        </aside>

        {{-- Kolom utama: laporan --}}
        <div class="min-w-0">
            @if ($user->isSiswa() && $siswa)
                <section aria-labelledby="kasus-siswa-title">
                    <div class="section-head mb-3">
                        <h2 id="kasus-siswa-title" class="section-title">Laporan dan kasus terkait saya</h2>
                        <span class="bg-brand-50 text-brand-700 rounded-full px-2.5 py-0.5 text-xs font-semibold">{{ $kasusList->count() }} laporan tercatat</span>
                    </div>

                    @if ($kasusList->isEmpty())
                        <div class="card card-pad py-10 text-center">
                            <span class="mx-auto mb-2 grid size-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                                <x-icon name="sparkle" class="size-6" />
                            </span>
                            <p class="text-ink-900 text-sm font-bold">Belum ada laporan</p>
                            <p class="muted mt-1 text-xs">
                                Aduanmu dan laporan yang dibuat Guru BK untukmu akan muncul di sini.
                            </p>
                        </div>
                    @else
                        <div class="grid items-start gap-4 xl:grid-cols-2">
                            @foreach ($kasusList as $kasus)
                                <article class="card card-pad">
                                    <div class="flex items-center justify-between gap-2">
                                        <div>
                                            <span class="text-brand-700 text-xs font-bold">{{ $kasus->kode() }}</span>
                                            <p class="text-ink-400 text-xs">
                                                {{ $kasus->sumber_laporan->label() }} · {{ $kasus->tanggal_laporan?->translatedFormat('d M Y') }}
                                            </p>
                                        </div>
                                        <x-badge :status="$kasus->status_kasus" />
                                    </div>

                                    <p class="text-ink-800 mt-2.5 line-clamp-4 text-sm leading-relaxed">
                                        {{ $kasus->isi_laporan }}
                                    </p>

                                    @if ($kasus->detail->isNotEmpty())
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            @foreach ($kasus->detail as $det)
                                                <span class="badge badge-neutral text-[10.5px]">{{ $det->kategori?->nama_kategori }}</span>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="mt-4 rounded-2xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50/80 via-white to-emerald-50/30 p-4">
                                        <div class="flex items-center gap-2 text-emerald-800">
                                            <span class="grid size-7 place-items-center rounded-xl bg-emerald-600 text-white shadow-sm">
                                                <x-icon name="sparkle" class="size-4" />
                                            </span>
                                            <div>
                                                <h3 class="text-[13.5px] font-bold text-emerald-950">
                                                    Tindak lanjut Guru BK
                                                </h3>
                                                <p class="text-[11px] text-emerald-700">
                                                    Catatan pendampingan terkait laporan ini
                                                </p>
                                            </div>
                                        </div>

                                        @if ($kasus->tindakLanjut->isNotEmpty())
                                            <div class="mt-3 space-y-2.5 divide-y divide-emerald-100 border-t border-emerald-100/80 pt-2.5">
                                                @foreach ($kasus->tindakLanjut as $tl)
                                                    <div class="pt-2.5 first:pt-0">
                                                        <div class="flex items-center justify-between text-xs">
                                                            <span class="flex items-center gap-1.5 font-semibold text-emerald-950">
                                                                <x-icon
                                                                    name="check-circle"
                                                                    class="size-3.5 shrink-0 text-emerald-600"
                                                                />
                                                                {{ $tl->bentuk_tindakan }}
                                                            </span>
                                                            <span class="text-[10.5px] text-emerald-600">{{ $tl->tanggal_tindak_lanjut?->translatedFormat('d M Y') }}</span>
                                                        </div>
                                                        @if ($tl->hasil_tindak_lanjut)
                                                            <p class="text-ink-600 mt-1 rounded-lg border border-emerald-100 bg-white/70 p-2 pl-5 text-xs leading-relaxed">
                                                                <span class="mb-0.5 block text-[10.5px] font-semibold text-emerald-800">Catatan tindak lanjut:</span>
                                                                {{ $tl->hasil_tindak_lanjut }}
                                                            </p>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-ink-600 mt-3 rounded-xl border border-emerald-100 bg-white/80 p-3 text-center text-xs">
                                                <p class="font-medium text-emerald-900">Belum ada tindak lanjut</p>
                                                <p class="text-ink-500 mt-0.5 text-[11px]">
                                                    Catatan pendampingan Guru BK akan muncul di sini.
                                                </p>
                                            </div>
                                        @endif

                                        <div class="mt-3.5 flex items-center justify-between gap-3 border-t border-emerald-100 pt-2.5">
                                            <span class="text-[11px] text-emerald-700 italic">
                                                {{ $kasus->nis_terlapor ? 'Namamu dan isi laporan ini hanya diketahui kamu dan Guru BK.' : 'Hanya kamu dan Guru BK terkait yang dapat melihat laporan ini.' }}
                                            </span>
                                            <a
                                                href="{{ route('reports.show', $kasus) }}"
                                                class="text-brand-600 hover:text-brand-800 flex shrink-0 items-center gap-1 text-[11.5px] font-bold"
                                            >
                                                Detail laporan <x-icon name="arrow-right" class="size-3" />
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Catatan laporan saat siswa ini dilaporkan siswa lain: tanpa nama pelapor & tanpa isi laporan --}}
                @if ($laporanTentangSaya->isNotEmpty())
                    <section class="mt-8" aria-labelledby="kasus-terlapor-title">
                        <div class="section-head mb-3">
                            <h2 id="kasus-terlapor-title" class="section-title">Catatan laporan tentang saya</h2>
                            <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">{{ $laporanTentangSaya->count() }} laporan</span>
                        </div>
                        <p class="text-ink-500 mb-3 flex items-start gap-1.5 text-xs leading-5">
                            <x-icon name="lock" class="mt-0.5 size-3.5 shrink-0" />
                            Kamu dilaporkan oleh siswa lain. Untuk melindungi semua pihak, nama pelapor dan isi laporannya
                            dirahasiakan. Guru BK akan menjelaskannya saat pendampingan.
                        </p>

                        <div class="grid items-start gap-4 xl:grid-cols-2">
                            @foreach ($laporanTentangSaya as $kasus)
                                <article class="card card-pad">
                                    <div class="flex items-center justify-between gap-2">
                                        <div>
                                            <span class="text-brand-700 text-xs font-bold">{{ $kasus->kode() }}</span>
                                            <p class="text-ink-400 text-xs">
                                                Dilaporkan siswa lain · {{ $kasus->tanggal_laporan?->translatedFormat('d M Y') }}
                                            </p>
                                        </div>
                                        <x-badge :status="$kasus->status_kasus" />
                                    </div>

                                    <dl class="mt-3 grid grid-cols-2 gap-2 text-xs">
                                        <div class="bg-surface rounded-xl px-3 py-2">
                                            <dt class="text-ink-500 font-semibold">Pelapor</dt>
                                            <dd class="text-ink-900 mt-0.5 flex items-center gap-1 font-semibold">
                                                <x-icon name="lock" class="size-3.5" />Dirahasiakan
                                            </dd>
                                        </div>
                                        <div class="bg-surface rounded-xl px-3 py-2">
                                            <dt class="text-ink-500 font-semibold">Ditangani</dt>
                                            <dd class="text-ink-900 mt-0.5 truncate font-semibold">{{ $kasus->guruBk?->nama_guru ?? 'Guru BK' }}</dd>
                                        </div>
                                    </dl>

                                    @if ($kasus->detail->isNotEmpty())
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            @foreach ($kasus->detail as $det)
                                                <span class="badge badge-neutral text-[10.5px]">{{ $det->kategori?->nama_kategori }}</span>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="border-line/80 mt-4 border-t pt-3">
                                        <h3 class="text-ink-900 text-[13px] font-bold">Tindak lanjut Guru BK</h3>
                                        @forelse ($kasus->tindakLanjutUntukTerlapor() as $tl)
                                            <div class="mt-2 text-xs">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-ink-800 font-semibold">{{ $kasus->samarkanPelapor($tl->bentuk_tindakan) }}</span>
                                                    <span class="text-ink-400 shrink-0 text-[10.5px]">{{ $tl->tanggal_tindak_lanjut?->translatedFormat('d M Y') }}</span>
                                                </div>
                                                @if ($tl->hasil_tindak_lanjut)
                                                    <p class="text-ink-600 bg-surface mt-1 rounded-lg p-2 leading-relaxed">
                                                        {{ $kasus->samarkanPelapor($tl->hasil_tindak_lanjut) }}
                                                    </p>
                                                @endif
                                            </div>
                                        @empty
                                            <p class="text-ink-500 mt-1 text-xs">Belum ada tindak lanjut dari Guru BK.</p>
                                        @endforelse
                                    </div>

                                    @if ($kasus->status_kasus === \App\Enums\StatusKasus::Selesai && $kasus->kesimpulan_laporan)
                                        <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3">
                                            <p class="text-xs font-semibold text-emerald-800">Kesimpulan Guru BK</p>
                                            <p class="mt-1 text-xs leading-5 whitespace-pre-line text-emerald-950">{{ $kasus->samarkanPelapor($kasus->kesimpulan_laporan) }}</p>
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            @elseif ($user->isGuruBk() && $guru)
                <section aria-labelledby="laporan-guru-title">
                    <div class="section-head mb-3">
                        <h2 id="laporan-guru-title" class="section-title">Laporan siswa dan aduan</h2>
                        <a href="{{ route('reports.index') }}" class="section-link">Kelola laporan</a>
                    </div>

                    @if ($kasusList->isEmpty())
                        <div class="card card-pad py-10 text-center">
                            <p class="text-ink-700 text-sm font-medium">Belum ada laporan</p>
                            <p class="muted mt-1 text-xs">
                                Aduan siswa dan laporan yang Anda buat akan muncul di sini.
                            </p>
                        </div>
                    @else
                        {{-- Daftar laporan: baris panjang ke samping seperti daftar chat WhatsApp. --}}
                        <div class="card divide-line/80 divide-y overflow-hidden">
                            @foreach ($kasusList as $kasus)
                                <a
                                    href="{{ route('reports.show', $kasus) }}"
                                    class="hover:bg-brand-50/60 flex items-center gap-3.5 px-4 py-3.5 transition-colors sm:px-5"
                                >
                                    <x-avatar :name="$kasus->siswa?->nama_siswa ?? 'Siswa'" size="lg" />
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-ink-900 truncate text-sm font-bold">
                                                {{ $kasus->siswa?->nama_siswa ?? 'Siswa' }}
                                            </p>
                                            <x-badge :status="$kasus->status_kasus" class="shrink-0" />
                                        </div>
                                        <p class="text-ink-400 truncate text-xs">
                                            NIS {{ $kasus->nis }} · {{ $kasus->siswa?->rombel }} · {{ $kasus->sumber_laporan->label() }}
                                        </p>
                                        <div class="mt-0.5 flex items-center justify-between gap-3">
                                            <p class="text-ink-600 min-w-0 truncate text-[13px]">
                                                {{ $kasus->isi_laporan }}
                                            </p>
                                            <span class="flex shrink-0 items-center gap-1 text-xs font-semibold text-emerald-700">
                                                <x-icon name="sparkle" class="size-3.5 text-emerald-600" />
                                                {{ $kasus->tindakLanjut->count() }} Tindak Lanjut
                                            </span>
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>
            @elseif ($user->isPembimbing() && $pembimbing)
                <section aria-labelledby="ps-title">
                    <div class="section-head mb-3">
                        <h2 id="ps-title" class="section-title">Tugas Pembimbing Siswa</h2>
                    </div>
                    {{-- Hanya keterangan (bukan tombol): halaman Surat & Siswa sudah ada di menu samping. --}}
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="card flex items-center gap-3.5 p-4">
                            <span class="icon-tile bg-amber-50 text-amber-600"><x-icon name="mail" /></span>
                            <span class="min-w-0">
                                <span class="text-ink-900 block text-sm font-semibold">Surat panggilan orang tua</span>
                                <span class="text-ink-500 block text-xs">Terima dari Guru BK, serahkan ke orang tua</span>
                            </span>
                        </div>
                        <div class="card flex items-center gap-3.5 p-4">
                            <span class="icon-tile bg-brand-50 text-brand-600"><x-icon name="users" /></span>
                            <span class="min-w-0">
                                <span class="text-ink-900 block text-sm font-semibold">Siswa bimbingan</span>
                                <span class="text-ink-500 block text-xs">Rayon {{ $pembimbing->rayon }} · {{ $pembimbing->siswa_count }} siswa</span>
                            </span>
                        </div>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-layouts.app>
