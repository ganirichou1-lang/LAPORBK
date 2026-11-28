{{-- Master kategori masalah: tambah, ubah, hapus. --}}
<x-layouts.app title="Master Kategori" nav="master" wide>
    <div class="mb-5 flex items-end justify-between gap-3">
        <x-page-header title="Master Kategori" subtitle="Kelola kategori masalah untuk laporan BK." />
        <a href="{{ route('reports.index') }}" class="btn-secondary">Kembali</a>
    </div>

    @include('partials.master-tabs')

    <section class="card p-4">
        <form action="{{ route('categories.store') }}" method="POST" class="mb-5 flex flex-col gap-3 sm:flex-row">
            @csrf
            <div class="flex-1">
                <label class="field-label" for="nama_kategori">Nama kategori</label>
                <input
                    id="nama_kategori"
                    name="nama_kategori"
                    class="field-input"
                    value="{{ old('nama_kategori') }}"
                    minlength="3"
                    maxlength="100"
                    required
                />
            </div>
            <button type="submit" class="btn-primary self-end">Tambah</button>
        </form>

        <div class="divide-ink-100 divide-y">
            @forelse ($categories as $category)
                <article class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center">
                    <div class="flex-1">
                        <p class="text-ink-900 font-semibold">{{ $category->nama_kategori }}</p>
                        <p class="text-ink-500 mt-1 text-xs">
                            {{ $category->detail_laporan_count }} laporan menggunakan kategori ini
                        </p>
                    </div>
                    <form action="{{ route('categories.update', $category) }}" method="POST" class="flex gap-2">
                        @csrf
                        @method('PATCH')
                        <input
                            name="nama_kategori"
                            class="field-input min-w-44"
                            value="{{ $category->nama_kategori }}"
                            minlength="3"
                            maxlength="100"
                            aria-label="Nama kategori"
                            required
                        />
                        <button type="submit" class="btn-secondary">Simpan</button>
                    </form>
                    <form
                        action="{{ route('categories.destroy', $category) }}"
                        method="POST"
                        onsubmit="return confirm('Hapus kategori ini?');"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger-soft" @disabled($category->detail_laporan_count > 0)>
                            Hapus
                        </button>
                    </form>
                </article>
            @empty
                <x-empty-state title="Belum ada kategori" text="Tambahkan kategori masalah pertama." />
            @endforelse
        </div>

        <div class="mt-5">{{ $categories->links() }}</div>
    </section>
</x-layouts.app>
