{{-- Halaman profil: data akun, status online otomatis Guru BK, ganti kata sandi, daftar kasus. --}}
@php
    $siswa = $user->siswa;
    $guru = $user->guruBk;
@endphp
<x-layouts.app title="Profil" nav="profile" :wide="true" size="full">
    <x-page-header title="Profil" subtitle="Akun dan keamananmu" />

    <div class="grid items-start gap-5 lg:grid-cols-[20rem_minmax(0,1fr)] xl:grid-cols-[22rem_minmax(0,1fr)]">
        {{-- Kolom samping: identitas & akun --}}
        <aside class="space-y-4">
            <section class="card overflow-hidden" aria-label="Data akun">
                <div class="flex flex-col items-center bg-gradient-to-b from-brand-50 to-white px-5 pb-5 pt-6 text-center">
                    <x-avatar :name="$user->name" size="xl" />
                    <h2 class="mt-3 max-w-full truncate text-lg font-bold text-ink-900">{{ $user->name }}</h2>
                    <p class="muted max-w-full truncate">{{ $user->email }}</p>
                    <x-badge tone="info" :label="$user->role->label()" class="mt-2" />
                </div>

                <dl class="divide-y divide-line/80 border-t border-line/80 text-sm">
                    @if ($user->isSiswa())
                        <div class="flex items-center justify-between gap-3 px-5 py-3"><dt class="flex items-center gap-2 text-ink-500"><x-icon name="user" class="size-4" />NIS</dt><dd class="font-semibold text-ink-900">{{ $siswa?->nis ?? '—' }}</dd></div>
                        <div class="flex items-center justify-between gap-3 px-5 py-3"><dt class="flex items-center gap-2 text-ink-500"><x-icon name="users" class="size-4" />Rombel</dt><dd class="font-semibold text-ink-900">{{ $siswa?->rombel ?? '—' }}</dd></div>
                    @endif
                    <div class="flex items-center justify-between gap-3 px-5 py-3"><dt class="flex items-center gap-2 text-ink-500"><x-icon name="shield" class="size-4" />Peran</dt><dd class="font-semibold text-ink-900">{{ $user->role->label() }}</dd></div>
                </dl>

                @if ($user->isGuruBk())
                    <div class="flex items-center justify-between gap-3 border-t border-line/80 px-5 py-3.5">
                        <div>
                            <p class="text-sm font-semibold text-ink-900">Siap mendampingi</p>
                            <p class="muted">{{ $guru?->isOnline() ? 'Online — siswa melihat kamu tersedia.' : 'Offline — kamu ditandai tidak tersedia.' }}</p>
                            <p class="mt-1 text-xs text-ink-400">Diatur otomatis: online saat kamu membuka Ruang BK, offline sekitar 2 menit setelah ditutup atau saat keluar.</p>
                        </div>
                        @if ($guru)
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-white px-2 py-1 text-[10.5px] font-semibold text-ink-500 ring-1 ring-line" title="Status online diatur otomatis: online saat Anda membuka Ruang BK, offline saat ditutup.">
                                <span class="relative flex size-1.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-sage-400 opacity-75"></span><span class="relative inline-flex size-1.5 rounded-full bg-sage-500"></span></span>Otomatis
                            </span>
                        @endif
                    </div>
                @endif
            </section>

            {{-- Peringatan: akun belum tertaut ke data siswa / Guru BK --}}
            @if (($user->isSiswa() && ! $siswa) || ($user->isGuruBk() && ! $guru))
                <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                    <p>Akunmu belum tertaut ke data {{ $user->isGuruBk() ? 'Guru BK' : 'siswa' }}. Hubungi admin sekolah agar fitur layanan dapat dipakai.</p>
                </div>
            @endif

            {{-- Ganti kata sandi --}}
            <section class="card card-pad" aria-labelledby="sandi-title">
                <h2 id="sandi-title" class="flex items-center gap-2 text-[15px] font-bold text-ink-900"><x-icon name="lock" class="size-4.5 text-brand-600" />Ubah kata sandi</h2>
                <form method="POST" action="{{ route('profile.password') }}" class="mt-4 space-y-4" novalidate>
                    @csrf @method('PATCH')
                    <div>
                        <label for="current_password" class="label">Kata sandi saat ini</label>
                        <x-password-input id="current_password" name="current_password" autocomplete="current-password" placeholder="Kata sandi saat ini" />
                        <x-field-error name="current_password" />
                    </div>
                    <div>
                        <label for="new_password" class="label">Kata sandi baru</label>
                        <x-password-input id="new_password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" minlength="8" />
                        <x-field-error name="password" />
                    </div>
                    <div>
                        <label for="new_password_confirmation" class="label">Ulangi kata sandi baru</label>
                        <x-password-input id="new_password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Ketik ulang" minlength="8" />
                    </div>
                    <button type="submit" class="btn-primary btn-block">Simpan kata sandi</button>
                </form>
            </section>

            {{-- Tombol keluar --}}
            <form method="POST" action="{{ route('logout') }}" data-allow-resubmit>
                @csrf
                <button type="submit" class="btn-danger-soft btn-block min-h-12"><x-icon name="log-out" class="size-5" />Keluar</button>
            </form>

            <p class="flex items-center justify-center gap-1.5 text-center text-xs text-ink-500"><x-icon name="lock" class="size-3.5" />Kesulitan dengan akunmu? Hubungi admin sekolah.</p>
        </aside>

        {{-- Kolom utama: laporan --}}
        <div class="min-w-0">
            @if ($user->isSiswa() && $siswa)
                <section aria-labelledby="kasus-siswa-title">
                    <div class="section-head mb-3">
                        <h2 id="kasus-siswa-title" class="section-title">Laporan dan kasus terkait saya</h2>
                        <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">{{ $kasusList->count() }} laporan tercatat</span>
                    </div>

                    @if ($kasusList->isEmpty())
                        <div class="card card-pad py-10 text-center">
                            <span class="mx-auto mb-2 grid size-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                                <x-icon name="sparkle" class="size-6" />
                            </span>
                            <p class="text-sm font-bold text-ink-900">Belum ada laporan</p>
                            <p class="muted mt-1 text-xs">Aduanmu dan laporan yang dibuat Guru BK untukmu akan muncul di sini.</p>
                        </div>
                    @else
                        <div class="grid items-start gap-4 xl:grid-cols-2">
                            @foreach ($kasusList as $kasus)
                                <article class="card card-pad">
                                    <div class="flex items-center justify-between gap-2">
                                        <div>
                                            <span class="text-xs font-bold text-brand-700">{{ $kasus->kode() }}</span>
                                            <p class="text-xs text-ink-400">{{ $kasus->sumber_laporan->label() }} · {{ $kasus->tanggal_laporan?->translatedFormat('d M Y') }}</p>
                                        </div>
                                        <x-badge :status="$kasus->status_kasus" />
                                    </div>

                                    <p class="mt-2.5 line-clamp-4 text-sm leading-relaxed text-ink-800">{{ $kasus->isi_laporan }}</p>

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
                                                <h3 class="text-[13.5px] font-bold text-emerald-950">Tindak lanjut Guru BK</h3>
                                                <p class="text-[11px] text-emerald-700">Catatan pendampingan terkait laporan ini</p>
                                            </div>
                                        </div>

                                        @if ($kasus->tindakLanjut->isNotEmpty())
                                            <div class="mt-3 space-y-2.5 divide-y divide-emerald-100 border-t border-emerald-100/80 pt-2.5">
                                                @foreach ($kasus->tindakLanjut as $tl)
                                                    <div class="pt-2.5 first:pt-0">
                                                        <div class="flex items-center justify-between text-xs">
                                                            <span class="flex items-center gap-1.5 font-semibold text-emerald-950">
                                                                <x-icon name="check-circle" class="size-3.5 shrink-0 text-emerald-600" />
                                                                {{ $tl->bentuk_tindakan }}
                                                            </span>
                                                            <span class="text-[10.5px] text-emerald-600">{{ $tl->tanggal_tindak_lanjut?->translatedFormat('d M Y') }}</span>
                                                        </div>
                                                        @if ($tl->hasil_tindak_lanjut)
                                                            <p class="mt-1 rounded-lg border border-emerald-100 bg-white/70 p-2 pl-5 text-xs leading-relaxed text-ink-600">
                                                                <span class="mb-0.5 block text-[10.5px] font-semibold text-emerald-800">Catatan tindak lanjut:</span>
                                                                {{ $tl->hasil_tindak_lanjut }}
                                                            </p>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="mt-3 rounded-xl border border-emerald-100 bg-white/80 p-3 text-center text-xs text-ink-600">
                                                <p class="font-medium text-emerald-900">Belum ada tindak lanjut</p>
                                                <p class="mt-0.5 text-[11px] text-ink-500">Catatan pendampingan Guru BK akan muncul di sini.</p>
                                            </div>
                                        @endif

                                        <div class="mt-3.5 flex items-center justify-between gap-3 border-t border-emerald-100 pt-2.5">
                                            <span class="text-[11px] italic text-emerald-700">Hanya kamu dan Guru BK terkait yang dapat melihat laporan ini.</span>
                                            <a href="{{ route('reports.show', $kasus) }}" class="flex shrink-0 items-center gap-1 text-[11.5px] font-bold text-brand-600 hover:text-brand-800">
                                                Detail laporan <x-icon name="arrow-right" class="size-3" />
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            @elseif ($user->isGuruBk() && $guru)
                <section aria-labelledby="laporan-guru-title">
                    <div class="section-head mb-3">
                        <h2 id="laporan-guru-title" class="section-title">Laporan siswa dan aduan</h2>
                        <a href="{{ route('reports.index') }}" class="section-link">Kelola laporan</a>
                    </div>

                    @if ($kasusList->isEmpty())
                        <div class="card card-pad py-10 text-center">
                            <p class="text-sm font-medium text-ink-700">Belum ada laporan</p>
                            <p class="muted mt-1 text-xs">Aduan siswa dan laporan yang Anda buat akan muncul di sini.</p>
                        </div>
                    @else
                        {{-- Daftar laporan: baris panjang ke samping seperti daftar chat WhatsApp. --}}
                        <div class="card divide-y divide-line/80 overflow-hidden">
                            @foreach ($kasusList as $kasus)
                                <a href="{{ route('reports.show', $kasus) }}" class="flex items-center gap-3.5 px-4 py-3.5 transition-colors hover:bg-brand-50/60 sm:px-5">
                                    <x-avatar :name="$kasus->siswa?->nama_siswa ?? 'Siswa'" size="lg" />
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="truncate text-sm font-bold text-ink-900">{{ $kasus->siswa?->nama_siswa ?? 'Siswa' }}</p>
                                            <x-badge :status="$kasus->status_kasus" class="shrink-0" />
                                        </div>
                                        <p class="truncate text-xs text-ink-400">NIS {{ $kasus->nis }} · {{ $kasus->siswa?->rombel }} · {{ $kasus->sumber_laporan->label() }}</p>
                                        <div class="mt-0.5 flex items-center justify-between gap-3">
                                            <p class="min-w-0 truncate text-[13px] text-ink-600">{{ $kasus->isi_laporan }}</p>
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
            @endif
        </div>
    </div>
</x-layouts.app>
