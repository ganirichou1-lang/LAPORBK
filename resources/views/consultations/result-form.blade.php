{{-- Formulir Guru BK menulis hasil konsultasi. --}}
<x-layouts.app title="Tulis hasil konsultasi" nav="schedule">
    <x-page-header
        title="Hasil konsultasi"
        subtitle="Menandai sesi ini selesai"
        :back="route('consultations.show', $consultation)"
    />

    <div class="card card-pad mb-6 flex items-center gap-3.5">
        <x-avatar :name="$consultation->siswa?->nama_siswa ?? '?'" />
        <div class="min-w-0 flex-1">
            <p class="text-ink-900 truncate text-[15px] font-semibold">{{ $consultation->siswa?->nama_siswa }}</p>
            <p class="muted truncate">{{ $consultation->topik_konsultasi }}</p>
        </div>
        <x-badge :status="$consultation->status_konsultasi" />
    </div>

    <form method="POST" action="{{ route('consultations.result.store', $consultation) }}" class="space-y-5" novalidate>
        @csrf

        <div>
            <label for="rangkuman_masalah" class="label">Yang kita bicarakan</label>
            <textarea
                id="rangkuman_masalah"
                name="rangkuman_masalah"
                rows="5"
                required
                maxlength="5000"
                placeholder="Rangkum inti masalah dan pembicaraan dengan bahasa yang mudah dipahami siswa."
                class="input @error('rangkuman_masalah') input-error @enderror"
            >{{ old('rangkuman_masalah', $consultation->hasil?->rangkuman_masalah) }}</textarea>
            <x-field-error name="rangkuman_masalah" />
        </div>

        <div>
            <label for="saran_solusi" class="label">Langkah yang bisa dicoba</label>
            <textarea
                id="saran_solusi"
                name="saran_solusi"
                rows="5"
                required
                maxlength="5000"
                placeholder="Tulis satu langkah per baris, misalnya:&#10;Susun 2 target belajar kecil setiap hari&#10;Latihan napas 4-4-6 saat mulai cemas"
                class="input @error('saran_solusi') input-error @enderror"
            >{{ old('saran_solusi', $consultation->hasil?->saran_solusi) }}</textarea>
            <p class="hint">
                Satu langkah per baris. Setiap baris tampil sebagai butir dengan tanda centang untuk siswa.
            </p>
            <x-field-error name="saran_solusi" />
        </div>

        <div>
            <label for="tanggal_evaluasi" class="label"
                >Tanggal evaluasi <span class="text-ink-500 font-normal">(opsional)</span></label>
            <input
                id="tanggal_evaluasi"
                name="tanggal_evaluasi"
                type="date"
                min="{{ now()->addDay()->toDateString() }}"
                value="{{ old('tanggal_evaluasi', $consultation->hasil?->tanggal_evaluasi?->toDateString()) }}"
                class="input @error('tanggal_evaluasi') input-error @enderror"
            />
            <p class="hint">
                Jika dikosongkan, evaluasi dijadwalkan {{ config('bk.default_evaluation_days') }} hari setelah sesi.
            </p>
            <x-field-error name="tanggal_evaluasi" />
        </div>

        <button type="submit" class="btn-primary btn-block min-h-12">
            <x-icon name="check" class="size-5" />Simpan & selesaikan sesi
        </button>
    </form>
</x-layouts.app>
