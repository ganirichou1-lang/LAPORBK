{{-- Master Guru BK: tambah, cari/urutkan, ubah, hapus. --}}
<x-layouts.app title="Master Guru BK" nav="master" wide>
    <x-page-header title="Master Guru BK" subtitle="Kelola data Guru BK beserta akun masuknya." />

    @include('partials.master-tabs')

    @php($creating = old('_form') === 'create')
    {{-- Tambah Guru BK --}}
    <details class="card mb-5 p-4 sm:p-5" @if ($creating && $errors->any()) open @endif>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-[15px] font-bold text-ink-900">
            <span class="flex items-center gap-2"><x-icon name="plus" class="size-4.5 text-brand-600" />Tambah Guru BK</span>
            <x-icon name="chevron-down" class="size-5 text-ink-400" />
        </summary>

        <form action="{{ route('teachers.store') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2" novalidate>
            @csrf
            <input type="hidden" name="_form" value="create">
            <div>
                <label class="label" for="nama_guru">Nama Guru BK</label>
                <input id="nama_guru" name="nama_guru" class="input {{ $creating && $errors->has('nama_guru') ? 'input-error' : '' }}" value="{{ $creating ? old('nama_guru') : '' }}" maxlength="100" required>
                @if ($creating) <x-field-error name="nama_guru" /> @endif
            </div>
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" name="email" type="email" class="input {{ $creating && $errors->has('email') ? 'input-error' : '' }}" value="{{ $creating ? old('email') : '' }}" required>
                @if ($creating) <x-field-error name="email" /> @endif
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="password">Kata sandi awal</label>
                <x-password-input id="password" name="password" autocomplete="new-password" minlength="8" placeholder="Minimal 8 karakter" />
                @if ($creating) <x-field-error name="password" /> @endif
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="btn-primary">Simpan Guru BK</button>
            </div>
        </form>
    </details>

    {{-- Pencarian & urutan --}}
    <form method="GET" action="{{ route('teachers.index') }}" class="card mb-5 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end" role="search">
        <div>
            <label class="label" for="q">Cari</label>
            <input id="q" name="q" type="search" class="input" value="{{ $search }}" placeholder="Nama atau email">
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
            @if ($search !== '' || $sort !== 'nama_asc')
                <a href="{{ route('teachers.index') }}" class="btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <section class="card p-4">
        <p class="mb-2 text-xs font-semibold text-ink-500">{{ $teachers->total() }} Guru BK</p>

        <div class="divide-y divide-ink-100">
            @forelse ($teachers as $teacher)
                @php($editing = old('_form') === 'edit-'.$teacher->id_guru_bk)
                @php($isSelf = (int) $teacher->user_id === (int) auth()->id())
                @php($locked = $isSelf || $teacher->laporan_count + $teacher->konsultasi_count > 0)
                <article class="py-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <x-avatar :name="$teacher->nama_guru" size="sm" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-ink-900">
                                    {{ $teacher->nama_guru }}
                                    @if ($isSelf) <span class="ml-1 rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700">Anda</span> @endif
                                </p>
                                <p class="text-xs text-ink-500">{{ $teacher->user?->email ?? 'Belum punya akun' }} · {{ $teacher->isOnline() ? 'Online' : 'Offline' }}</p>
                                <p class="mt-0.5 text-xs text-ink-400">{{ $teacher->laporan_count }} laporan · {{ $teacher->konsultasi_count }} konsultasi</p>
                            </div>
                        </div>
                        <form action="{{ route('teachers.destroy', $teacher) }}" method="POST" data-confirm="Hapus Guru BK {{ $teacher->nama_guru }} beserta akunnya?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger-soft btn-sm" @disabled($locked)
                                    @if ($locked) title="{{ $isSelf ? 'Akun Anda sendiri tidak dapat dihapus' : 'Guru BK masih menangani konsultasi atau laporan' }}" @endif>Hapus</button>
                        </form>
                    </div>

                    <details class="mt-3" @if ($editing) open @endif>
                        <summary class="inline-flex cursor-pointer list-none items-center gap-1.5 text-[13px] font-semibold text-brand-700"><x-icon name="edit" class="size-4" />Ubah data</summary>
                        <form action="{{ route('teachers.update', $teacher) }}" method="POST" class="mt-3 grid gap-3 rounded-xl bg-surface p-3 sm:grid-cols-2" novalidate>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_form" value="edit-{{ $teacher->id_guru_bk }}">
                            <div>
                                <label class="label" for="nama-{{ $teacher->id_guru_bk }}">Nama Guru BK</label>
                                <input id="nama-{{ $teacher->id_guru_bk }}" name="nama_guru" class="input" value="{{ $editing ? old('nama_guru') : $teacher->nama_guru }}" maxlength="100" required>
                                @if ($editing) <x-field-error name="nama_guru" /> @endif
                            </div>
                            <div>
                                <label class="label" for="email-{{ $teacher->id_guru_bk }}">Email</label>
                                <input id="email-{{ $teacher->id_guru_bk }}" name="email" type="email" class="input" value="{{ $editing ? old('email') : $teacher->user?->email }}" required>
                                @if ($editing) <x-field-error name="email" /> @endif
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label" for="password-{{ $teacher->id_guru_bk }}">Kata sandi baru <span class="font-normal text-ink-400">(opsional)</span></label>
                                <input id="password-{{ $teacher->id_guru_bk }}" name="password" type="password" class="input" autocomplete="new-password" minlength="8" placeholder="Kosongkan bila tidak diubah">
                                @if ($editing) <x-field-error name="password" /> @endif
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="btn-primary btn-sm">Simpan perubahan</button>
                            </div>
                        </form>
                    </details>
                </article>
            @empty
                <x-empty-state icon="user" :title="$search !== '' ? 'Guru BK tidak ditemukan' : 'Belum ada Guru BK'"
                               :text="$search !== '' ? 'Coba kata kunci lain.' : 'Tambahkan Guru BK melalui formulir di atas.'" />
            @endforelse
        </div>

        <div class="mt-5">{{ $teachers->links() }}</div>
    </section>
</x-layouts.app>
