{{-- Master Pembimbing Siswa (pembimbing rayon): tambah, cari, ubah, hapus. --}}
<x-layouts.app title="Master Pembimbing Siswa" nav="master" wide>
    <x-page-header
        title="Master Pembimbing Siswa"
        subtitle="Kelola Pembimbing Siswa per rayon beserta akun masuknya. Surat panggilan orang tua dikirim lewat mereka."
    />

    @include('partials.master-tabs')

    @php($creating = old('_form') === 'create')
    {{-- Tambah Pembimbing Siswa --}}
    <details class="card mb-5 p-4 sm:p-5" @if ($creating && $errors->any()) open @endif>
        <summary class="text-ink-900 flex cursor-pointer list-none items-center justify-between gap-3 text-[15px] font-bold">
            <span class="flex items-center gap-2"><x-icon name="plus" class="text-brand-600 size-4.5" />Tambah Pembimbing Siswa</span>
            <x-icon name="chevron-down" class="text-ink-400 size-5" />
        </summary>

        <form action="{{ route('mentors.store') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2" novalidate>
            @csrf
            <input type="hidden" name="_form" value="create" />
            <div>
                <label class="label" for="nama_pembimbing">Nama Pembimbing Siswa</label>
                <input
                    id="nama_pembimbing"
                    name="nama_pembimbing"
                    class="input {{ $creating && $errors->has('nama_pembimbing') ? 'input-error' : '' }}"
                    value="{{ $creating ? old('nama_pembimbing') : '' }}"
                    maxlength="100"
                    required
                />
                @if ($creating)
                    <x-field-error name="nama_pembimbing" />
                @endif
            </div>
            <div>
                <label class="label" for="rayon">Rayon</label>
                <input
                    id="rayon"
                    name="rayon"
                    class="input {{ $creating && $errors->has('rayon') ? 'input-error' : '' }}"
                    value="{{ $creating ? old('rayon') : '' }}"
                    maxlength="50"
                    placeholder="Cicurug 1"
                    required
                />
                @if ($creating)
                    <x-field-error name="rayon" />
                @endif
            </div>
            <div>
                <label class="label" for="email">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    class="input {{ $creating && $errors->has('email') ? 'input-error' : '' }}"
                    value="{{ $creating ? old('email') : '' }}"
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
            <div class="sm:col-span-2">
                <button type="submit" class="btn-primary">Simpan Pembimbing Siswa</button>
            </div>
        </form>
    </details>

    {{-- Pencarian --}}
    <form
        method="GET"
        action="{{ route('mentors.index') }}"
        class="card mb-5 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end"
        role="search"
    >
        <div>
            <label class="label" for="q">Cari</label>
            <input id="q" name="q" type="search" class="input" value="{{ $search }}" placeholder="Nama, rayon, atau email" />
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary" data-keep-enabled>Terapkan</button>
            @if ($search !== '')
                <a href="{{ route('mentors.index') }}" class="btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <section class="card p-4">
        <p class="text-ink-500 mb-2 text-xs font-semibold">{{ $mentors->total() }} Pembimbing Siswa</p>

        <div class="divide-ink-100 divide-y">
            @forelse ($mentors as $mentor)
                @php($editing = old('_form') === 'edit-'.$mentor->id_pembimbing)
                @php($locked = $mentor->siswa_count + $mentor->rujukan_count + $mentor->catatan_count > 0)
                <article class="py-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <x-avatar :name="$mentor->nama_pembimbing" size="sm" />
                            <div class="min-w-0">
                                <p class="text-ink-900 truncate font-semibold">
                                    {{ $mentor->nama_pembimbing }}
                                    <span class="bg-brand-50 text-brand-700 ml-1 rounded-full px-2 py-0.5 text-[11px] font-semibold">Rayon {{ $mentor->rayon }}</span>
                                </p>
                                <p class="text-ink-500 text-xs">{{ $mentor->user?->email ?? 'Belum punya akun' }}</p>
                                <p class="text-ink-400 mt-0.5 text-xs">
                                    {{ $mentor->siswa_count }} siswa bimbingan · {{ $mentor->rujukan_count }} surat panggilan · {{ $mentor->catatan_count }} catatan
                                </p>
                            </div>
                        </div>
                        <form
                            action="{{ route('mentors.destroy', $mentor) }}"
                            method="POST"
                            data-confirm="Hapus Pembimbing Siswa {{ $mentor->nama_pembimbing }} beserta akunnya?"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="btn-danger-soft btn-sm"
                                @disabled($locked)
                                @if ($locked) title="Masih memiliki siswa bimbingan atau riwayat surat/catatan" @endif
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
                            action="{{ route('mentors.update', $mentor) }}"
                            method="POST"
                            class="bg-surface mt-3 grid gap-3 rounded-xl p-3 sm:grid-cols-2"
                            novalidate
                        >
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_form" value="edit-{{ $mentor->id_pembimbing }}" />
                            <div>
                                <label class="label" for="nama-{{ $mentor->id_pembimbing }}">Nama Pembimbing Siswa</label>
                                <input
                                    id="nama-{{ $mentor->id_pembimbing }}"
                                    name="nama_pembimbing"
                                    class="input"
                                    value="{{ $editing ? old('nama_pembimbing') : $mentor->nama_pembimbing }}"
                                    maxlength="100"
                                    required
                                />
                                @if ($editing)
                                    <x-field-error name="nama_pembimbing" />
                                @endif
                            </div>
                            <div>
                                <label class="label" for="rayon-{{ $mentor->id_pembimbing }}">Rayon</label>
                                <input
                                    id="rayon-{{ $mentor->id_pembimbing }}"
                                    name="rayon"
                                    class="input"
                                    value="{{ $editing ? old('rayon') : $mentor->rayon }}"
                                    maxlength="50"
                                    required
                                />
                                @if ($editing)
                                    <x-field-error name="rayon" />
                                @endif
                            </div>
                            <div>
                                <label class="label" for="email-{{ $mentor->id_pembimbing }}">Email</label>
                                <input
                                    id="email-{{ $mentor->id_pembimbing }}"
                                    name="email"
                                    type="email"
                                    class="input"
                                    value="{{ $editing ? old('email') : $mentor->user?->email }}"
                                    required
                                />
                                @if ($editing)
                                    <x-field-error name="email" />
                                @endif
                            </div>
                            <div>
                                <label class="label" for="password-{{ $mentor->id_pembimbing }}"
                                    >Kata sandi baru <span class="text-ink-400 font-normal">(opsional)</span></label>
                                <input
                                    id="password-{{ $mentor->id_pembimbing }}"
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
                                <button type="submit" class="btn-primary btn-sm">Simpan perubahan</button>
                            </div>
                        </form>
                    </details>
                </article>
            @empty
                <x-empty-state
                    icon="shield"
                    :title="$search !== '' ? 'Pembimbing Siswa tidak ditemukan' : 'Belum ada Pembimbing Siswa'"
                    :text="$search !== '' ? 'Coba kata kunci lain.' : 'Tambahkan Pembimbing Siswa per rayon melalui formulir di atas.'"
                />
            @endforelse
        </div>

        <div class="mt-5">{{ $mentors->links() }}</div>
    </section>
</x-layouts.app>
