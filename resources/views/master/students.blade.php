{{-- Master siswa: tambah, impor Excel, cari/filter/urutkan, ubah, hapus, buku kasus. --}}
<x-layouts.app title="Master Siswa" nav="master" wide>
    <x-page-header title="Master Siswa" subtitle="Kelola data siswa beserta akun masuknya." />

    @include('partials.master-tabs')

    @php($creating = old('_form') === 'create')
    {{-- Tambah siswa --}}
    <details class="card mb-5 p-4 sm:p-5" @if ($creating && $errors->any()) open @endif>
        <summary class="text-ink-900 flex cursor-pointer list-none items-center justify-between gap-3 text-[15px] font-bold">
            <span class="flex items-center gap-2"><x-icon name="plus" class="text-brand-600 size-4.5" />Tambah siswa</span>
            <x-icon name="chevron-down" class="text-ink-400 size-5" />
        </summary>

        <form action="{{ route('students.store') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2" novalidate>
            @csrf
            <input type="hidden" name="_form" value="create" />
            <div>
                <label class="label" for="nis">NIS</label>
                <input
                    id="nis"
                    name="nis"
                    type="text"
                    inputmode="numeric"
                    class="input {{ $creating && $errors->has('nis') ? 'input-error' : '' }}"
                    value="{{ old('_form') === 'create' ? old('nis') : '' }}"
                    required
                />
                @if ($creating)
                    <x-field-error name="nis" />
                @endif
            </div>
            <div>
                <label class="label" for="nama_siswa">Nama lengkap</label>
                <input
                    id="nama_siswa"
                    name="nama_siswa"
                    class="input {{ $creating && $errors->has('nama_siswa') ? 'input-error' : '' }}"
                    value="{{ old('_form') === 'create' ? old('nama_siswa') : '' }}"
                    maxlength="100"
                    required
                />
                @if ($creating)
                    <x-field-error name="nama_siswa" />
                @endif
            </div>
            <div>
                <label class="label" for="rombel">Rombel</label>
                <input
                    id="rombel"
                    name="rombel"
                    class="input {{ $creating && $errors->has('rombel') ? 'input-error' : '' }}"
                    value="{{ old('_form') === 'create' ? old('rombel') : '' }}"
                    maxlength="20"
                    placeholder="XI PPLG 1"
                    required
                />
                @if ($creating)
                    <x-field-error name="rombel" />
                @endif
            </div>
            <div>
                <label class="label" for="email">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    class="input {{ $creating && $errors->has('email') ? 'input-error' : '' }}"
                    value="{{ old('_form') === 'create' ? old('email') : '' }}"
                    required
                />
                @if ($creating)
                    <x-field-error name="email" />
                @endif
            </div>
            <div>
                <label class="label" for="password">Kata sandi awal</label>
                <x-password-input
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    minlength="8"
                    placeholder="Minimal 8 karakter"
                />
                @if ($creating)
                    <x-field-error name="password" />
                @endif
            </div>
            <div>
                <label class="label" for="id_pembimbing">Rayon & Pembimbing Siswa</label>
                <select
                    id="id_pembimbing"
                    name="id_pembimbing"
                    class="input {{ $creating && $errors->has('id_pembimbing') ? 'input-error' : '' }}"
                >
                    <option value="">Belum ditentukan</option>
                    @foreach ($mentors as $item)
                        <option
                            value="{{ $item->id_pembimbing }}"
                            @selected($creating && (string) old('id_pembimbing') === (string) $item->id_pembimbing)
                        >
                            {{ $item->labelPilihan() }}
                        </option>
                    @endforeach
                </select>
                @if ($creating)
                    <x-field-error name="id_pembimbing" />
                @endif
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="btn-primary">Simpan siswa</button>
            </div>
        </form>
    </details>

    {{-- Impor dari Excel --}}
    <details
        class="card mb-5 p-4 sm:p-5"
        @if (session('import_errors') || $errors->hasAny(['file', 'password_awal'])) open @endif
    >
        <summary class="text-ink-900 flex cursor-pointer list-none items-center justify-between gap-3 text-[15px] font-bold">
            <span class="flex items-center gap-2"><x-icon name="table" class="text-brand-600 size-4.5" />Impor siswa dari Excel</span>
            <x-icon name="chevron-down" class="text-ink-400 size-5" />
        </summary>

        <div class="mt-4 space-y-4">
            <p class="text-ink-600 text-[13px] leading-6">
                Unduh template, isi satu siswa per baris (kolom <b>nis, nama_siswa, rombel, email, password</b>, dan
                <b>rayon</b> opsional &mdash; harus sama dengan rayon di Master Pembimbing Siswa), lalu unggah. Semua
                baris diperiksa dulu &mdash; jika ada satu kesalahan, <b>tidak ada data yang disimpan</b>.
                Maksimal {{ \App\Services\StudentImportService::MAX_ROWS }} siswa per impor.
            </p>
            <a href="{{ route('students.import.template') }}" class="btn-soft btn-sm"
                ><x-icon name="download" class="size-4" />Unduh template</a>

            @if (session('import_errors'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5" role="alert">
                    <p class="text-[13px] font-semibold text-rose-800">
                        {{ count(session('import_errors')) }} baris perlu diperbaiki:
                    </p>
                    <ul class="mt-2 max-h-48 list-disc space-y-1 overflow-y-auto pl-5 text-[13px] text-rose-900">
                        @foreach (session('import_errors') as $importError)
                            <li>{{ $importError }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                action="{{ route('students.import') }}"
                method="POST"
                enctype="multipart/form-data"
                class="grid gap-4 sm:grid-cols-2"
                novalidate
            >
                @csrf
                <div>
                    <label class="label" for="import-file">File Excel</label>
                    <input
                        id="import-file"
                        type="file"
                        name="file"
                        accept=".xlsx,.xls,.csv"
                        required
                        class="input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-[13px] file:font-semibold file:text-brand-700 @error('file') input-error @enderror"
                    />
                    <x-field-error name="file" />
                </div>
                <div>
                    <label class="label" for="password_awal"
                        >Kata sandi awal
                        <span class="text-ink-500 font-normal">(untuk kolom password kosong)</span></label>
                    <input
                        id="password_awal"
                        type="text"
                        name="password_awal"
                        value="{{ old('password_awal') }}"
                        minlength="8"
                        required
                        autocomplete="off"
                        placeholder="Minimal 8 karakter"
                        class="input @error('password_awal') input-error @enderror"
                    />
                    <x-field-error name="password_awal" />
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="btn-primary">Impor siswa</button>
                </div>
            </form>
        </div>
    </details>

    {{-- Pencarian, filter, urutan --}}
    <form
        method="GET"
        action="{{ route('students.index') }}"
        class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_9rem_11rem_10rem_auto] lg:items-end"
        role="search"
    >
        <div>
            <label class="label" for="q">Cari</label>
            <input
                id="q"
                name="q"
                type="search"
                class="input"
                value="{{ $search }}"
                placeholder="Nama, NIS, atau email"
            />
        </div>
        <div>
            <label class="label" for="filter-rombel">Rombel</label>
            <select id="filter-rombel" name="rombel" class="input">
                <option value="">Semua</option>
                @foreach ($rombels as $item)
                    <option value="{{ $item }}" @selected($rombel === $item)>{{ $item }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="filter-ps">Rayon / PS</label>
            <select id="filter-ps" name="ps" class="input">
                <option value="">Semua</option>
                <option value="tanpa" @selected($mentor === 'tanpa')>Belum ada PS</option>
                @foreach ($mentors as $item)
                    <option value="{{ $item->id_pembimbing }}" @selected($mentor === (string) $item->id_pembimbing)>
                        {{ $item->rayon }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="sort">Urutkan</label>
            <select id="sort" name="sort" class="input">
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary" data-keep-enabled>Terapkan</button>
            @if ($search !== '' || $rombel !== '' || $mentor !== '' || $sort !== 'nama_asc')
                <a href="{{ route('students.index') }}" class="btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <section class="card p-4">
        <p class="text-ink-500 mb-2 text-xs font-semibold">{{ $students->total() }} siswa</p>

        <div class="divide-ink-100 divide-y">
            @forelse ($students as $student)
                @php($editing = old('_form') === 'edit-'.$student->nis)
                <article class="py-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <x-avatar :name="$student->nama_siswa" size="sm" />
                            <div class="min-w-0">
                                <p class="text-ink-900 truncate font-semibold">{{ $student->nama_siswa }}</p>
                                <p class="text-ink-500 text-xs">
                                    NIS {{ $student->nis }} · {{ $student->rombel }} · {{ $student->user?->email ?? 'Belum punya akun' }}
                                </p>
                                <p class="text-ink-400 mt-0.5 text-xs">
                                    {{ $student->laporan_count + $student->laporan_terlapor_count }} laporan · {{ $student->konsultasi_count }} konsultasi ·
                                    @if ($student->pembimbing)
                                        Rayon {{ $student->pembimbing->rayon }} ({{ $student->pembimbing->nama_pembimbing }})
                                    @else
                                        <span class="text-amber-700">Belum ada Pembimbing Siswa</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('students.casebook', $student) }}" class="btn-soft btn-sm"
                            ><x-icon name="book" class="size-4" />Buku kasus</a>
                        <form
                            action="{{ route('students.destroy', $student) }}"
                            method="POST"
                            data-confirm="Hapus siswa {{ $student->nama_siswa }} beserta akunnya?"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="btn-danger-soft btn-sm"
                                @disabled($student->laporan_count + $student->laporan_terlapor_count + $student->konsultasi_count > 0)
                                @if ($student->laporan_count + $student->laporan_terlapor_count + $student->konsultasi_count > 0) title="Siswa memiliki riwayat BK sehingga tidak dapat dihapus" @endif
                            >
                                Hapus
                            </button>
                        </form>
                    </div>

                    <details class="mt-3" @if ($editing) open @endif>
                        <summary class="text-brand-700 inline-flex cursor-pointer list-none items-center gap-1.5 text-[13px] font-semibold">
                            <x-icon name="edit" class="size-4" />Ubah data
                        </summary>
                        <form
                            action="{{ route('students.update', $student) }}"
                            method="POST"
                            class="bg-surface mt-3 grid gap-3 rounded-xl p-3 sm:grid-cols-2"
                            novalidate
                        >
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_form" value="edit-{{ $student->nis }}" />
                            <div>
                                <label class="label" for="nama-{{ $student->nis }}">Nama lengkap</label>
                                <input
                                    id="nama-{{ $student->nis }}"
                                    name="nama_siswa"
                                    class="input"
                                    value="{{ $editing ? old('nama_siswa') : $student->nama_siswa }}"
                                    maxlength="100"
                                    required
                                />
                                @if ($editing)
                                    <x-field-error name="nama_siswa" />
                                @endif
                            </div>
                            <div>
                                <label class="label" for="rombel-{{ $student->nis }}">Rombel</label>
                                <input
                                    id="rombel-{{ $student->nis }}"
                                    name="rombel"
                                    class="input"
                                    value="{{ $editing ? old('rombel') : $student->rombel }}"
                                    maxlength="20"
                                    required
                                />
                                @if ($editing)
                                    <x-field-error name="rombel" />
                                @endif
                            </div>
                            <div>
                                <label class="label" for="email-{{ $student->nis }}">Email</label>
                                <input
                                    id="email-{{ $student->nis }}"
                                    name="email"
                                    type="email"
                                    class="input"
                                    value="{{ $editing ? old('email') : $student->user?->email }}"
                                    required
                                />
                                @if ($editing)
                                    <x-field-error name="email" />
                                @endif
                            </div>
                            <div>
                                <label class="label" for="password-{{ $student->nis }}"
                                    >Kata sandi baru <span class="text-ink-400 font-normal">(opsional)</span></label>
                                <input
                                    id="password-{{ $student->nis }}"
                                    name="password"
                                    type="password"
                                    class="input"
                                    autocomplete="new-password"
                                    minlength="8"
                                    placeholder="Kosongkan bila tidak diubah"
                                />
                                @if ($editing)
                                    <x-field-error name="password" />
                                @endif
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label" for="ps-{{ $student->nis }}">Rayon & Pembimbing Siswa</label>
                                @php($selectedMentor = (string) ($editing ? old('id_pembimbing') : $student->id_pembimbing))
                                <select id="ps-{{ $student->nis }}" name="id_pembimbing" class="input">
                                    <option value="">Belum ditentukan</option>
                                    @foreach ($mentors as $item)
                                        <option
                                            value="{{ $item->id_pembimbing }}"
                                            @selected($selectedMentor === (string) $item->id_pembimbing)
                                        >
                                            {{ $item->labelPilihan() }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($editing)
                                    <x-field-error name="id_pembimbing" />
                                @endif
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="btn-primary btn-sm">Simpan perubahan</button>
                            </div>
                        </form>
                    </details>
                </article>
            @empty
                <x-empty-state
                    icon="users"
                    :title="$search !== '' || $rombel !== '' ? 'Siswa tidak ditemukan' : 'Belum ada siswa'"
                    :text="$search !== '' || $rombel !== '' ? 'Coba kata kunci atau filter lain.' : 'Tambahkan siswa pertama melalui formulir di atas.'"
                />
            @endforelse
        </div>

        <div class="mt-5">{{ $students->links() }}</div>
    </section>
</x-layouts.app>
