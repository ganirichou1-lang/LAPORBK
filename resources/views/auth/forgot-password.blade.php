{{-- Halaman lupa kata sandi: kirim tautan atur ulang ke email. --}}
<x-layouts.auth title="Lupa kata sandi">
    <x-logo :href="route('welcome')" class="self-start" />

    <div class="sm:border-line mt-9 sm:mt-8 sm:rounded-3xl sm:border sm:bg-white sm:p-8 sm:shadow-[0_24px_60px_-36px_rgba(26,33,80,0.35)]">
        <h1 class="text-ink-900 text-[28px] leading-[1.15] font-bold tracking-tight">Atur ulang kata sandi</h1>
        <p class="muted mt-2.5 text-sm">
            Masukkan email akunmu. Kami akan mengirim tautan untuk membuat kata sandi baru.
        </p>

        @if (session('status'))
            <div
                class="mt-5 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                role="status"
            >
                <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0" />{{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-4" novalidate>
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <div class="relative">
                    <x-icon name="mail" class="field-icon" />
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        maxlength="255"
                        required
                        autofocus
                        placeholder="nama@smkwikrama.sch.id"
                        class="input input-with-icon @error('email') input-error @enderror"
                    />
                </div>
                <x-field-error name="email" />
            </div>
            <button type="submit" class="btn-primary btn-block">Kirim tautan atur ulang</button>
        </form>

        <p class="text-ink-600 mt-6 text-center text-sm">
            <a
                href="{{ route('login') }}"
                class="text-brand-600 hover:text-brand-800 inline-flex items-center gap-1.5 font-semibold"
            ><x-icon name="arrow-left" class="size-4" />Kembali ke halaman masuk</a>
        </p>
    </div>
    <p class="text-ink-500 mt-6 text-center text-xs">Tidak menerima email? Hubungi admin sekolah.</p>
</x-layouts.auth>
