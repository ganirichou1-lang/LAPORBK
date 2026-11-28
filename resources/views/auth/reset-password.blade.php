{{-- Halaman membuat kata sandi baru dari tautan email. --}}
<x-layouts.auth title="Kata sandi baru">
    <x-logo :href="route('welcome')" class="self-start" />

    <div class="sm:border-line mt-9 sm:mt-8 sm:rounded-3xl sm:border sm:bg-white sm:p-8 sm:shadow-[0_24px_60px_-36px_rgba(26,33,80,0.35)]">
        <h1 class="text-ink-900 text-[28px] leading-[1.15] font-bold tracking-tight">Buat kata sandi baru</h1>
        <p class="muted mt-2.5 text-sm">Pilih kata sandi yang kuat dan mudah kamu ingat.</p>

        @if ($errors->any())
            <div
                class="mt-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
                role="alert"
            >
                <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                <ul class="list-inside list-disc">
                    @foreach (collect($errors->all())->unique() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="mt-7 space-y-4" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}" />
            <div>
                <label for="email" class="label">Email</label>
                <div class="relative">
                    <x-icon name="mail" class="field-icon" />
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $email) }}"
                        autocomplete="username"
                        required
                        class="input input-with-icon"
                    />
                </div>
            </div>
            <div>
                <label for="password" class="label">Kata sandi baru</label>
                <x-password-input
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    minlength="8"
                />
            </div>
            <div>
                <label for="password_confirmation" class="label">Ulangi kata sandi baru</label>
                <x-password-input
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    placeholder="Ketik ulang"
                    minlength="8"
                />
            </div>
            <button type="submit" class="btn-primary btn-block">Simpan kata sandi baru</button>
        </form>
    </div>
</x-layouts.auth>
