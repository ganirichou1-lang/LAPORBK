{{-- Halaman daftar akun siswa (progres kelengkapan, kekuatan sandi, maskot). --}}
<x-layouts.auth-sky
    title="Daftar akun siswa"
    :wide="true"
    mood="wave"
    :panel-title="['Mulai.', 'Bercerita.', 'Bertumbuh.']"
    panel-text="Satu akun untuk konsultasi, laporan rahasia, dan memantau setiap tindak lanjut."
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

    <h1 class="au-title au-in" style="--d: 1">Buat akun siswa</h1>
    <p class="au-sub au-in" style="--d: 2">Lengkapi data sekolahmu untuk mulai berkonsultasi dengan Guru BK.</p>

    {{-- Progres pengisian --}}
    <div class="au-progress au-in" style="--d: 3" data-progress>
        <div class="flex items-center justify-between text-xs font-semibold">
            <span class="text-ink-600">Kelengkapan data</span>
            <span class="text-brand-700" data-progress-label>0 dari 6</span>
        </div>
        <div class="au-progress-track"><span class="au-progress-bar" data-progress-bar></span></div>
    </div>

    {{-- Pesan galat validasi --}}
    @if ($errors->any())
        <div class="au-alert au-alert-error" role="alert" data-auth-error>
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

    {{-- Formulir pendaftaran --}}
    <form method="POST" action="{{ route('register.store') }}" class="mt-5 space-y-4" novalidate data-auth-form>
        @csrf

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="au-field au-in" style="--d: 4">
                <label for="nis" class="label">NIS</label>
                <input
                    id="nis"
                    name="nis"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="10"
                    value="{{ old('nis') }}"
                    required
                    placeholder="Nomor Induk Siswa"
                    data-watch="look"
                    data-digits
                    data-track
                    class="input @error('nis') input-error @enderror"
                />
                <x-field-error name="nis" />
            </div>
            <div class="au-field au-in" style="--d: 5">
                <label for="rombel" class="label">Rombel / Kelas</label>
                <input
                    id="rombel"
                    name="rombel"
                    type="text"
                    maxlength="20"
                    value="{{ old('rombel') }}"
                    required
                    placeholder="Contoh: XI PPLG 3"
                    data-watch="look"
                    data-uppercase
                    data-track
                    class="input @error('rombel') input-error @enderror"
                />
                <x-field-error name="rombel" />
            </div>
        </div>

        <div class="au-field au-in" style="--d: 6">
            <label for="name" class="label">Nama lengkap</label>
            <input
                id="name"
                name="name"
                type="text"
                maxlength="255"
                autocomplete="name"
                value="{{ old('name') }}"
                required
                placeholder="Nama lengkap sesuai data sekolah"
                data-watch="look"
                data-track
                data-greet
                class="input @error('name') input-error @enderror"
            />
            <x-field-error name="name" />
        </div>

        <div class="au-field au-in" style="--d: 7">
            <label for="email" class="label">Email aktif</label>
            <div class="relative">
                <x-icon name="mail" class="field-icon" />
                <input
                    id="email"
                    name="email"
                    type="email"
                    maxlength="255"
                    autocomplete="email"
                    value="{{ old('email') }}"
                    required
                    placeholder="nama@smkwikrama.sch.id"
                    data-watch="look"
                    data-track
                    data-email
                    class="input input-with-icon @error('email') input-error @enderror"
                />
                <span class="au-valid" data-valid-icon aria-hidden="true"
                    ><x-icon name="check" class="size-3.5"
                /></span>
            </div>
            <x-field-error name="email" />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="au-field au-in" style="--d: 8">
                <label for="password" class="label">Kata sandi</label>
                <x-password-input
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    minlength="8"
                    data-watch="shy"
                    data-track
                    data-strength-source
                />
                <div class="au-strength" data-strength aria-live="polite">
                    <div class="au-strength-bars"><span></span><span></span><span></span><span></span></div>
                    <span class="au-strength-label" data-strength-label>Belum diisi</span>
                </div>
                <x-field-error name="password" />
            </div>
            <div class="au-field au-in" style="--d: 9">
                <label for="password_confirmation" class="label">Ulangi kata sandi</label>
                <x-password-input
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    placeholder="Ketik ulang sandi"
                    minlength="8"
                    data-watch="shy"
                    data-track
                    data-confirm-source
                />
                <p class="au-match" data-match aria-live="polite"></p>
            </div>
        </div>
        <p class="au-caps" data-caps hidden><x-icon name="alert" class="size-3.5" />Caps Lock aktif</p>

        <div class="au-note au-in !mt-5" style="--d: 10">
            <span class="au-note-icon"><x-icon name="shield-check" class="size-4.5" /></span>
            {{-- prettier-ignore --}}
            <p>Data akun hanya dipakai untuk menghubungkanmu dengan layanan Ruang BK SMK Wikrama Bogor. Akun Guru BK dibuat oleh admin sekolah dan tidak dapat didaftarkan dari halaman ini.</p>
        </div>

        <div class="au-in space-y-3 pt-1" style="--d: 11">
            <button type="submit" class="au-submit" data-submit>
                <span class="au-submit-label">Daftar sebagai siswa</span>
                <span class="au-spinner" aria-hidden="true"></span>
                <x-icon name="arrow-right" class="au-submit-arrow size-4.5" />
            </button>
            <p class="text-ink-600 text-center text-sm">
                Sudah punya akun? <a href="{{ route('login') }}" class="au-link">Masuk di sini</a>
            </p>
        </div>
    </form>
</x-layouts.auth-sky>
