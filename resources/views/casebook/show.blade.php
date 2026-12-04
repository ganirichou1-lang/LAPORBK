{{-- Halaman Buku Kasus Siswa untuk Guru BK: ringkasan, laporan, konsultasi, catatan. --}}
<x-layouts.app :title="'Buku kasus · '.$student->nama_siswa" nav="master" size="full">
    <x-page-header
        title="Buku kasus siswa"
        subtitle="Riwayat penanganan BK yang Anda tangani untuk siswa ini."
        :back="route('students.index')"
    >
        <x-slot:actions>
            <a href="{{ route('students.casebook.pdf', $student) }}" class="btn-secondary btn-sm"
                ><x-icon name="download" class="size-4" />PDF</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_23rem]">
        <div class="space-y-5">
            {{-- Identitas --}}
            <section class="card flex flex-wrap items-center gap-4 p-5 sm:p-6">
                <x-avatar :name="$student->nama_siswa" size="lg" />
                <div class="min-w-0 flex-1">
                    <p class="text-ink-900 text-lg font-bold">{{ $student->nama_siswa }}</p>
                    <p class="muted mt-0.5">
                        NIS {{ $student->nis }} · {{ $student->rombel }} · {{ $student->user?->email ?? 'Belum punya akun' }}
                    </p>
                    <p class="text-ink-600 mt-1 text-[13px]">
                        @if ($student->pembimbing)
                            Pembimbing Siswa: <b>{{ $student->pembimbing->nama_pembimbing }}</b> (Rayon {{ $student->pembimbing->rayon }})
                        @else
                            <span class="text-amber-700">Belum ada Pembimbing Siswa</span>
                        @endif
                    </p>
                </div>
            </section>

            {{-- Ringkasan angka --}}
            <section class="grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="Ringkasan">
                @foreach ([
                    ['Laporan', $stats['laporan'], $stats['laporan_aktif'].' aktif · '.$stats['laporan_selesai'].' selesai'],
                    ['Konsultasi', $stats['konsultasi'], $stats['konsultasi_selesai'].' selesai'],
                    ['Tindak lanjut', $stats['tindak_lanjut'], $stats['tindak_lanjut_terlaksana'].' terlaksana'],
                    ['Terlambat', $stats['tindak_lanjut_terlambat'], 'tindak lanjut belum dicatat'],
                ] as [$label, $value, $hint])
                    <div class="card p-4">
                        <p class="text-ink-500 text-xs font-semibold">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-extrabold {{ $label === 'Terlambat' && $value > 0 ? 'text-rose-600' : 'text-ink-900' }}">
                            {{ $value }}
                        </p>
                        <p class="text-ink-500 mt-0.5 text-[11.5px]">{{ $hint }}</p>
                    </div>
                @endforeach
            </section>

            {{-- Laporan --}}
            <section class="card overflow-hidden" aria-labelledby="cb-laporan">
                <h2 id="cb-laporan" class="section-title border-line/80 border-b px-5 py-4">Laporan BK</h2>
                @forelse ($reports as $report)
                    <a
                        href="{{ route('reports.show', ['report' => $report, 'detail' => 1]) }}"
                        class="border-line/60 hover:bg-surface flex flex-col gap-1.5 border-b px-5 py-3.5 transition last:border-b-0 sm:flex-row sm:items-center sm:gap-4"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="text-ink-900 text-[13px] font-semibold">
                                {{ $report->kode() }} · {{ $report->tanggal_laporan?->translatedFormat('j M Y') }} ·
                                @if ($report->terlaporAdalah($student->nis))
                                    {{-- Siswa ini dilaporkan siswa lain: nama pelapor hanya ada di halaman detail laporan Guru BK. --}}
                                    <span class="text-rose-700">Dilaporkan siswa lain · pelapor dirahasiakan</span>
                                @else
                                    {{ $report->sumber_laporan->label() }}
                                @endif
                            </p>
                            <p class="text-ink-600 mt-0.5 line-clamp-1 text-[13px]">{{ $report->teksUntukSiswa($report->isi_laporan, $student->nis) }}</p>
                            <p class="text-ink-500 mt-0.5 text-xs">
                                {{ $report->detail->pluck('kategori.nama_kategori')->filter()->unique()->implode(', ') ?: 'Tanpa kategori' }} · {{ $report->tindakLanjutUntukSiswa($student->nis)->count() }} tindak
                                lanjut
                            </p>
                        </div>
                        <x-badge :status="$report->status_kasus" />
                    </a>
                @empty
                    <p class="text-ink-500 px-5 py-6 text-sm">Belum ada laporan yang Anda tangani untuk siswa ini.</p>
                @endforelse
            </section>

            {{-- Konsultasi --}}
            <section class="card overflow-hidden" aria-labelledby="cb-konsultasi">
                <h2 id="cb-konsultasi" class="section-title border-line/80 border-b px-5 py-4">Konsultasi</h2>
                @forelse ($consultations as $consultation)
                    <div class="border-line/60 flex flex-col gap-1.5 border-b px-5 py-3.5 last:border-b-0 sm:flex-row sm:items-center sm:gap-4">
                        <div class="min-w-0 flex-1">
                            <p class="text-ink-900 text-[13px] font-semibold">{{ $consultation->topik_konsultasi }}</p>
                            <p class="text-ink-500 mt-0.5 text-xs">
                                {{ $consultation->metode->label() }} · {{ $consultation->jadwal_konsultasi?->translatedFormat('j M Y · H.i') ?? 'Belum dijadwalkan' }}
                            </p>
                            @if ($consultation->hasil)
                                <p class="text-ink-600 mt-1 line-clamp-2 text-[13px]">
                                    {{ $consultation->hasil->rangkuman_masalah }}
                                </p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <x-badge :status="$consultation->status_konsultasi" />
                            @if ($consultation->hasil)
                                <a href="{{ route('consultations.result', $consultation) }}" class="btn-soft btn-sm"
                                    >Hasil</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-ink-500 px-5 py-6 text-sm">Belum ada konsultasi dengan Anda.</p>
                @endforelse
            </section>
        </div>

        <aside class="space-y-5 lg:sticky lg:top-24">
            <section class="card p-5" aria-labelledby="cb-kategori">
                <h2 id="cb-kategori" class="section-title">Masalah yang sering muncul</h2>
                <ul class="mt-3 space-y-2">
                    @forelse ($topCategories as $name => $total)
                        <li class="flex items-center justify-between gap-3 text-[13px]">
                            <span class="text-ink-800 font-semibold">{{ $name }}</span>
                            <span class="bg-brand-50 text-brand-700 rounded-full px-2.5 py-0.5 text-xs font-bold">{{ $total }}×</span>
                        </li>
                    @empty
                        <li class="text-ink-500 text-[13px]">Belum ada data kategori.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card p-5" aria-labelledby="cb-catatan">
                <h2 id="cb-catatan" class="section-title">Catatan riwayat kasus</h2>
                <p class="text-ink-500 mt-1 text-xs">
                    Catatan umum tim BK tentang siswa ini (terlihat oleh semua Guru BK).
                </p>
                <form
                    method="POST"
                    action="{{ route('students.casebook.note', $student) }}"
                    class="mt-3 space-y-3"
                    novalidate
                >
                    @csrf
                    @method('PATCH')
                    <label for="riwayat_kasus" class="sr-only">Catatan riwayat kasus</label>
                    <textarea
                        id="riwayat_kasus"
                        name="riwayat_kasus"
                        rows="6"
                        maxlength="5000"
                        class="input @error('riwayat_kasus') input-error @enderror"
                        placeholder="Misalnya: latar belakang keluarga, pola masalah, kesepakatan dengan orang tua."
                    >{{ old('riwayat_kasus', $student->riwayat_kasus) }}</textarea>
                    <x-field-error name="riwayat_kasus" />
                    <button type="submit" class="btn-primary btn-block">Simpan catatan</button>
                </form>
            </section>

            {{-- Catatan pendampingan dari Pembimbing Siswa (hanya-baca bagi Guru BK) --}}
            <section class="card overflow-hidden" aria-labelledby="cb-catatan-ps">
                <div class="border-line/80 border-b px-5 py-4">
                    <h2 id="cb-catatan-ps" class="section-title">Catatan Pembimbing Siswa</h2>
                    <p class="text-ink-500 mt-1 text-xs">Pendampingan oleh pembimbing rayon siswa ini.</p>
                </div>
                @forelse ($mentorNotes as $note)
                    <article class="border-line/60 border-b px-5 py-3.5 last:border-b-0">
                        <p class="text-ink-500 text-xs font-semibold">
                            {{ $note->tanggal_catatan->translatedFormat('j M Y') }} · {{ $note->pembimbing?->nama_pembimbing }}
                        </p>
                        <p class="text-ink-800 mt-1 text-[13px] leading-5 whitespace-pre-line">{{ $note->isi_catatan }}</p>
                    </article>
                @empty
                    <p class="text-ink-500 px-5 py-5 text-[13px]">Belum ada catatan dari Pembimbing Siswa.</p>
                @endforelse
            </section>

            @if ($otherTeachers['laporan'] + $otherTeachers['konsultasi'] > 0)
                <div class="border-line bg-surface flex items-start gap-3 rounded-2xl border p-4">
                    <x-icon name="lock" class="text-ink-500 mt-0.5 size-5 shrink-0" />
                    {{-- prettier-ignore --}}
                    <p class="text-ink-600 text-[13px] leading-5">Siswa ini juga memiliki {{ $otherTeachers['laporan'] }} laporan dan {{ $otherTeachers['konsultasi'] }} konsultasi dengan Guru BK lain. Isinya dirahasiakan.</p>
                </div>
            @endif
        </aside>
    </div>
</x-layouts.app>
