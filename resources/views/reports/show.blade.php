{{-- Detail laporan: isi, kategori, lampiran, progres status, riwayat status, tombol proses. --}}
@php
    $isTeacher = auth()->user()->isGuruBk();
    $selected = $report->detail->pluck('id_kategori')->map(fn ($id) => (int) $id)->all();
    $selected = old('category_ids') ? array_map('intval', (array) old('category_ids')) : $selected;
    $categoryNames = $report->detail->pluck('kategori.nama_kategori')->filter()->unique();
    $steps = \App\Enums\StatusKasus::cases();
    $currentStep = (int) array_search($report->status_kasus, $steps, true);
    $isFinished = $report->status_kasus === \App\Enums\StatusKasus::Selesai;
@endphp
<x-layouts.app title="Detail laporan" :nav="$isTeacher ? 'cases' : 'home'" size="full">
    <x-page-header
        title="Detail laporan"
        :subtitle="$report->kode().' · Laporan '.$report->tanggal_laporan?->translatedFormat('j F Y')"
        :back="route('reports.index')"
    />

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_23rem]">
        {{-- Kolom utama --}}
        <div class="space-y-5">
            <section class="card overflow-hidden">
                <div class="border-line/80 flex items-center gap-4 border-b p-5 sm:p-6">
                    <x-avatar
                        :name="($isTeacher ? $report->siswa?->nama_siswa : $report->guruBk?->nama_guru) ?? '?'"
                        size="lg"
                    />
                    <div class="min-w-0 flex-1">
                        @if ($isTeacher && $report->siswa)
                            <a
                                href="{{ route('students.casebook', $report->siswa) }}"
                                class="text-ink-900 hover:text-brand-700 block truncate text-lg font-bold hover:underline"
                                title="Buka buku kasus siswa"
                            >{{ $report->siswa->nama_siswa }}</a>
                        @else
                            <p class="text-ink-900 truncate text-lg font-bold">
                                {{ $isTeacher ? $report->siswa?->nama_siswa : 'Untuk '.$report->guruBk?->nama_guru }}
                            </p>
                        @endif
                        <p class="muted mt-0.5">
                            {{ $isTeacher ? 'NIS '.$report->nis.' · '.$report->siswa?->rombel.' · '.$report->sumber_laporan->label() : $report->sumber_laporan->label().' · Guru BK '.$report->guruBk?->nama_guru }}
                        </p>
                    </div>
                    <x-badge :status="$report->status_kasus" />
                </div>
                @if ($report->terlapor)
                    {{-- Siswa lain yang dilaporkan (orang tuanya yang dapat dipanggil lewat surat panggilan) --}}
                    <div class="border-line/80 flex items-center gap-3 border-b bg-rose-50/50 px-5 py-3.5 sm:px-6">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-rose-100 text-rose-600"
                            ><x-icon name="user" class="size-4.5"
                        /></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-ink-500 text-xs font-semibold">
                                {{ $isTeacher ? 'Siswa yang dilaporkan' : 'Siswa yang kamu laporkan' }}
                            </p>
                            @if ($isTeacher)
                                <a
                                    href="{{ route('students.casebook', $report->terlapor) }}"
                                    class="text-ink-900 hover:text-brand-700 block truncate text-sm font-semibold hover:underline"
                                    title="Buka buku kasus siswa"
                                >{{ $report->terlapor->nama_siswa }}</a>
                                <p class="text-ink-500 text-xs">NIS {{ $report->terlapor->nis }} · {{ $report->terlapor->rombel }}</p>
                                <p class="mt-1 text-[11.5px] leading-4 text-rose-700">
                                    Siswa ini melihat catatan laporan (kategori, status, tindak lanjut, kesimpulan) tanpa nama
                                    pelapor dan tanpa isi laporan. Nama pelapor di tindak lanjut otomatis disamarkan.
                                </p>
                            @else
                                <p class="text-ink-900 truncate text-sm font-semibold">
                                    {{ $report->terlapor->nama_siswa }} · {{ $report->terlapor->rombel }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endif
                <div class="p-5 sm:p-6">
                    <h2 class="section-title">Laporan awal</h2>
                    <p class="text-ink-800 mt-3 text-[15px] leading-7 whitespace-pre-line">
                        {{ $report->isi_laporan }}
                    </p>
                </div>
            </section>

            {{-- Guru BK: formulir ubah kategori, catatan, dan status --}}
            @if ($isTeacher && $canEdit)
                <form
                    id="form-detail"
                    method="POST"
                    action="{{ route('reports.update', $report) }}"
                    class="card space-y-6 p-5 sm:p-6"
                    novalidate
                >
                    @csrf
                    @method('PATCH')

                    <fieldset>
                        <legend class="label">Status laporan</legend>
                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                            @foreach ($steps as $status)
                                <label class="choice">
                                    <input
                                        type="radio"
                                        name="status_kasus"
                                        value="{{ $status->value }}"
                                        @checked(old('status_kasus', $report->status_kasus?->value) === $status->value)
                                    />
                                    {{ $status->label() }}
                                </label>
                            @endforeach
                        </div>
                        <x-field-error name="status_kasus" />
                    </fieldset>

                    <fieldset data-chip-group>
                        <div class="mb-1.5 flex items-baseline justify-between">
                            <legend class="label !mb-0">Kategori masalah</legend>
                            <span class="text-brand-600 text-xs font-semibold" data-chip-count
                                >{{ count($selected) }} dipilih</span>
                        </div>
                        <p class="hint mt-0 mb-3">Pilih satu atau lebih sesuai hasil penilaianmu.</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($categories as $category)
                                <label class="chip">
                                    <input
                                        type="checkbox"
                                        name="category_ids[]"
                                        value="{{ $category->id_kategori }}"
                                        @checked(in_array((int) $category->id_kategori, $selected, true))
                                    />
                                    <x-icon name="check" class="chip-check" />{{ $category->nama_kategori }}
                                </label>
                            @endforeach
                        </div>
                        <x-field-error name="category_ids" />
                    </fieldset>

                    <div class="grid gap-5 xl:grid-cols-2">
                        <div>
                            <label for="catatan_spesifik" class="label">Catatan spesifik</label>
                            <textarea
                                id="catatan_spesifik"
                                name="catatan_spesifik"
                                rows="5"
                                maxlength="2000"
                                placeholder="Catatan penting untuk penanganan laporan ini."
                                class="input @error('catatan_spesifik') input-error @enderror"
                            >{{ old('catatan_spesifik', $report->catatanSpesifik()) }}</textarea>
                            <x-field-error name="catatan_spesifik" />
                        </div>
                        <div>
                            <label for="kesimpulan_laporan" class="label"
                                >Kesimpulan <span class="text-ink-500 font-normal">(wajib jika Selesai)</span></label>
                            <textarea
                                id="kesimpulan_laporan"
                                name="kesimpulan_laporan"
                                rows="5"
                                maxlength="2000"
                                placeholder="Ringkasan akhir penanganan laporan ini."
                                class="input @error('kesimpulan_laporan') input-error @enderror"
                            >{{ old('kesimpulan_laporan', $report->kesimpulan_laporan) }}</textarea>
                            <x-field-error name="kesimpulan_laporan" />
                        </div>
                    </div>

                    <button type="submit" class="btn-primary btn-block min-h-12">Simpan detail laporan</button>
                </form>
                {{-- Tampilan baca saja: kategori & catatan --}}
            @else
                <section class="card p-5 sm:p-6">
                    <div class="grid gap-6 sm:grid-cols-2">
                        <div>
                            <h2 class="section-title">Kategori masalah</h2>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @forelse ($categoryNames as $category)
                                    <span class="bg-brand-50 text-brand-700 rounded-full px-3 py-1 text-[13px] font-semibold">{{ $category }}</span>
                                @empty
                                    <span class="muted">Belum ada kategori.</span>
                                @endforelse
                            </div>
                        </div>
                        <div>
                            <h2 class="section-title">{{ $isTeacher ? 'Catatan spesifik' : 'Catatan tambahan' }}</h2>
                            <p class="text-ink-700 mt-3 text-sm leading-7 whitespace-pre-line">
                                {{ $report->catatanSpesifik() ?: 'Tidak ada catatan.' }}
                            </p>
                        </div>
                    </div>
                </section>
            @endif

            @include('reports.partials.attachments')
        </div>

        {{-- Kolom samping: status & aksi --}}
        <aside class="space-y-5 lg:sticky lg:top-24">
            <section class="card p-5" aria-labelledby="progres-title">
                <h2 id="progres-title" class="section-title">Progres laporan</h2>
                <ol class="mt-4 space-y-3.5">
                    @foreach ($steps as $i => $step)
                        @php
                            $done = $i < $currentStep || ($isFinished && $i === $currentStep);
                            $active = $i === $currentStep && ! $isFinished;
                        @endphp
                        <li class="flex items-center gap-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold {{ $done ? 'bg-brand-600 text-white' : ($active ? 'bg-brand-50 text-brand-700 ring-2 ring-brand-500' : 'bg-surface text-ink-400') }}">
                                @if ($done)
                                    <x-icon name="check" class="size-3.5" />
                                @else
                                    {{ $i + 1 }}
                                @endif
                            </span>
                            <span class="text-sm {{ $active ? 'font-bold text-ink-900' : ($done ? 'font-semibold text-ink-700' : 'text-ink-400') }}">{{ $step->label() }}</span>
                        </li>
                    @endforeach
                </ol>

                <dl class="border-line/80 mt-5 space-y-2 border-t pt-4 text-[13px]">
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-500">Kode</dt>
                        <dd class="text-ink-900 font-semibold">{{ $report->kode() }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-500">Tanggal</dt>
                        <dd class="text-ink-900 font-semibold">
                            {{ $report->tanggal_laporan?->translatedFormat('j M Y') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-500">Sumber</dt>
                        <dd class="text-ink-900 font-semibold">{{ $report->sumber_laporan->label() }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-500">Guru BK</dt>
                        <dd class="text-ink-900 truncate font-semibold">{{ $report->guruBk?->nama_guru }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-500">Tindak lanjut</dt>
                        <dd class="text-ink-900 font-semibold">
                            {{ $report->tindakLanjut->count() }} tindakan tercatat
                        </dd>
                    </div>
                </dl>

                <div class="mt-5 space-y-2.5">
                    @can('process', $report)
                        <form method="POST" action="{{ route('reports.process', $report) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-primary btn-block min-h-12">
                                Lanjutkan proses <x-icon name="arrow-right" class="size-4" />
                            </button>
                        </form>
                        <p class="text-ink-500 text-center text-xs">
                            Status menjadi Diproses dan Anda langsung masuk ke halaman tindak lanjut.
                        </p>
                    @endcan

                    @if ($isFinished)
                        <a href="{{ route('reports.result', $report) }}" class="btn-primary btn-block min-h-12"
                            ><x-icon name="check-circle" class="size-4" />Lihat hasil laporan</a>
                    @elseif ($report->status_kasus === \App\Enums\StatusKasus::Diproses && $isTeacher)
                        <a href="{{ route('reports.followups.index', $report) }}" class="btn-primary btn-block min-h-12"
                            >Buka tindak lanjut <x-icon name="arrow-right" class="size-4"
                        /></a>
                    @endif

                    @unless ($isTeacher)
                        <a href="{{ route('reports.followups.index', $report) }}" class="btn-outline btn-block min-h-12"
                            ><x-icon name="clock" class="size-4" />Linimasa tindak lanjut</a>
                    @endunless
                </div>
            </section>

            @include('reports.partials.status-history')
        </aside>
    </div>
</x-layouts.app>
