{{-- Linimasa tindak lanjut laporan, surat panggilan, dan selesaikan laporan. --}}
@php($isTeacher = auth()->user()->isGuruBk())
<x-layouts.app title="Linimasa tindak lanjut" :nav="$isTeacher ? 'cases' : 'home'">
    <x-page-header
        title="Linimasa tindak lanjut"
        subtitle="Pendampingan yang berkesinambungan"
        :back="route('reports.show', ['report' => $report, 'detail' => 1])"
    />

    {{-- Kartu identitas siswa & status laporan --}}
    <div class="card card-pad flex items-center gap-3.5">
        <x-avatar :name="$report->siswa?->nama_siswa ?? '?'" size="lg" />
        <div class="min-w-0 flex-1">
            <p class="text-ink-900 truncate text-base font-semibold">{{ $report->siswa?->nama_siswa }}</p>
            <p class="muted">{{ $report->kode() }} · {{ $report->siswa?->rombel }}</p>
        </div>
        <x-badge :status="$report->status_kasus" />
    </div>

    {{-- Linimasa tindak lanjut --}}
    <div class="mt-6 mb-3 flex items-baseline justify-between">
        <h2 class="section-title">Perjalanan pendampingan</h2>
        <span class="text-ink-500 text-[13px] font-medium">{{ $doneCount }} dari {{ $totalCount }} terlaksana</span>
    </div>

    @if ($report->tindakLanjut->isEmpty())
        <x-empty-state
            icon="clock"
            title="Belum ada tindakan"
            :text="$isTeacher ? 'Tambahkan tindakan pertama untuk memulai pendampingan.' : 'Guru BK akan menambahkan tindakan pendampingan di sini.'"
        />
    @else
        <ol class="timeline">
            @foreach ($report->tindakLanjut as $step)
                @php($status = $step->status())
                @php($done = $status === \App\Enums\StatusTindakLanjut::Terlaksana)
                <li class="flex gap-3">
                    <span class="timeline-dot {{ $done ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-amber-600 ring-amber-300' }}">
                        <x-icon :name="$done ? 'check' : 'clock'" class="size-4" />
                    </span>
                    <article class="card card-pad min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-brand-700 text-[13px] font-semibold">
                                {{ $step->tanggal_tindak_lanjut?->translatedFormat('j M Y') }}
                            </p>
                            <x-badge :status="$status" :dot="true" />
                        </div>
                        <h3 class="text-ink-900 mt-1.5 text-base leading-6 font-semibold">
                            {{ $step->bentuk_tindakan }}
                        </h3>

                        @if ($done)
                            <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3">
                                <p class="text-xs font-semibold text-emerald-800">Hasil tindak lanjut</p>
                                <p class="mt-1 text-sm leading-6 whitespace-pre-line text-emerald-950">
                                    {{ $step->hasil_tindak_lanjut }}
                                </p>
                            </div>
                        @elseif ($isTeacher)
                            <details class="bg-surface mt-3 rounded-xl">
                                <summary class="text-brand-700 flex cursor-pointer list-none items-center justify-between px-3.5 py-2.5 text-[13px] font-semibold">
                                    Catat hasil <x-icon name="chevron-down" class="size-4" />
                                </summary>
                                <form
                                    method="POST"
                                    action="{{ route('reports.followups.update', [$report, $step]) }}"
                                    class="space-y-3 px-3.5 pb-3.5"
                                    novalidate
                                >
                                    @csrf
                                    @method('PATCH')
                                    <label for="hasil-{{ $step->id_tindak_lanjut }}" class="sr-only"
                                        >Hasil tindak lanjut</label>
                                    <textarea
                                        id="hasil-{{ $step->id_tindak_lanjut }}"
                                        name="hasil_tindak_lanjut"
                                        rows="3"
                                        required
                                        maxlength="2000"
                                        placeholder="Apa hasil dari tindakan ini?"
                                        class="input"
                                    ></textarea>
                                    <button type="submit" class="btn-primary btn-sm">Simpan hasil</button>
                                </form>
                            </details>
                        @else
                            <p class="muted mt-2">Belum ada hasil. Tindakan ini dijadwalkan oleh Guru BK.</p>
                        @endif
                    </article>
                </li>
            @endforeach
        </ol>
    @endif

    {{-- Khusus Guru BK: tambah tindakan, surat panggilan, dan selesaikan laporan --}}
    @if ($isTeacher)
        <details
            class="card mt-6"
            @if ($errors->has('bentuk_tindakan') || $errors->has('tanggal_tindak_lanjut')) open @endif
        >
            <summary class="bg-brand-600 hover:bg-brand-700 flex min-h-12 cursor-pointer list-none items-center justify-center gap-2 rounded-2xl px-4 text-sm font-semibold text-white transition">
                <x-icon name="plus" class="size-4.5" />Tambah tindakan
            </summary>
            <form
                method="POST"
                action="{{ route('reports.followups.store', $report) }}"
                class="space-y-4 p-4 sm:p-5"
                novalidate
            >
                @csrf
                <div>
                    <label for="tanggal_tindak_lanjut" class="label">Tanggal tindakan</label>
                    <input
                        id="tanggal_tindak_lanjut"
                        type="date"
                        name="tanggal_tindak_lanjut"
                        required
                        value="{{ old('tanggal_tindak_lanjut', now()->toDateString()) }}"
                        class="input @error('tanggal_tindak_lanjut') input-error @enderror"
                    />
                    <x-field-error name="tanggal_tindak_lanjut" />
                </div>
                <div>
                    <label for="bentuk_tindakan" class="label">Bentuk tindakan</label>
                    <input
                        id="bentuk_tindakan"
                        type="text"
                        name="bentuk_tindakan"
                        required
                        maxlength="2000"
                        value="{{ old('bentuk_tindakan') }}"
                        placeholder="Contoh: Konseling individual"
                        class="input @error('bentuk_tindakan') input-error @enderror"
                    />
                    <x-field-error name="bentuk_tindakan" />
                </div>
                <div>
                    <label for="hasil_tindak_lanjut" class="label"
                        >Hasil <span class="text-ink-500 font-normal">(kosongkan jika baru dijadwalkan)</span></label>
                    <textarea
                        id="hasil_tindak_lanjut"
                        name="hasil_tindak_lanjut"
                        rows="3"
                        maxlength="2000"
                        class="input"
                    >{{ old('hasil_tindak_lanjut') }}</textarea>
                </div>
                <button type="submit" class="btn-primary btn-block">Simpan tindakan</button>
            </form>
        </details>
    @endif

    @can('manage', $report)
        {{-- Formulir surat panggilan orang tua --}}
        <section class="card card-pad mt-4" aria-labelledby="surat-title">
            <div class="flex items-baseline justify-between gap-3">
                <h2 id="surat-title" class="section-title">Surat panggilan orang tua</h2>
                <span class="text-ink-500 text-xs font-semibold">{{ $report->suratPanggilan->count() }} surat</span>
            </div>

            @foreach ($report->suratPanggilan as $letter)
                <div class="border-line bg-surface/60 mt-3 flex items-center gap-3 rounded-xl border p-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-rose-50 text-rose-600"
                        ><x-icon name="file-text" class="size-5"
                    /></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-ink-900 truncate text-[13px] font-semibold">{{ $letter->nomor_surat }}</p>
                        <p class="text-ink-500 truncate text-xs">
                            {{ $letter->sapaan() }} · {{ $letter->waktu_pertemuan->translatedFormat('D, j M Y · H.i') }}
                        </p>
                    </div>
                    <a href="{{ route('reports.letters.pdf', [$report, $letter]) }}" class="btn-soft btn-sm"
                        ><x-icon name="download" class="size-4" />PDF</a>
                </div>
            @endforeach

            @if ($report->status_kasus !== \App\Enums\StatusKasus::Selesai)
                <details
                    class="bg-surface mt-3 rounded-xl"
                    @if ($errors->hasAny(['nama_orang_tua', 'hubungan', 'tanggal', 'jam', 'tempat', 'keperluan'])) open @endif
                >
                    <summary class="text-brand-700 flex cursor-pointer list-none items-center justify-between px-3.5 py-2.5 text-[13px] font-semibold">
                        Buat surat panggilan <x-icon name="chevron-down" class="size-4" />
                    </summary>
                    <form
                        method="POST"
                        action="{{ route('reports.letters.store', $report) }}"
                        class="grid gap-3 px-3.5 pb-3.5 sm:grid-cols-2"
                        novalidate
                    >
                        @csrf
                        <div>
                            <label for="nama_orang_tua" class="label">Nama orang tua/wali</label>
                            <input
                                id="nama_orang_tua"
                                name="nama_orang_tua"
                                value="{{ old('nama_orang_tua') }}"
                                maxlength="100"
                                required
                                class="input @error('nama_orang_tua') input-error @enderror"
                            />
                            <x-field-error name="nama_orang_tua" />
                        </div>
                        <div>
                            <label for="hubungan" class="label">Hubungan</label>
                            <select
                                id="hubungan"
                                name="hubungan"
                                class="input @error('hubungan') input-error @enderror"
                            >
                                @foreach (['Ayah', 'Ibu', 'Wali'] as $relation)
                                    <option value="{{ $relation }}" @selected(old('hubungan') === $relation)>
                                        {{ $relation }}
                                    </option>
                                @endforeach
                            </select>
                            <x-field-error name="hubungan" />
                        </div>
                        <div>
                            <label for="tanggal" class="label">Tanggal pertemuan</label>
                            <input
                                id="tanggal"
                                type="date"
                                name="tanggal"
                                min="{{ now()->toDateString() }}"
                                value="{{ old('tanggal', now()->addDays(2)->toDateString()) }}"
                                required
                                class="input @error('tanggal') input-error @enderror"
                            />
                            <x-field-error name="tanggal" />
                        </div>
                        <div>
                            <label for="jam" class="label">Jam</label>
                            <input
                                id="jam"
                                type="time"
                                name="jam"
                                value="{{ old('jam', '09:00') }}"
                                required
                                class="input @error('jam') input-error @enderror"
                            />
                            <x-field-error name="jam" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="tempat" class="label">Tempat</label>
                            <input
                                id="tempat"
                                name="tempat"
                                value="{{ old('tempat', 'Ruang BK '.config('bk.school.name')) }}"
                                maxlength="150"
                                required
                                class="input @error('tempat') input-error @enderror"
                            />
                            <x-field-error name="tempat" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="keperluan" class="label">Keperluan</label>
                            <textarea
                                id="keperluan"
                                name="keperluan"
                                rows="3"
                                maxlength="1000"
                                required
                                placeholder="Contoh: membicarakan perkembangan sikap dan kehadiran siswa di sekolah"
                                class="input @error('keperluan') input-error @enderror"
                            >{{ old('keperluan') }}</textarea>
                            <x-field-error name="keperluan" />
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="btn-primary btn-block">
                                Buat surat & catat sebagai tindak lanjut
                            </button>
                        </div>
                    </form>
                </details>
            @endif
        </section>

        {{-- Selesaikan laporan (atau info jika sudah selesai) --}}
        @if ($report->status_kasus === \App\Enums\StatusKasus::Selesai)
            <a href="{{ route('reports.result', $report) }}" class="btn-outline btn-block mt-4 min-h-12"
                ><x-icon name="check-circle" class="size-4.5" />Lihat hasil laporan</a>
        @else
            <section class="card card-pad mt-4" aria-labelledby="selesai-title">
                <h2 id="selesai-title" class="section-title">Selesaikan laporan</h2>
                <p class="muted mt-1">
                    Tulis kesimpulan akhir. Laporan akan berstatus Selesai dan hasilnya dapat dilihat siswa terkait.
                </p>
                <form method="POST" action="{{ route('reports.complete', $report) }}" class="mt-3 space-y-3" novalidate>
                    @csrf
                    @method('PATCH')
                    <label for="kesimpulan_laporan" class="sr-only">Kesimpulan</label>
                    <textarea
                        id="kesimpulan_laporan"
                        name="kesimpulan_laporan"
                        rows="4"
                        required
                        maxlength="2000"
                        placeholder="Ringkasan akhir penanganan laporan ini."
                        class="input @error('kesimpulan_laporan') input-error @enderror"
                    >{{ old('kesimpulan_laporan') }}</textarea>
                    <x-field-error name="kesimpulan_laporan" />
                    <button type="submit" class="btn-primary btn-block">Selesaikan laporan</button>
                </form>
            </section>
        @endif
        @can('edit', $report)
            <a
                href="{{ route('reports.show', ['report' => $report, 'detail' => 1]) }}"
                class="btn-secondary btn-block mt-3"
            >Ubah detail laporan</a>
        @endcan
    @endcan
</x-layouts.app>
