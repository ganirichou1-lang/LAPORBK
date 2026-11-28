{{-- Lampiran bukti laporan. Berkas dibuka melalui route yang memeriksa hak akses (disk privat). --}}
@php
    $canAttach = auth()->user()->can('attach', $report);
    $isClosed = $report->status_kasus === \App\Enums\StatusKasus::Selesai;
@endphp
@if ($report->lampiran->isNotEmpty() || $canAttach)
    <section class="card p-5 sm:p-6" aria-labelledby="lampiran-title">
        <div class="flex items-baseline justify-between gap-3">
            <h2 id="lampiran-title" class="section-title">Lampiran bukti</h2>
            <span class="text-ink-500 text-xs font-semibold">{{ $report->lampiran->count() }} / {{ \App\Services\LampiranService::MAX_FILES }} berkas</span>
        </div>

        @if ($report->lampiran->isNotEmpty())
            <ul class="mt-3 grid gap-2.5 sm:grid-cols-2">
                @foreach ($report->lampiran as $attachment)
                    <li class="border-line bg-surface/60 flex items-center gap-3 rounded-xl border p-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg {{ $attachment->isImage() ? 'bg-brand-50 text-brand-600' : 'bg-rose-50 text-rose-600' }}">
                            <x-icon :name="$attachment->isImage() ? 'eye' : 'file-text'" class="size-5" />
                        </span>
                        <a
                            href="{{ route('reports.attachments.show', [$report, $attachment]) }}"
                            target="_blank"
                            rel="noopener"
                            class="min-w-0 flex-1"
                        >
                            <span class="text-ink-900 block truncate text-[13px] font-semibold hover:underline">{{ $attachment->nama_file }}</span>
                            <span class="text-ink-500 block text-xs">{{ $attachment->ukuranLabel() }} · {{ $attachment->created_at?->translatedFormat('j M Y') }}</span>
                        </a>
                        @if (! $isClosed && (int) $attachment->user_id === (int) auth()->id())
                            <form
                                method="POST"
                                action="{{ route('reports.attachments.destroy', [$report, $attachment]) }}"
                                data-confirm="Hapus lampiran {{ $attachment->nama_file }}?"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="icon-btn size-9"
                                    aria-label="Hapus lampiran {{ $attachment->nama_file }}"
                                >
                                    <x-icon name="x" class="size-4" />
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canAttach && $report->lampiran->count() < \App\Services\LampiranService::MAX_FILES)
            <form
                method="POST"
                action="{{ route('reports.attachments.store', $report) }}"
                enctype="multipart/form-data"
                class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end"
                novalidate
            >
                @csrf
                <div class="flex-1">
                    <label for="lampiran-tambah" class="label"
                        >Tambah lampiran
                        <span class="text-ink-500 font-normal">(JPG, PNG, atau PDF · maks. 5 MB)</span></label>
                    <input
                        id="lampiran-tambah"
                        type="file"
                        name="lampiran[]"
                        multiple
                        accept=".jpg,.jpeg,.png,.pdf"
                        class="input file:bg-brand-50 file:text-brand-700 file:mr-3 file:rounded-lg file:border-0 file:px-3 file:py-1.5 file:text-[13px] file:font-semibold"
                    />
                    <x-field-error name="lampiran" />
                    <x-field-error name="lampiran.0" />
                </div>
                <button type="submit" class="btn-secondary">Unggah</button>
            </form>
        @endif
    </section>
@endif
