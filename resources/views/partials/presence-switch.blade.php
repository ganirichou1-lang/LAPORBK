@php($online = $online ?? false)
<form method="POST" action="{{ route('profile.presence') }}" data-allow-resubmit>
    @csrf @method('PATCH')
    <input type="hidden" name="status_online" value="offline">
    <label class="relative inline-flex cursor-pointer items-center" title="Ubah status online">
        <input type="checkbox" name="status_online" value="online" role="switch" class="peer sr-only" data-autosubmit
               aria-label="Siap mendampingi" @checked($online)>
        <span class="h-7 w-12 rounded-full bg-ink-300 transition peer-checked:bg-brand-600 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-500/25"></span>
        <span class="absolute left-0.5 top-0.5 size-6 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
    </label>
    <noscript><button type="submit" class="btn-soft btn-sm ml-2">Simpan</button></noscript>
</form>
