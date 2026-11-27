{{-- Formulir buat laporan (siswa/Guru BK) beserta kategori dan lampiran bukti. --}}
<x-layouts.app :title="$isTeacher ? 'Buat laporan untuk siswa' : 'Buat laporan'" :nav="$isTeacher ? 'cases' : 'home'" :wide="true" size="full">
    <x-page-header :title="$isTeacher ? 'Buat laporan untuk siswa' : 'Buat laporan'"
                   :subtitle="$isTeacher ? 'Catat aduan secara faktual. Siswa terkait dan Guru BK yang ditugaskan dapat melihat laporan ini.' : 'Laporan ini dapat dilihat olehmu dan Guru BK yang kamu pilih.'"
                   :back="route('reports.index')" />

    <form method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data" class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_22rem]" novalidate>
        @csrf

        {{-- Kolom utama --}}
        <div class="card divide-y divide-line/80">
            <section class="p-4 sm:p-6">
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$isTeacher ? 'users' : 'user'" class="size-4.5" /></span>
                    <div>
                        <h2 class="text-[15px] font-bold text-ink-900">{{ $isTeacher ? 'Siswa & kategori' : 'Tujuan & kategori' }}</h2>
                        <p class="text-xs text-ink-500">{{ $isTeacher ? 'Siapa yang terkait dan jenis masalahnya.' : 'Kepada siapa laporan dikirim dan jenis masalahnya.' }}</p>
                    </div>
                </div>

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

                <fieldset class="mt-5" data-chip-group>
                    <div class="mb-1 flex items-baseline justify-between">
                        <legend class="label !mb-0">Kategori masalah</legend>
                        <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700" data-chip-count>0 dipilih</span>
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
            </section>

            <section class="p-4 sm:p-6">
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="edit" class="size-4.5" /></span>
                    <div>
                        <h2 class="text-[15px] font-bold text-ink-900">{{ $isTeacher ? 'Uraian aduan' : 'Ceritamu' }}</h2>
                        <p class="text-xs text-ink-500">{{ $isTeacher ? 'Tuliskan kronologi secara jelas dan faktual.' : 'Ceritakan dengan tenang, Guru BK siap mendengarkan.' }}</p>
                    </div>
                </div>

                <div class="grid gap-5 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                    <div>
                        <label for="isi_laporan" class="label">{{ $isTeacher ? 'Uraikan aduan atau kejadian' : 'Ceritakan yang terjadi' }}</label>
                        <textarea id="isi_laporan" name="isi_laporan" rows="9" required minlength="20" maxlength="10000"
                                  placeholder="{{ $isTeacher ? 'Catat fakta yang diketahui, waktu atau tempat kejadian, dan sumber informasi. Hindari kesimpulan yang belum diverifikasi.' : 'Tulis dengan bahasamu sendiri. Tidak ada jawaban yang salah.' }}"
                                  class="input @error('isi_laporan') input-error @enderror">{{ old('isi_laporan') }}</textarea>
                        <p class="hint">{{ $isTeacher ? 'Tuliskan informasi secara faktual dan hindari asumsi.' : 'Minimal 20 karakter agar Guru BK dapat memahami situasimu.' }}</p>
                        <x-field-error name="isi_laporan" />
                    </div>

                    <div>
                        <label for="catatan_spesifik" class="label">{{ $isTeacher ? 'Catatan internal' : 'Catatan tambahan' }} <span class="font-normal text-ink-500">(opsional)</span></label>
                        <textarea id="catatan_spesifik" name="catatan_spesifik" rows="9" maxlength="2000"
                                  placeholder="{{ $isTeacher ? 'Catatan pendukung untuk penanganan oleh Guru BK.' : 'Misalnya: kapan mulai terjadi, siapa yang terlibat, atau apa yang kamu harapkan.' }}"
                                  class="input @error('catatan_spesifik') input-error @enderror">{{ old('catatan_spesifik') }}</textarea>
                        <x-field-error name="catatan_spesifik" />
                    </div>
                </div>
            </section>
        </div>

        {{-- Kolom samping --}}
        <aside class="space-y-4 lg:sticky lg:top-24">
            <div class="card card-pad">
                <h2 class="flex items-center gap-2 text-sm font-bold text-ink-900"><x-icon name="sparkle" class="size-4.5 text-brand-600" />{{ $isTeacher ? 'Panduan mencatat' : 'Tips menulis laporan' }}</h2>
                <ul class="mt-3 space-y-2.5 text-[13px] leading-5 text-ink-600">
                    @foreach ($isTeacher
                        ? ['Sebutkan waktu dan tempat kejadian.', 'Catat sumber informasi aduan.', 'Pisahkan fakta dari dugaan.']
                        : ['Ceritakan apa yang terjadi dan kapan.', 'Sebutkan apa yang kamu rasakan.', 'Tulis bantuan yang kamu harapkan.'] as $tip)
                        <li class="flex items-start gap-2"><x-icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-emerald-500" />{{ $tip }}</li>
                    @endforeach
                </ul>
            </div>

            <div class="card card-pad">
                <label for="lampiran" class="flex items-center gap-2 text-sm font-bold text-ink-900"><x-icon name="file-text" class="size-4.5 text-brand-600" />Lampiran bukti <span class="font-normal text-ink-500">(opsional)</span></label>
                <p class="mt-1 text-xs text-ink-500">Foto atau PDF, maks. {{ \App\Services\LampiranService::MAX_FILES }} berkas · 5 MB per berkas. Hanya dapat dibuka oleh pihak terkait.</p>
                <input id="lampiran" type="file" name="lampiran[]" multiple accept=".jpg,.jpeg,.png,.pdf"
                       class="input mt-3 text-[13px] file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-[13px] file:font-semibold file:text-brand-700 @error('lampiran') input-error @enderror @error('lampiran.*') input-error @enderror">
                <x-field-error name="lampiran" />
                @foreach ($errors->get('lampiran.*') as $messages)
                    <p class="error" role="alert">{{ $messages[0] }}</p>
                @endforeach
            </div>

            <div class="flex items-start gap-3 rounded-2xl border border-brand-100 bg-brand-50 p-4">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-brand-600"><x-icon name="lock" /></span>
                <p class="muted">{{ $isTeacher ? 'Aduan ini hanya dapat dibuka oleh Guru BK yang ditugaskan. Siswa terkait tidak dapat melihat laporan ini.' : 'Laporanmu dikirim secara pribadi. Tidak ada siswa lain yang dapat melihatnya.' }}</p>
            </div>

            <button type="submit" class="btn-primary btn-block min-h-12"><x-icon name="send" class="size-5" />{{ $isTeacher ? 'Simpan laporan' : 'Kirim laporan' }}</button>
        </aside>
    </form>
</x-layouts.app>
