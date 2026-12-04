{{-- Formulir buat laporan (siswa/Guru BK) beserta kategori dan lampiran bukti. --}}
<x-layouts.app
    :title="$isTeacher ? 'Buat laporan untuk siswa' : 'Buat laporan'"
    :nav="$isTeacher ? 'cases' : 'home'"
    :wide="true"
    size="full"
>
    <x-page-header
        :title="$isTeacher ? 'Buat laporan untuk siswa' : 'Buat laporan'"
        :subtitle="$isTeacher ? 'Catat aduan secara faktual. Siswa terkait dan Guru BK yang ditugaskan dapat melihat laporan ini.' : 'Laporan ini dapat dilihat olehmu dan Guru BK yang kamu pilih.'"
        :back="route('reports.index')"
    />

    <form
        method="POST"
        action="{{ route('reports.store') }}"
        enctype="multipart/form-data"
        class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_22rem]"
        novalidate
    >
        @csrf

        {{-- Kolom utama --}}
        <div class="card divide-line/80 divide-y">
            <section class="p-4 sm:p-6">
                <div class="mb-4 flex items-center gap-3">
                    <span class="bg-brand-50 text-brand-600 grid size-9 shrink-0 place-items-center rounded-xl"
                        ><x-icon :name="$isTeacher ? 'users' : 'user'" class="size-4.5"
                    /></span>
                    <div>
                        <h2 class="text-ink-900 text-[15px] font-bold">
                            {{ $isTeacher ? 'Siswa & kategori' : 'Tujuan & kategori' }}
                        </h2>
                        <p class="text-ink-500 text-xs">
                            {{ $isTeacher ? 'Siapa yang terkait dan jenis masalahnya.' : 'Kepada siapa laporan dikirim dan jenis masalahnya.' }}
                        </p>
                    </div>
                </div>

                @if ($isTeacher)
                    <div>
                        <label for="nis" class="label">Siswa terkait</label>
                        <div class="relative">
                            <select
                                id="nis"
                                name="nis"
                                required
                                class="input appearance-none pr-11 @error('nis') input-error @enderror"
                            >
                                <option value="" disabled @selected(! old('nis'))>Pilih siswa</option>
                                @foreach ($students as $student)
                                    <option
                                        value="{{ $student->nis }}"
                                        @selected((string) old('nis') === (string) $student->nis)
                                    >
                                        {{ $student->nama_siswa }} · NIS {{ $student->nis }} · {{ $student->rombel }}
                                    </option>
                                @endforeach
                            </select>
                            <x-icon
                                name="chevron-down"
                                class="text-ink-400 pointer-events-none absolute top-1/2 right-3.5 size-5 -translate-y-1/2"
                            />
                        </div>
                        <x-field-error name="nis" />
                    </div>
                @else
                    <div>
                        <label for="id_guru_bk" class="label">Guru BK tujuan</label>
                        <div class="relative">
                            <select
                                id="id_guru_bk"
                                name="id_guru_bk"
                                required
                                class="input appearance-none pr-11 @error('id_guru_bk') input-error @enderror"
                            >
                                <option value="" disabled @selected(! old('id_guru_bk') && $teachers->count() !== 1)>
                                    Pilih Guru BK
                                </option>
                                @foreach ($teachers as $teacher)
                                    <option
                                        value="{{ $teacher->id_guru_bk }}"
                                        @selected((string) old('id_guru_bk', $teachers->count() === 1 ? $teacher->id_guru_bk : '') === (string) $teacher->id_guru_bk)
                                    >
                                        {{ $teacher->nama_guru }}
                                    </option>
                                @endforeach
                            </select>
                            <x-icon
                                name="chevron-down"
                                class="text-ink-400 pointer-events-none absolute top-1/2 right-3.5 size-5 -translate-y-1/2"
                            />
                        </div>
                        <x-field-error name="id_guru_bk" />
                    </div>

                    {{-- Opsional: siswa lain yang dilaporkan (orang tua siswa ini yang dapat dipanggil Guru BK) --}}
                    <div class="mt-5">
                        <label for="nis_terlapor" class="label"
                            >Siswa yang kamu laporkan <span class="text-ink-500 font-normal">(opsional)</span></label>
                        <div class="relative">
                            <select
                                id="nis_terlapor"
                                name="nis_terlapor"
                                class="input appearance-none pr-11 @error('nis_terlapor') input-error @enderror"
                            >
                                <option value="" @selected(! old('nis_terlapor'))>Tidak ada / bukan tentang siswa lain</option>
                                @foreach ($students as $student)
                                    <option
                                        value="{{ $student->nis }}"
                                        @selected((string) old('nis_terlapor') === (string) $student->nis)
                                    >
                                        {{ $student->nama_siswa }} · {{ $student->rombel }}
                                    </option>
                                @endforeach
                            </select>
                            <x-icon
                                name="chevron-down"
                                class="text-ink-400 pointer-events-none absolute top-1/2 right-3.5 size-5 -translate-y-1/2"
                            />
                        </div>
                        <p class="hint">Isi jika laporanmu tentang perbuatan siswa lain. Siswa tersebut hanya melihat catatan bahwa ia dilaporkan, tanpa namamu dan tanpa isi laporanmu.</p>
                        <x-field-error name="nis_terlapor" />
                    </div>
                @endif

                <fieldset class="mt-5" data-chip-group>
                    <div class="mb-1 flex items-baseline justify-between">
                        <legend class="label !mb-0">Kategori masalah</legend>
                        <span
                            class="bg-brand-50 text-brand-700 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            data-chip-count
                        >0 dipilih</span>
                    </div>
                    <p class="hint mt-0 mb-3">Pilih satu atau lebih yang paling sesuai.</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($categories as $category)
                            <label class="chip">
                                <input
                                    type="checkbox"
                                    name="category_ids[]"
                                    value="{{ $category->id_kategori }}"
                                    @checked(in_array($category->id_kategori, (array) old('category_ids', [])))
                                />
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
                    <span class="bg-brand-50 text-brand-600 grid size-9 shrink-0 place-items-center rounded-xl"
                        ><x-icon name="edit" class="size-4.5"
                    /></span>
                    <div>
                        <h2 class="text-ink-900 text-[15px] font-bold">
                            {{ $isTeacher ? 'Uraian aduan' : 'Ceritamu' }}
                        </h2>
                        <p class="text-ink-500 text-xs">
                            {{ $isTeacher ? 'Tuliskan kronologi secara jelas dan faktual.' : 'Ceritakan dengan tenang, Guru BK siap mendengarkan.' }}
                        </p>
                    </div>
                </div>

                <div class="grid gap-5 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                    <div>
                        <label
                            for="isi_laporan"
                            class="label"
                        >{{ $isTeacher ? 'Uraikan aduan atau kejadian' : 'Ceritakan yang terjadi' }}</label>
                        <textarea
                            id="isi_laporan"
                            name="isi_laporan"
                            rows="9"
                            required
                            minlength="20"
                            maxlength="10000"
                            placeholder="{{ $isTeacher ? 'Catat fakta yang diketahui, waktu atau tempat kejadian, dan sumber informasi. Hindari kesimpulan yang belum diverifikasi.' : 'Tulis dengan bahasamu sendiri. Tidak ada jawaban yang salah.' }}"
                            class="input @error('isi_laporan') input-error @enderror"
                        >{{ old('isi_laporan') }}</textarea>
                        <p class="hint">
                            {{ $isTeacher ? 'Tuliskan informasi secara faktual dan hindari asumsi.' : 'Minimal 20 karakter agar Guru BK dapat memahami situasimu.' }}
                        </p>
                        <x-field-error name="isi_laporan" />
                    </div>

                    <div>
                        <label for="catatan_spesifik" class="label"
                            >{{ $isTeacher ? 'Catatan internal' : 'Catatan tambahan' }}
                            <span class="text-ink-500 font-normal">(opsional)</span></label>
                        <textarea
                            id="catatan_spesifik"
                            name="catatan_spesifik"
                            rows="9"
                            maxlength="2000"
                            placeholder="{{ $isTeacher ? 'Catatan pendukung untuk penanganan oleh Guru BK.' : 'Misalnya: kapan mulai terjadi, siapa yang terlibat, atau apa yang kamu harapkan.' }}"
                            class="input @error('catatan_spesifik') input-error @enderror"
                        >{{ old('catatan_spesifik') }}</textarea>
                        <x-field-error name="catatan_spesifik" />
                    </div>
                </div>
            </section>
        </div>

        {{-- Kolom samping --}}
        <aside class="space-y-4 lg:sticky lg:top-24">
            <div class="card card-pad">
                <h2 class="text-ink-900 flex items-center gap-2 text-sm font-bold">
                    <x-icon
                        name="sparkle"
                        class="text-brand-600 size-4.5"
                    />{{ $isTeacher ? 'Panduan mencatat' : 'Tips menulis laporan' }}
                </h2>
                <ul class="text-ink-600 mt-3 space-y-2.5 text-[13px] leading-5">
                    @foreach ($isTeacher
                        ? ['Sebutkan waktu dan tempat kejadian.', 'Catat sumber informasi aduan.', 'Pisahkan fakta dari dugaan.']
                        : ['Ceritakan apa yang terjadi dan kapan.', 'Sebutkan apa yang kamu rasakan.', 'Tulis bantuan yang kamu harapkan.'] as $tip)
                        <li class="flex items-start gap-2">
                            <x-icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-emerald-500" />{{ $tip }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="card card-pad">
                <label for="lampiran" class="text-ink-900 flex items-center gap-2 text-sm font-bold"
                    ><x-icon name="file-text" class="text-brand-600 size-4.5" />Lampiran bukti
                    <span class="text-ink-500 font-normal">(opsional)</span></label>
                <p class="text-ink-500 mt-1 text-xs">
                    Foto atau PDF, maks. {{ \App\Services\LampiranService::MAX_FILES }} berkas · 5 MB per berkas. Hanya
                    dapat dibuka oleh pihak terkait.
                </p>
                <input
                    id="lampiran"
                    type="file"
                    name="lampiran[]"
                    multiple
                    accept=".jpg,.jpeg,.png,.pdf"
                    class="input mt-3 text-[13px] file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-[13px] file:font-semibold file:text-brand-700 @error('lampiran') input-error @enderror @error('lampiran.*') input-error @enderror"
                />
                <x-field-error name="lampiran" />
                @foreach ($errors->get('lampiran.*') as $messages)
                    <p class="error" role="alert">{{ $messages[0] }}</p>
                @endforeach
            </div>

            <div class="border-brand-100 bg-brand-50 flex items-start gap-3 rounded-2xl border p-4">
                <span class="text-brand-600 grid size-9 shrink-0 place-items-center rounded-xl bg-white"
                    ><x-icon name="lock"
                /></span>
                <p class="muted">
                    {{ $isTeacher ? 'Aduan ini hanya dapat dibuka oleh Guru BK yang ditugaskan. Siswa terkait tidak dapat melihat laporan ini.' : 'Laporanmu dikirim secara pribadi. Tidak ada siswa lain yang dapat melihatnya.' }}
                </p>
            </div>

            <button type="submit" class="btn-primary btn-block min-h-12">
                <x-icon name="send" class="size-5" />{{ $isTeacher ? 'Simpan laporan' : 'Kirim laporan' }}
            </button>
        </aside>
    </form>
</x-layouts.app>
