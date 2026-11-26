<x-layouts.auth title="Masuk">
    <x-logo :href="route('welcome')" class="self-start" />

    <div class="mt-9 sm:mt-8 sm:rounded-3xl sm:border sm:border-line sm:bg-white sm:p-8 sm:shadow-[0_24px_60px_-36px_rgba(26,33,80,0.35)]">
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-tight text-ink-900">Ruang aman untuk setiap ceritamu.</h1>
        <p class="muted mt-2.5 text-sm">Masuk untuk memulai konsultasi dan melanjutkan pendampinganmu.</p>

        @if (session('status'))
            <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0" />{{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />{{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-4" novalidate>
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <div class="relative">
                    <x-icon name="mail" class="field-icon" />
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" maxlength="255" required autofocus
                           placeholder="nama@smkwikrama.sch.id" class="input input-with-icon @error('email') input-error @enderror">
                </div>
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between">
                    <label for="password" class="label !mb-0">Kata sandi</label>
                    <a href="{{ route('password.request') }}" class="text-[13px] font-semibold text-brand-600 hover:text-brand-800">Lupa kata sandi?</a>
                </div>
                <x-password-input id="password" name="password" />
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-600">
                <input type="checkbox" name="remember" value="1" class="size-4.5 rounded border-line accent-brand-600">
                Ingat saya di perangkat ini
            </label>

            <button type="submit" class="btn-primary btn-block">
                Masuk <x-icon name="arrow-right" class="size-4.5" />
            </button>
        </form>

        <div class="mt-6 flex items-start gap-3 rounded-2xl bg-brand-50 p-4">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-brand-600"><x-icon name="shield-check" /></span>
            <div>
                <p class="text-sm font-semibold text-ink-900">Satu akun, akses yang tepat</p>
                <p class="muted mt-0.5">Tampilan siswa atau Guru BK dikenali otomatis dari akun sekolahmu.</p>
            </div>
        </div>
    </div>

    <div class="mt-auto pt-8 text-center sm:mt-6 sm:pt-0">
        <p class="flex items-center justify-center gap-1.5 text-xs text-ink-500"><x-icon name="lock" class="size-3.5" />Dilindungi privasi, kami menjaga kerahasiaanmu.</p>
        <p class="mt-3 text-sm text-ink-600">Belum punya akun siswa? <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-800">Daftar di sini</a></p>
        <p class="mt-1 text-xs text-ink-500">Kesulitan masuk? Hubungi admin sekolah.</p>
    </div>
</x-layouts.auth>
