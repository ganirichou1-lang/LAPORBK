{{-- Formulir ubah jadwal konsultasi (Guru BK). Tersembunyi sampai tombol [data-toggle-target="{{ $formId }}"] diklik.
     Dipakai di halaman Pengajuan konsultasi, Atur jadwal (sesi yang sudah diterima), dan Ruang chat.
     Variabel: $consultation (Konsultasi), $formId (id unik form di halaman). --}}
<form
    id="{{ $formId }}"
    method="POST"
    action="{{ route('consultations.update', $consultation) }}"
    class="bg-surface mt-3 hidden gap-3 rounded-xl p-3.5"
    data-reschedule
>
    @csrf
    @method('PATCH')
    {{-- Status tidak berubah; yang diubah hanya jadwalnya. --}}
    <input type="hidden" name="status_konsultasi" value="{{ $consultation->status_konsultasi->value }}" />

    <div class="grid grid-cols-2 gap-2.5">
        <div>
            <label class="label" for="{{ $formId }}-tanggal">Tanggal baru</label>
            <input
                id="{{ $formId }}-tanggal"
                type="date"
                name="tanggal"
                required
                min="{{ now()->toDateString() }}"
                value="{{ $consultation->jadwal_konsultasi?->toDateString() }}"
                class="input min-h-11"
            />
        </div>
        <div>
            <label class="label" for="{{ $formId }}-jam">Jam baru</label>
            <select id="{{ $formId }}-jam" name="jam" required class="input min-h-11">
                @foreach (config('bk.slots') as $time)
                    <option value="{{ $time }}" @selected($consultation->jadwal_konsultasi?->format('H:i') === $time)>
                        {{ str_replace(':', '.', $time) }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div>
        <label class="label" for="{{ $formId }}-alasan">
            Alasan perubahan <span class="text-ink-400 font-normal">(opsional)</span>
        </label>
        <input
            id="{{ $formId }}-alasan"
            name="alasan_perubahan"
            maxlength="200"
            placeholder="Contoh: Ada rapat mendadak"
            class="input min-h-11"
        />
    </div>

    <p class="text-ink-500 text-xs">Siswa akan menerima notifikasi berisi jadwal baru dan alasannya.</p>

    <button type="submit" class="btn-primary btn-sm btn-block">Simpan jadwal</button>
</form>
