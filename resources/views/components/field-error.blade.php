{{-- Komponen <x-field-error>: pesan galat validasi di bawah kolom. --}}
@props(['name'])
@error($name)
    <p class="error" role="alert">{{ $message }}</p>
@enderror
