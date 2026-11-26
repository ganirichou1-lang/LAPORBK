@php
    $isTeacher = auth()->user()->isGuruBk();
    $selected = $report->detail->pluck('id_kategori')->map(fn ($id) => (int) $id)->all();
    $selected = old('category_ids') ? array_map('intval', (array) old('category_ids')) : $selected;
@endphp
<x-layouts.app title="Detail laporan" :nav="$isTeacher ? 'cases' : 'home'">
    <x-page-header title="Detail laporan"
                   :subtitle="$report->kode().' · Laporan '.$report->tanggal_laporan?->translatedFormat('j F Y')"
                   :back="route('reports.index')" />

    <div class="card card-pad flex items-center gap-3.5">
        <x-avatar :name="($isTeacher ? $report->siswa?->nama_siswa : $report->guruBk?->nama_guru) ?? '?'" size="lg" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-base font-semibold text-ink-900">{{ $isTeacher ? $report->siswa?->nama_siswa : 'Untuk '.$report->guruBk?->nama_guru }}</p>
            <p class="muted">{{ $isTeacher ? 'NIS '.$report->nis.' · '.$report->siswa?->rombel.' · '.$report->sumber_laporan->label() : $report->sumber_laporan->label().' · Guru BK '.$report->guruBk?->nama_guru }}</p>
        </div>
        <x-badge :status="$report->status_kasus" />
    </div>

    <section class="card card-pad mt-4">
        <h2 class="section-title">Laporan awal</h2>
        <p class="mt-2.5 whitespace-pre-line text-sm leading-7 text-ink-700">{{ $report->isi_laporan }}</p>
    </section>

    @if ($isTeacher)
        <form method="POST" action="{{ route('reports.update', $report) }}" class="mt-4 space-y-6" novalidate>
            @csrf @method('PATCH')

            <fieldset>
                <legend class="label">Status laporan</legend>
                <div class="grid grid-cols-3 gap-2.5">
                    @foreach (\App\Enums\StatusKasus::cases() as $status)
                        <label class="choice">
                            <input type="radio" name="status_kasus" value="{{ $status->value }}" @checked(old('status_kasus', $report->status_kasus?->value) === $status->value)>
                            {{ $status->label() }}
                        </label>
                    @endforeach
                </div>
                <x-field-error name="status_kasus" />
            </fieldset>

            <fieldset data-chip-group>
                <div class="mb-1.5 flex items-baseline justify-between">
                    <legend class="label !mb-0">Kategori masalah</legend>
                    <span class="text-xs font-semibold text-brand-600" data-chip-count>{{ count($selected) }} dipilih</span>
                </div>
                <p class="hint mb-3 mt-0">Pilih satu atau lebih sesuai hasil penilaianmu.</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($categories as $category)
                        <label class="chip">
                            <input type="checkbox" name="category_ids[]" value="{{ $category->id_kategori }}" @checked(in_array((int) $category->id_kategori, $selected, true))>
                            <x-icon name="check" class="chip-check" />{{ $category->nama_kategori }}
                        </label>
                    @endforeach
                </div>
                <x-field-error name="category_ids" />
            </fieldset>

            <div>
                <label for="catatan_spesifik" class="label">Catatan spesifik</label>
                <textarea id="catatan_spesifik" name="catatan_spesifik" rows="5" maxlength="2000"
                          placeholder="Catatan penting untuk penanganan laporan ini."
                          class="input @error('catatan_spesifik') input-error @enderror">{{ old('catatan_spesifik', $report->catatanSpesifik()) }}</textarea>
                <x-field-error name="catatan_spesifik" />
            </div>

            <div class="space-y-3">
                <button type="submit" class="btn-primary btn-block min-h-12">Simpan detail laporan</button>
                <a href="{{ route('reports.followups.index', $report) }}" class="btn-outline btn-block min-h-12">Lihat linimasa tindak lanjut</a>
            </div>
        </form>
    @else
        <section class="card card-pad mt-4">
            <h2 class="section-title">Kategori</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                @forelse ($report->detail->pluck('kategori.nama_kategori')->filter()->unique() as $category)
                    <span class="rounded-full bg-brand-50 px-3 py-1 text-[13px] font-semibold text-brand-700">{{ $category }}</span>
                @empty
                    <span class="muted">Belum ada kategori.</span>
                @endforelse
            </div>

            @if ($report->catatanSpesifik())
                <h2 class="section-title mt-5">Catatan tambahan</h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-7 text-ink-700">{{ $report->catatanSpesifik() }}</p>
            @endif
        </section>

        <a href="{{ route('reports.followups.index', $report) }}" class="card card-pad card-link mt-4 flex items-center gap-3.5">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="clock" /></span>
            <div class="min-w-0 flex-1">
                <p class="text-[15px] font-semibold text-ink-900">Linimasa tindak lanjut</p>
                <p class="muted">{{ $report->tindakLanjut->count() ? $report->tindakLanjut->count().' tindakan tercatat' : 'Belum ada tindakan tercatat' }}</p>
            </div>
            <x-icon name="chevron-right" class="text-ink-400" />
        </a>
    @endif
</x-layouts.app>
