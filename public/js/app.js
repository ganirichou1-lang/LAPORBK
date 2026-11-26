/* Ruang BK - SMK Wikrama Bogor */
(() => {

/* --- password-toggle.js --- */
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-toggle-password]');

    if (!toggle) return;

    const input = document.getElementById(toggle.getAttribute('data-toggle-password'));

    if (!input) return;

    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(reveal));
    toggle.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    toggle.querySelector('[data-eye-open]')?.classList.toggle('hidden', reveal);
    toggle.querySelector('[data-eye-closed]')?.classList.toggle('hidden', !reveal);
});


/* --- chat.js --- */
// Ruang chat: gulir ke pesan terbaru dan ambil pesan baru secara berkala.
const room = document.querySelector('[data-chat]');

if (room) {
    const list = room.querySelector('[data-chat-list]');
    const url = room.dataset.pollUrl;
    let lastId = Number(room.dataset.lastId || 0);
    let closed = room.dataset.closed === '1';

    const scrollToEnd = (smooth = false) => {
        list.scrollTo({ top: list.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
        window.scrollTo({ top: document.body.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
    };

    const bubble = ({ mine, text, time }) => {
        const row = document.createElement('div');
        row.className = `flex flex-col ${mine ? 'items-end' : 'items-start'}`;

        const body = document.createElement('div');
        body.className = `bubble ${mine ? 'bubble-out' : 'bubble-in'}`;
        body.textContent = text;

        const stamp = document.createElement('span');
        stamp.className = 'mt-1 px-1 text-[11px] text-ink-400';
        stamp.textContent = time ?? '';

        row.append(body, stamp);

        return row;
    };

    const poll = async () => {
        if (closed || document.hidden) return;

        try {
            const response = await fetch(`${url}?after=${lastId}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!response.ok) return;

            const data = await response.json();

            if (data.messages.length) {
                const nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 120;
                list.querySelector('[data-chat-empty]')?.remove();
                data.messages.forEach((message) => {
                    list.appendChild(bubble(message));
                    lastId = Math.max(lastId, message.id);
                });
                if (nearBottom) scrollToEnd(true);
            }

            if (data.closed && !closed) {
                closed = true;
                window.location.reload();
            }
        } catch (error) {
            // Jaringan sempat terputus; coba lagi pada putaran berikutnya.
        }
    };

    scrollToEnd();
    window.setInterval(poll, 6000);
    document.addEventListener('visibilitychange', () => !document.hidden && poll());
}


/* --- schedule-picker.js --- */
// Pemilih jadwal pada formulir pengajuan konsultasi: kalender + slot jam per Guru BK.
const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const DAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const pad = (n) => String(n).padStart(2, '0');
const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const parse = (s) => {
    const [y, m, d] = s.split('-').map(Number);

    return new Date(y, m - 1, d);
};

const root = document.querySelector('[data-schedule-picker]');

if (root) {
    const teacherSelect = document.querySelector(root.dataset.teacher);
    const dateInput = root.querySelector('[data-date-input]');
    const timeInput = root.querySelector('[data-time-input]');
    const grid = root.querySelector('[data-calendar-grid]');
    const title = root.querySelector('[data-calendar-title]');
    const slotBox = root.querySelector('[data-slot-box]');
    const slotHint = root.querySelector('[data-slot-hint]');
    const summary = root.querySelector('[data-summary]');

    const min = parse(root.dataset.min);
    const max = parse(root.dataset.max);
    const working = JSON.parse(root.dataset.working || '[1,2,3,4,5]');
    let view = parse(dateInput.value || root.dataset.min);
    view.setDate(1);

    const isoDow = (d) => (d.getDay() === 0 ? 7 : d.getDay());
    const selectable = (d) => d >= min && d <= max && working.includes(isoDow(d));

    const renderSummary = () => {
        if (!summary) return;
        if (dateInput.value && timeInput.value) {
            const d = parse(dateInput.value);
            summary.textContent = `${d.getDate()} ${MONTHS[d.getMonth()]} ${d.getFullYear()} · ${timeInput.value.replace(':', '.')}`;
        } else {
            summary.textContent = 'Belum dipilih';
        }
    };

    const renderCalendar = () => {
        title.textContent = `${MONTHS[view.getMonth()]} ${view.getFullYear()}`;
        grid.replaceChildren();

        DAYS.forEach((label) => {
            const cell = document.createElement('div');
            cell.className = 'pb-1 text-center text-[11px] font-semibold text-ink-400';
            cell.textContent = label;
            grid.appendChild(cell);
        });

        const first = new Date(view.getFullYear(), view.getMonth(), 1);
        const offset = isoDow(first) - 1;
        const total = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();

        for (let i = 0; i < offset; i++) grid.appendChild(document.createElement('div'));

        for (let day = 1; day <= total; day++) {
            const date = new Date(view.getFullYear(), view.getMonth(), day);
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'cal-day';
            button.textContent = String(day);
            button.disabled = !selectable(date);
            button.setAttribute('aria-label', `${day} ${MONTHS[view.getMonth()]} ${view.getFullYear()}`);

            if (iso(date) === iso(new Date())) button.classList.add('cal-day-today');
            if (iso(date) === dateInput.value) button.setAttribute('aria-pressed', 'true');

            button.addEventListener('click', () => selectDate(date));
            grid.appendChild(button);
        }

        root.querySelector('[data-prev]').disabled = view <= new Date(min.getFullYear(), min.getMonth(), 1);
        root.querySelector('[data-next]').disabled = view >= new Date(max.getFullYear(), max.getMonth(), 1);
    };

    const renderSlots = (slots) => {
        slotBox.replaceChildren();

        slots.forEach((slot) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'slot';
            button.textContent = slot.label;
            button.disabled = !slot.available;
            button.setAttribute('aria-pressed', String(timeInput.value === slot.time));
            button.addEventListener('click', () => {
                timeInput.value = slot.time;
                slotBox.querySelectorAll('.slot').forEach((el) => el.setAttribute('aria-pressed', 'false'));
                button.setAttribute('aria-pressed', 'true');
                renderSummary();
            });
            slotBox.appendChild(button);
        });

        if (!slots.some((s) => s.available)) {
            slotHint.textContent = 'Semua jam pada tanggal ini sudah terisi. Coba tanggal lain.';
        } else {
            slotHint.textContent = 'Pilih jam yang masih tersedia.';
        }
    };

    const loadSlots = async () => {
        timeInput.value = timeInput.value && root.dataset.restoring === '1' ? timeInput.value : '';
        root.dataset.restoring = '0';
        renderSummary();

        if (!teacherSelect?.value) {
            slotBox.replaceChildren();
            slotHint.textContent = 'Pilih Guru BK terlebih dahulu untuk melihat jam yang tersedia.';

            return;
        }

        if (!dateInput.value) {
            slotBox.replaceChildren();
            slotHint.textContent = 'Pilih tanggal untuk melihat jam yang tersedia.';

            return;
        }

        slotHint.textContent = 'Memuat jam tersedia…';

        try {
            const query = new URLSearchParams({ id_guru_bk: teacherSelect.value, tanggal: dateInput.value });
            const response = await fetch(`${root.dataset.slotsUrl}?${query}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!response.ok) throw new Error('gagal');

            renderSlots((await response.json()).slots);
        } catch (error) {
            slotBox.replaceChildren();
            slotHint.textContent = 'Jam tidak dapat dimuat. Periksa koneksi lalu pilih ulang tanggal.';
        }
    };

    const selectDate = (date) => {
        dateInput.value = iso(date);
        timeInput.value = '';
        renderCalendar();
        loadSlots();
    };

    root.querySelector('[data-prev]').addEventListener('click', () => {
        view = new Date(view.getFullYear(), view.getMonth() - 1, 1);
        renderCalendar();
    });

    root.querySelector('[data-next]').addEventListener('click', () => {
        view = new Date(view.getFullYear(), view.getMonth() + 1, 1);
        renderCalendar();
    });

    teacherSelect?.addEventListener('change', () => {
        timeInput.value = '';
        loadSlots();
    });

    root.dataset.restoring = timeInput.value ? '1' : '0';
    renderCalendar();
    loadSlots();
}


/* --- enhancements.js --- */
// Konfirmasi untuk aksi yang tidak bisa dibatalkan (form dengan data-confirm).
document.addEventListener('submit', (event) => {
    const message = event.target.closest?.('form[data-confirm]')?.dataset.confirm;

    if (message && !window.confirm(message)) event.preventDefault();
});

// Mencegah kirim ganda: tombol submit dinonaktifkan setelah formulir valid dikirim.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-allow-resubmit')) return;

    // Biarkan browser menjalankan validasi bawaan dulu.
    requestAnimationFrame(() => {
        if (event.defaultPrevented) return;

        form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
            if (button.hasAttribute('data-keep-enabled')) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        });
    });
});

