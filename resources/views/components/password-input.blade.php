{{-- Komponen <x-password-input>: kolom kata sandi dengan tombol tampilkan/sembunyikan. --}}
@props(['id' => 'password', 'name' => 'password', 'autocomplete' => 'current-password', 'placeholder' => 'Masukkan kata sandi', 'minlength' => null])
<div class="relative">
    <x-icon name="lock" class="field-icon" />
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="password"
        autocomplete="{{ $autocomplete }}"
        required
        @if ($minlength) minlength="{{ $minlength }}" @endif
        placeholder="{{ $placeholder }}"
        {{ $attributes->class(['input input-with-icon pr-12', 'input-error' => $errors->has($name)]) }}
    />
    <button
        type="button"
        data-toggle-password="{{ $id }}"
        aria-label="Tampilkan kata sandi"
        aria-pressed="false"
        class="text-ink-400 hover:text-ink-700 absolute inset-y-0 right-0 grid w-12 place-items-center"
    >
        <x-icon name="eye" data-eye-open />
        <x-icon name="eye-off" data-eye-closed class="hidden" />
    </button>
</div>
