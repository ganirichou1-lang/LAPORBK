@php
    $siswa = $user->siswa;
    $guru = $user->guruBk;
@endphp
<x-layouts.app title="Profil" nav="profile">
    <x-page-header title="Profil" subtitle="Akun dan keamananmu" />

    <section class="card card-pad flex items-center gap-4">
        <x-avatar :name="$user->name" size="xl" />
        <div class="min-w-0 flex-1">
            <h2 class="truncate text-lg font-bold text-ink-900">{{ $user->name }}</h2>
            <p class="muted truncate">{{ $user->email }}</p>
            <x-badge tone="info" :label="$user->role->label()" class="mt-2" />
        </div>
    </section>

    <section class="card mt-4 divide-y divide-line" aria-label="Data akun">
        @if ($user->isSiswa())
            <div class="flex items-center justify-between px-4 py-3.5 sm:px-5"><span class="text-sm text-ink-500">NIS</span><span class="text-sm font-semibold text-ink-900">{{ $siswa?->nis ?? '—' }}</span></div>
            <div class="flex items-center justify-between px-4 py-3.5 sm:px-5"><span class="text-sm text-ink-500">Rombel</span><span class="text-sm font-semibold text-ink-900">{{ $siswa?->rombel ?? '—' }}</span></div>
        @else
            <div class="flex items-center justify-between gap-3 px-4 py-3.5 sm:px-5">
                <div>
                    <p class="text-sm font-semibold text-ink-900">Siap mendampingi</p>
                    <p class="muted">{{ $guru?->isOnline() ? 'Online — siswa melihat kamu tersedia.' : 'Offline — kamu ditandai tidak tersedia.' }}</p>
                </div>
                @if ($guru)
                    @include('partials.presence-switch', ['online' => $guru->isOnline()])
                @endif
            </div>
        @endif
        <div class="flex items-center justify-between px-4 py-3.5 sm:px-5"><span class="text-sm text-ink-500">Peran</span><span class="text-sm font-semibold text-ink-900">{{ $user->role->label() }}</span></div>
    </section>

    @if (($user->isSiswa() && ! $siswa) || ($user->isGuruBk() && ! $guru))
        <div class="mt-4 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
            <p>Akunmu belum tertaut ke data {{ $user->isGuruBk() ? 'Guru BK' : 'siswa' }}. Hubungi admin sekolah agar fitur layanan dapat dipakai.</p>
        </div>
    @endif

    @if ($user->isSiswa() && $siswa)
        <section class="mt-6" aria-labelledby="kasus-siswa-title">
            <div class="section-head mb-3">
                <h2 id="kasus-siswa-title" class="section-title">Laporan dan kasus terkait saya</h2>
                <span class="text-xs font-semibold text-ink-500">{{ $kasusList->count() }} laporan tercatat</span>
            </div>

            @if ($kasusList->isEmpty())
                <div class="card card-pad text-center py-6">
                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 mb-2">
                        <x-icon name="sparkle" class="size-6" />
                    </span>
                    <p class="text-sm font-bold text-ink-900">Belum ada laporan</p>
                    <p class="muted mt-1 text-xs">Aduanmu dan laporan yang dibuat Guru BK untukmu akan muncul di sini.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($kasusList as $kasus)
                        <div class="card card-pad border border-line">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-xs font-bold text-brand-700">{{ $kasus->kode() }}</span>
                                    <p class="text-xs text-ink-400">{{ $kasus->sumber_laporan->label() }} · {{ $kasus->tanggal_laporan?->translatedFormat('d M Y') }}</p>
                                </div>
                                <x-badge :status="$kasus->status_kasus" />
                            </div>

                            <p class="mt-2.5 text-sm text-ink-800 leading-relaxed">{{ $kasus->isi_laporan }}</p>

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
                                    <div class="mt-3 divide-y divide-emerald-100 border-t border-emerald-100/80 pt-2.5 space-y-2.5">
                                        @foreach ($kasus->tindakLanjut as $tl)
                                            <div class="pt-2.5 first:pt-0">
                                                <div class="flex items-center justify-between text-xs">
                                                    <span class="font-semibold text-emerald-950 flex items-center gap-1.5">
                                                        <x-icon name="check-circle" class="size-3.5 text-emerald-600 shrink-0" />
                                                        {{ $tl->bentuk_tindakan }}
                                                    </span>
                                                    <span class="text-[10.5px] text-emerald-600">{{ $tl->tanggal_tindak_lanjut?->translatedFormat('d M Y') }}</span>
                                                </div>
                                                @if ($tl->hasil_tindak_lanjut)
                                                    <p class="mt-1 pl-5 text-xs text-ink-600 leading-relaxed bg-white/70 rounded-lg p-2 border border-emerald-100">
                                                        <span class="font-semibold text-emerald-800 block text-[10.5px] mb-0.5">Catatan tindak lanjut:</span>
                                                        {{ $tl->hasil_tindak_lanjut }}
                                                    </p>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="mt-3 rounded-xl bg-white/80 p-3 text-xs text-ink-600 border border-emerald-100 text-center">
                                        <p class="font-medium text-emerald-900">Belum ada tindak lanjut</p>
                                        <p class="text-[11px] text-ink-500 mt-0.5">Catatan pendampingan Guru BK akan muncul di sini.</p>
                                    </div>
                                @endif

                                <div class="mt-3.5 pt-2.5 border-t border-emerald-100 flex items-center justify-between">
                                    <span class="text-[11px] text-emerald-700 italic">Hanya kamu dan Guru BK terkait yang dapat melihat laporan ini.</span>
                                    <a href="{{ route('reports.show', $kasus) }}" class="text-[11.5px] font-bold text-brand-600 hover:text-brand-800 flex items-center gap-1">
                                        Detail laporan <x-icon name="arrow-right" class="size-3" />
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @elseif ($user->isGuruBk() && $guru)
        <section class="mt-6" aria-labelledby="laporan-guru-title">
            <div class="section-head mb-3">
                <h2 id="laporan-guru-title" class="section-title">Laporan siswa dan aduan</h2>
                <a href="{{ route('reports.index') }}" class="section-link">Kelola laporan</a>
            </div>

            @if ($kasusList->isEmpty())
                <div class="card card-pad text-center py-6">
                    <p class="text-sm font-medium text-ink-700">Belum ada laporan</p>
                    <p class="muted mt-1 text-xs">Aduan siswa dan laporan yang Anda buat akan muncul di sini.</p>
                </div>
            @else
                <div class="space-y-3.5">
                    @foreach ($kasusList as $kasus)
                        <div class="card card-pad">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-bold text-ink-900">{{ $kasus->siswa?->nama_siswa ?? 'Siswa' }}</p>
                                    <p class="text-xs text-ink-400">NIS {{ $kasus->nis }} · {{ $kasus->siswa?->rombel }} · {{ $kasus->sumber_laporan->label() }}</p>
                                </div>
                                <x-badge :status="$kasus->status_kasus" />
                            </div>

                            <p class="mt-2 text-xs text-ink-600 line-clamp-2">{{ $kasus->isi_laporan }}</p>

                            <div class="mt-3 flex items-center justify-between pt-2 border-t border-line text-xs">
                                <span class="text-emerald-700 font-semibold flex items-center gap-1">
                                    <x-icon name="sparkle" class="size-3.5 text-emerald-600" />
                                    {{ $kasus->tindakLanjut->count() }} Tindak Lanjut
                                </span>
                                <a href="{{ route('reports.show', $kasus) }}" class="font-bold text-brand-600 hover:text-brand-800">
                                    Lihat laporan &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <section class="card card-pad mt-6" aria-labelledby="sandi-title">
        <h2 id="sandi-title" class="section-title">Ubah kata sandi</h2>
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

    <form method="POST" action="{{ route('logout') }}" class="mt-6" data-allow-resubmit>
        @csrf
        <button type="submit" class="btn-danger-soft btn-block min-h-12"><x-icon name="log-out" class="size-5" />Keluar</button>
    </form>

    <p class="mt-6 flex items-center justify-center gap-1.5 text-center text-xs text-ink-500"><x-icon name="lock" class="size-3.5" />Kesulitan dengan akunmu? Hubungi admin sekolah.</p>
</x-layouts.app>