// Memulihkan tombol saat halaman dimuat dari cache riwayat (tombol "kembali").
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;

    document.querySelectorAll('button[aria-busy="true"]').forEach((button) => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
    });
});

// Textarea tumbuh mengikuti isi.
document.addEventListener('input', (event) => {
    const area = event.target.closest?.('textarea[data-autogrow]');

    if (!area) return;

    area.style.height = 'auto';
    area.style.height = `${Math.min(area.scrollHeight, 160)}px`;
});

// Kirim pesan dengan Enter (Shift+Enter = baris baru).
document.addEventListener('keydown', (event) => {
    const area = event.target.closest?.('textarea[data-submit-on-enter]');

    if (!area || event.key !== 'Enter' || event.shiftKey || event.isComposing) return;

    event.preventDefault();

    if (area.value.trim() !== '') area.form?.requestSubmit();
});

// Pemilih status online Guru BK: kirim formulir saat saklar diubah.
document.addEventListener('change', (event) => {
    const toggle = event.target.closest?.('[data-autosubmit]');

    if (toggle) toggle.form?.requestSubmit();
});

// Penghitung "n dipilih" pada kelompok chip kategori.
const refreshChipCount = (group) => {
    const counter = group.querySelector('[data-chip-count]');

    if (counter) counter.textContent = `${group.querySelectorAll('input[type="checkbox"]:checked').length} dipilih`;
};

document.addEventListener('change', (event) => {
    const group = event.target.closest?.('[data-chip-group]');

    if (group) refreshChipCount(group);
});

document.querySelectorAll('[data-chip-group]').forEach(refreshChipCount);


})();
