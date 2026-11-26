<x-layouts.auth title="Daftar akun siswa" :wide="true">
    <x-logo :href="route('welcome')" class="self-start" />

    <div class="mt-7 rounded-3xl border border-line bg-white p-6 sm:p-8 shadow-[0_24px_60px_-36px_rgba(26,33,80,0.25)]">
        <h1 class="text-2xl sm:text-[28px] font-bold leading-tight tracking-tight text-ink-900">Buat akun siswa</h1>
        <p class="muted mt-2 text-sm leading-relaxed">Lengkapi data sekolahmu untuk mulai berkonsultasi dengan Guru BK.</p>

        @if ($errors->any())
            <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                <div>
                    <p class="font-semibold">Periksa kembali data yang kamu masukkan.</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach (collect($errors->all())->unique() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            {{-- Baris 1: NIS & Rombel berdampingan --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="nis" class="label">NIS</label>
                    <input id="nis" name="nis" type="number" inputmode="numeric" min="1" max="2147483647" value="{{ old('nis') }}" required
                           placeholder="Nomor Induk Siswa" class="input @error('nis') input-error @enderror">
                    <x-field-error name="nis" />
                </div>
                <div>
                    <label for="rombel" class="label">Rombel / Kelas</label>
                    <input id="rombel" name="rombel" type="text" maxlength="20" value="{{ old('rombel') }}" required
                           placeholder="Contoh: XI PPLG 3" class="input @error('rombel') input-error @enderror">
                    <x-field-error name="rombel" />
                </div>
            </div>

            {{-- Nama lengkap --}}
            <div>
                <label for="name" class="label">Nama lengkap</label>
                <input id="name" name="name" type="text" maxlength="255" autocomplete="name" value="{{ old('name') }}" required
                       placeholder="Nama lengkap sesuai data sekolah" class="input @error('name') input-error @enderror">
                <x-field-error name="name" />
            </div>

            {{-- Email aktif --}}
            <div>
                <label for="email" class="label">Email aktif</label>
                <div class="relative">
                    <x-icon name="mail" class="field-icon" />
                    <input id="email" name="email" type="email" maxlength="255" autocomplete="email" value="{{ old('email') }}" required
                           placeholder="nama@smkwikrama.sch.id" class="input input-with-icon @error('email') input-error @enderror">
                </div>
                <x-field-error name="email" />
            </div>

            {{-- Kata sandi & Ulangi kata sandi berdampingan --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="label">Kata sandi</label>
                    <x-password-input id="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" minlength="8" />
                    <x-field-error name="password" />
                </div>
                <div>
                    <label for="password_confirmation" class="label">Ulangi kata sandi</label>
                    <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Ketik ulang sandi" minlength="8" />
                </div>
            </div>

            {{-- Kotak Informasi Keamanan / Ketentuan --}}
            <div class="flex items-start gap-3 rounded-2xl border border-brand-100 bg-brand-50/70 p-4">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-brand-600 shadow-sm"><x-icon name="shield-check" class="size-5" /></span>
                <p class="text-xs leading-relaxed text-ink-600">
                    Data akun hanya dipakai untuk menghubungkanmu dengan layanan Ruang BK SMK Wikrama Bogor. Akun Guru BK dibuat oleh admin sekolah dan tidak dapat didaftarkan dari halaman ini.
                </p>
            </div>

            {{-- Tombol submit utama (Full-width, prominent, rapi) --}}
            <div class="pt-2">
                <button type="submit" class="btn-primary btn-block min-h-12 text-base font-semibold shadow-md transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg">
                    Daftar sebagai siswa <x-icon name="arrow-right" class="size-4.5" />
                </button>
            </div>
        </form>

        <p class="mt-6 text-center text-sm text-ink-600">
            Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-800 transition">Masuk</a>
        </p>
    </div>
</x-layouts.auth>
