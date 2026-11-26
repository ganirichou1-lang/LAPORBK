@php($isTeacher = auth()->user()->isGuruBk())
<x-layouts.app title="Linimasa tindak lanjut" :nav="$isTeacher ? 'cases' : 'home'">
    <x-page-header title="Linimasa tindak lanjut" subtitle="Pendampingan yang berkesinambungan" :back="route('reports.show', $report)" />

    <div class="card card-pad flex items-center gap-3.5">
        <x-avatar :name="$report->siswa?->nama_siswa ?? '?'" size="lg" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-base font-semibold text-ink-900">{{ $report->siswa?->nama_siswa }}</p>
            <p class="muted">{{ $report->kode() }} · {{ $report->siswa?->rombel }}</p>
        </div>
        <x-badge :status="$report->status_kasus" />
    </div>

    <div class="mb-3 mt-6 flex items-baseline justify-between">
        <h2 class="section-title">Perjalanan pendampingan</h2>
        <span class="text-[13px] font-medium text-ink-500">{{ $doneCount }} dari {{ $totalCount }} terlaksana</span>
    </div>

    @if ($report->tindakLanjut->isEmpty())
        <x-empty-state icon="clock" title="Belum ada tindakan" :text="$isTeacher ? 'Tambahkan tindakan pertama untuk memulai pendampingan.' : 'Guru BK akan menambahkan tindakan pendampingan di sini.'" />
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
                            <p class="text-[13px] font-semibold text-brand-700">{{ $step->tanggal_tindak_lanjut?->translatedFormat('j M Y') }}</p>
                            <x-badge :status="$status" :dot="true" />
                        </div>
                        <h3 class="mt-1.5 text-base font-semibold leading-6 text-ink-900">{{ $step->bentuk_tindakan }}</h3>

                        @if ($done)
                            <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3">
                                <p class="text-xs font-semibold text-emerald-800">Hasil tindak lanjut</p>
                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-emerald-950">{{ $step->hasil_tindak_lanjut }}</p>
                            </div>
                        @elseif ($isTeacher)
                            <details class="mt-3 rounded-xl bg-surface">
                                <summary class="flex cursor-pointer list-none items-center justify-between px-3.5 py-2.5 text-[13px] font-semibold text-brand-700">
                                    Catat hasil <x-icon name="chevron-down" class="size-4" />
                                </summary>
                                <form method="POST" action="{{ route('reports.followups.update', [$report, $step]) }}" class="space-y-3 px-3.5 pb-3.5" novalidate>
                                    @csrf @method('PATCH')
                                    <label for="hasil-{{ $step->id_tindak_lanjut }}" class="sr-only">Hasil tindak lanjut</label>
                                    <textarea id="hasil-{{ $step->id_tindak_lanjut }}" name="hasil_tindak_lanjut" rows="3" required maxlength="2000"
                                              placeholder="Apa hasil dari tindakan ini?" class="input"></textarea>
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

    @if ($isTeacher)
        <details class="card mt-6" @if ($errors->has('bentuk_tindakan') || $errors->has('tanggal_tindak_lanjut')) open @endif>
            <summary class="flex min-h-12 cursor-pointer list-none items-center justify-center gap-2 rounded-2xl bg-brand-600 px-4 text-sm font-semibold text-white transition hover:bg-brand-700">
                <x-icon name="plus" class="size-4.5" />Tambah tindakan
            </summary>
            <form method="POST" action="{{ route('reports.followups.store', $report) }}" class="space-y-4 p-4 sm:p-5" novalidate>
                @csrf
                <div>
                    <label for="tanggal_tindak_lanjut" class="label">Tanggal tindakan</label>
                    <input id="tanggal_tindak_lanjut" type="date" name="tanggal_tindak_lanjut" required value="{{ old('tanggal_tindak_lanjut', now()->toDateString()) }}" class="input @error('tanggal_tindak_lanjut') input-error @enderror">
                    <x-field-error name="tanggal_tindak_lanjut" />
                </div>
                <div>
                    <label for="bentuk_tindakan" class="label">Bentuk tindakan</label>
                    <input id="bentuk_tindakan" type="text" name="bentuk_tindakan" required maxlength="2000" value="{{ old('bentuk_tindakan') }}"
                           placeholder="Contoh: Konseling individual" class="input @error('bentuk_tindakan') input-error @enderror">
                    <x-field-error name="bentuk_tindakan" />
                </div>
                <div>
                    <label for="hasil_tindak_lanjut" class="label">Hasil <span class="font-normal text-ink-500">(kosongkan jika baru dijadwalkan)</span></label>
                    <textarea id="hasil_tindak_lanjut" name="hasil_tindak_lanjut" rows="3" maxlength="2000" class="input">{{ old('hasil_tindak_lanjut') }}</textarea>
                </div>
                <button type="submit" class="btn-primary btn-block">Simpan tindakan</button>
            </form>
        </details>
    @endif
</x-layouts.app>
