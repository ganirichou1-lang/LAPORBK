<x-layouts.app :title="$isTeacher ? 'Buat laporan untuk siswa' : 'Buat laporan'" :nav="$isTeacher ? 'cases' : 'home'">
    <x-page-header :title="$isTeacher ? 'Buat laporan untuk siswa' : 'Buat laporan'"
                   :subtitle="$isTeacher ? 'Catat aduan secara faktual. Siswa terkait dan Guru BK yang ditugaskan dapat melihat laporan ini.' : 'Laporan ini dapat dilihat olehmu dan Guru BK yang kamu pilih.'"
                   :back="route('reports.index')" />

    <form method="POST" action="{{ route('reports.store') }}" class="space-y-6" novalidate>
        @csrf

        @if ($isTeacher)
            <div>
                <label for="nis" class="label">Siswa terkait</label>
                <div class="relative">
                    <select id="nis" name="nis" required class="input appearance-none pr-11 @error('nis') input-error @enderror">
                        <option value="" disabled @selected(! old('nis'))>Pilih siswa</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->nis }}" @selected((string) old('nis') === (string) $student->nis)>
                                {{ $student->nama_siswa }} · NIS {{ $student->nis }} · {{ $student->rombel }}
                            </option>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 size-5 -translate-y-1/2 text-ink-400" />
                </div>
                <x-field-error name="nis" />
            </div>
        @else
            <div>
                <label for="id_guru_bk" class="label">Guru BK tujuan</label>
                <div class="relative">
                    <select id="id_guru_bk" name="id_guru_bk" required class="input appearance-none pr-11 @error('id_guru_bk') input-error @enderror">
                        <option value="" disabled @selected(! old('id_guru_bk') && $teachers->count() !== 1)>Pilih Guru BK</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id_guru_bk }}" @selected((string) old('id_guru_bk', $teachers->count() === 1 ? $teacher->id_guru_bk : '') === (string) $teacher->id_guru_bk)>{{ $teacher->nama_guru }}</option>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 size-5 -translate-y-1/2 text-ink-400" />
                </div>
                <x-field-error name="id_guru_bk" />
            </div>
        @endif

        <fieldset data-chip-group>
            <div class="mb-1.5 flex items-baseline justify-between">
                <legend class="label !mb-0">Kategori masalah</legend>
                <span class="text-xs font-semibold text-brand-600" data-chip-count>0 dipilih</span>
            </div>
            <p class="hint mb-3 mt-0">Pilih satu atau lebih yang paling sesuai.</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($categories as $category)
                    <label class="chip">
                        <input type="checkbox" name="category_ids[]" value="{{ $category->id_kategori }}" @checked(in_array($category->id_kategori, (array) old('category_ids', [])))>
                        <x-icon name="check" class="chip-check" />{{ $category->nama_kategori }}
                    </label>
                @endforeach
            </div>
            <x-field-error name="category_ids" />
            <x-field-error name="category_ids.*" />
        </fieldset>

        <div>
            <label for="isi_laporan" class="label">{{ $isTeacher ? 'Uraikan aduan atau kejadian' : 'Ceritakan yang terjadi' }}</label>
            <textarea id="isi_laporan" name="isi_laporan" rows="6" required minlength="20" maxlength="10000"
                      placeholder="{{ $isTeacher ? 'Catat fakta yang diketahui, waktu atau tempat kejadian, dan sumber informasi. Hindari kesimpulan yang belum diverifikasi.' : 'Tulis dengan bahasamu sendiri. Tidak ada jawaban yang salah.' }}"
                      class="input @error('isi_laporan') input-error @enderror">{{ old('isi_laporan') }}</textarea>
            <p class="hint">{{ $isTeacher ? 'Tuliskan informasi secara faktual dan hindari asumsi.' : 'Minimal 20 karakter agar Guru BK dapat memahami situasimu.' }}</p>
            <x-field-error name="isi_laporan" />
        </div>

        <div>
            <label for="catatan_spesifik" class="label">{{ $isTeacher ? 'Catatan internal' : 'Catatan tambahan' }} <span class="font-normal text-ink-500">(opsional)</span></label>
            <textarea id="catatan_spesifik" name="catatan_spesifik" rows="3" maxlength="2000"
                      placeholder="{{ $isTeacher ? 'Catatan pendukung untuk penanganan oleh Guru BK.' : 'Misalnya: kapan mulai terjadi, siapa yang terlibat, atau apa yang kamu harapkan.' }}"
                      class="input @error('catatan_spesifik') input-error @enderror">{{ old('catatan_spesifik') }}</textarea>
            <x-field-error name="catatan_spesifik" />
        </div>

        <div class="flex items-start gap-3 rounded-2xl bg-brand-50 p-4">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-brand-600"><x-icon name="lock" /></span>
            <p class="muted">{{ $isTeacher ? 'Aduan ini hanya dapat dibuka oleh Guru BK yang ditugaskan. Siswa terkait tidak dapat melihat laporan ini.' : 'Laporanmu dikirim secara pribadi. Tidak ada siswa lain yang dapat melihatnya.' }}</p>
        </div>

        <button type="submit" class="btn-primary btn-block min-h-12"><x-icon name="send" class="size-5" />{{ $isTeacher ? 'Simpan laporan' : 'Kirim laporan' }}</button>
    </form>
</x-layouts.app>
