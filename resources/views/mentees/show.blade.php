{{-- Pembimbing Siswa: riwayat BK ringkas seorang siswa bimbingan + catatan pendampingan. --}}
<x-layouts.app :title="'Siswa · '.$student->nama_siswa" nav="mentees" size="full">
    <x-page-header
        title="Siswa bimbingan"
        subtitle="Riwayat layanan BK dan catatan pendampingan Anda."
        :back="route('mentees.index')"
    />

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_23rem]">
        <div class="space-y-5">
            {{-- Identitas --}}
            <section class="card flex flex-wrap items-center gap-4 p-5 sm:p-6">
                <x-avatar :name="$student->nama_siswa" size="lg" />
                <div class="min-w-0 flex-1">
                    <p class="text-ink-900 text-lg font-bold">{{ $student->nama_siswa }}</p>
                    <p class="muted mt-0.5">
                        NIS {{ $student->nis }} · {{ $student->rombel }} · Rayon {{ $student->rayon ?? $student->pembimbing?->rayon }}
                    </p>
                </div>
            </section>

            {{-- Ringkasan angka --}}
            <section class="grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="Ringkasan">
                @foreach ([
                    ['Laporan', $stats['laporan'], 'tercatat di BK'],
                    ['Laporan aktif', $stats['laporan_aktif'], 'masih ditangani'],
                    ['Konsultasi', $stats['konsultasi'], $stats['konsultasi_selesai'].' selesai'],
                    ['Surat panggilan', $referrals->count(), 'lewat Anda'],
                ] as [$label, $value, $hint])
                    <div class="card p-4">
                        <p class="text-ink-500 text-xs font-semibold">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-extrabold {{ $label === 'Laporan aktif' && $value > 0 ? 'text-amber-600' : 'text-ink-900' }}">
                            {{ $value }}
                        </p>
                        <p class="text-ink-500 mt-0.5 text-[11.5px]">{{ $hint }}</p>
                    </div>
                @endforeach
            </section>

            <div class="border-line bg-surface flex items-start gap-3 rounded-2xl border p-4">
                <x-icon name="lock" class="text-ink-500 mt-0.5 size-5 shrink-0" />
                <p class="text-ink-600 text-[13px] leading-5">
                    Isi laporan, percakapan, dan hasil konseling bersifat rahasia antara siswa dan Guru BK. Anda melihat
                    ringkasannya saja (kategori, status, dan tanggal).
                </p>
            </div>

            {{-- Riwayat laporan --}}
            <section class="card overflow-hidden" aria-labelledby="ms-laporan">
                <h2 id="ms-laporan" class="section-title border-line/80 border-b px-5 py-4">Riwayat laporan BK</h2>
                @forelse ($reports as $report)
                    <div class="border-line/60 flex flex-col gap-1.5 border-b px-5 py-3.5 last:border-b-0 sm:flex-row sm:items-center sm:gap-4">
                        <div class="min-w-0 flex-1">
                            <p class="text-ink-900 text-[13px] font-semibold">
                                {{ $report->kode() }} · {{ $report->tanggal_laporan?->translatedFormat('j M Y') }}
                                @if ($report->terlaporAdalah($student->nis))
                                    · <span class="text-rose-700">Dilaporkan siswa lain · pelapor dirahasiakan</span>
                                @endif
                            </p>
                            <p class="text-ink-500 mt-0.5 text-xs">
                                {{ $report->detail->pluck('kategori.nama_kategori')->filter()->unique()->implode(', ') ?: 'Tanpa kategori' }} · {{ $report->guruBk?->nama_guru ?? 'Guru BK' }} · {{ $report->tindak_lanjut_count }} tindak
                                lanjut
                            </p>
                        </div>
                        <x-badge :status="$report->status_kasus" />
                    </div>
                @empty
                    <p class="text-ink-500 px-5 py-6 text-sm">Belum ada laporan BK untuk siswa ini.</p>
                @endforelse
            </section>

            {{-- Riwayat konsultasi --}}
            <section class="card overflow-hidden" aria-labelledby="ms-konsultasi">
                <h2 id="ms-konsultasi" class="section-title border-line/80 border-b px-5 py-4">Riwayat konsultasi</h2>
                @forelse ($consultations as $consultation)
                    <div class="border-line/60 flex flex-col gap-1.5 border-b px-5 py-3.5 last:border-b-0 sm:flex-row sm:items-center sm:gap-4">
                        <div class="min-w-0 flex-1">
                            <p class="text-ink-900 text-[13px] font-semibold">
                                {{ $consultation->jadwal_konsultasi?->translatedFormat('j M Y') ?? 'Belum dijadwalkan' }} · {{ $consultation->metode->label() }}
                            </p>
                            <p class="text-ink-500 mt-0.5 text-xs">
                                {{ $consultation->guruBk?->nama_guru ?? 'Guru BK' }}
                                @if ($consultation->hasil?->tanggal_evaluasi)
                                    · evaluasi {{ $consultation->hasil->tanggal_evaluasi->translatedFormat('j M Y') }}
                                @endif
                            </p>
                        </div>
                        <x-badge :status="$consultation->status_konsultasi" />
                    </div>
                @empty
                    <p class="text-ink-500 px-5 py-6 text-sm">Belum ada konsultasi.</p>
                @endforelse
            </section>

            {{-- Surat panggilan lewat Pembimbing Siswa --}}
            @if ($referrals->isNotEmpty())
                <section class="card overflow-hidden" aria-labelledby="ms-surat">
                    <h2 id="ms-surat" class="section-title border-line/80 border-b px-5 py-4">Surat panggilan orang tua</h2>
                    @foreach ($referrals as $referral)
                        <a
                            href="{{ route('referrals.index', ['status' => 'semua']) }}#rujukan-{{ $referral->id_rujukan }}"
                            class="border-line/60 hover:bg-surface flex items-center gap-4 border-b px-5 py-3.5 transition last:border-b-0"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="text-ink-900 text-[13px] font-semibold">{{ $referral->surat?->nomor_surat }}</p>
                                <p class="text-ink-500 mt-0.5 text-xs">
                                    Panggilan {{ $referral->tanggal_panggilan->translatedFormat('j M Y · H.i') }}
                                </p>
                            </div>
                            <x-badge :status="$referral->status_rujukan" />
                        </a>
                    @endforeach
                </section>
            @endif
        </div>

        {{-- Catatan pendampingan --}}
        <aside class="space-y-5 lg:sticky lg:top-24">
            <section class="card p-5" aria-labelledby="ms-catatan">
                <h2 id="ms-catatan" class="section-title">Catatan pendampingan</h2>
                <p class="text-ink-500 mt-1 text-xs">
                    Perkembangan, kunjungan, atau kesepakatan dengan orang tua. Catatan ini dapat dibaca Guru BK.
                </p>
                <form
                    method="POST"
                    action="{{ route('mentees.notes.store', $student) }}"
                    class="mt-3 space-y-3"
                    novalidate
                >
                    @csrf
                    <label for="isi_catatan" class="sr-only">Isi catatan</label>
                    <textarea
                        id="isi_catatan"
                        name="isi_catatan"
                        rows="4"
                        maxlength="2000"
                        required
                        class="input @error('isi_catatan') input-error @enderror"
                        placeholder="Contoh: sudah mulai rutin masuk kelas pagi selama seminggu terakhir."
                    >{{ old('isi_catatan') }}</textarea>
                    <x-field-error name="isi_catatan" />
                    <button type="submit" class="btn-primary btn-block">Simpan catatan</button>
                </form>
            </section>

            <section class="card overflow-hidden" aria-label="Daftar catatan">
                @forelse ($notes as $note)
                    <article class="border-line/60 border-b px-5 py-3.5 last:border-b-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-ink-500 text-xs font-semibold">
                                {{ $note->tanggal_catatan->translatedFormat('j M Y, H.i') }} · {{ $note->pembimbing?->nama_pembimbing }}
                            </p>
                            @if ((int) $note->id_pembimbing === (int) $mentorId)
                                <form
                                    method="POST"
                                    action="{{ route('mentees.notes.destroy', [$student, $note]) }}"
                                    data-confirm="Hapus catatan ini?"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-ink-400 text-xs font-semibold hover:text-rose-600">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                        <p class="text-ink-800 mt-1 text-[13px] leading-5 whitespace-pre-line">{{ $note->isi_catatan }}</p>
                    </article>
                @empty
                    <p class="text-ink-500 px-5 py-6 text-sm">Belum ada catatan pendampingan.</p>
                @endforelse
            </section>
        </aside>
    </div>
</x-layouts.app>
