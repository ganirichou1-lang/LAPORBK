{{-- Halaman masuk (layout langit + maskot "Awan"). --}}
<x-layouts.auth-sky
    title="Masuk"
    :panel-title="['Cerita.', 'Didengar.', 'Didampingi.']"
    panel-text="Ruang BK SMK Wikrama Bogor — tempat aman untuk bertanya dan bercerita."
>
    <div class="au-head au-in" style="--d: 0">
        <span class="au-logo"
            ><img
                src="{{ asset('images/smk-wikrama-logo.png') }}"
                alt="Logo SMK Wikrama Bogor"
                class="size-full object-contain"
        /></span>
        <p class="lp-mono text-ink-500 mt-2 text-[10.5px]">Ruang BK · SMK Wikrama Bogor</p>
    </div>

    <h1 class="au-title au-in" style="--d: 1">Selamat datang kembali</h1>
    <p class="au-sub au-in" style="--d: 2">Ruang aman untuk setiap ceritamu. Masuk untuk melanjutkan pendampinganmu.</p>

    {{-- Pesan sukses (mis. setelah atur ulang kata sandi) --}}
    @if (session('status'))
        <div class="au-alert au-alert-ok au-in" style="--d: 3" role="status">
            <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0" />{{ session('status') }}
        </div>
    @endif

    {{-- Pesan galat login --}}
    @if ($errors->any())
        <div class="au-alert au-alert-error" role="alert" data-auth-error>
            <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />{{ $errors->first() }}
        </div>
    @endif

    {{-- Formulir masuk --}}
    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" novalidate data-auth-form>
        @csrf
        <div class="au-field au-in" style="--d: 3">
            <label for="email" class="label">Email</label>
            <div class="relative">
                <x-icon name="mail" class="field-icon" />
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    maxlength="255"
                    required
                    autofocus
                    placeholder="nama@smkwikrama.sch.id"
                    data-watch="look"
                    class="input input-with-icon @error('email') input-error @enderror"
                />
            </div>
        </div>

        <div class="au-field au-in" style="--d: 4">
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="label !mb-0">Kata sandi</label>
                <a href="{{ route('password.request') }}" class="au-link text-[13px]">Lupa kata sandi?</a>
            </div>
            <x-password-input id="password" name="password" data-watch="shy" />
            <p class="au-caps" data-caps hidden><x-icon name="alert" class="size-3.5" />Caps Lock aktif</p>
        </div>

        <label class="au-check au-in" style="--d: 5">
            <input type="checkbox" name="remember" value="1" class="peer sr-only" @checked(old('remember')) />
            <span class="au-check-box"><x-icon name="check" class="size-3.5" /></span>
            Ingat saya di perangkat ini
        </label>

        <div class="au-in space-y-3 pt-1" style="--d: 6">
            <button type="submit" class="au-submit" data-submit>
                <span class="au-submit-label">Masuk</span>
                <span class="au-spinner" aria-hidden="true"></span>
                <x-icon name="arrow-right" class="au-submit-arrow size-4.5" />
            </button>

            <div class="au-divider"><span>atau</span></div>

            <a href="{{ route('register') }}" class="au-secondary">
                <x-icon name="user" class="size-4.5" />Buat akun siswa baru
            </a>
        </div>
    </form>

    <div class="au-note au-in" style="--d: 7">
        <span class="au-note-icon"><x-icon name="shield-check" class="size-4.5" /></span>
        <p>
            <b class="text-ink-900">Satu akun, akses yang tepat</b> — tampilan siswa atau Guru BK dikenali otomatis dari
            akunmu.
        </p>
    </div>

    <p class="au-in text-ink-500 mt-5 text-center text-xs" style="--d: 8">
        Kesulitan masuk? Hubungi Guru BK atau admin sekolah.
    </p>
</x-layouts.auth-sky>
