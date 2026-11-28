// Pemilih jadwal pada formulir pengajuan konsultasi: kalender + slot jam per Guru BK.
const MONTHS = [
    "Januari",
    "Februari",
    "Maret",
    "April",
    "Mei",
    "Juni",
    "Juli",
    "Agustus",
    "September",
    "Oktober",
    "November",
    "Desember",
];
const DAYS = ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"];

// Membantu mengubah tanggal ke format yang dipakai formulir.
const pad = (n) => String(n).padStart(2, "0");
const iso = (d) =>
    `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const parse = (s) => {
    const [y, m, d] = s.split("-").map(Number);

    return new Date(y, m - 1, d);
};

const root = document.querySelector("[data-schedule-picker]");

if (root) {
    const teacherSelect = document.querySelector(root.dataset.teacher);
    const dateInput = root.querySelector("[data-date-input]");
    const timeInput = root.querySelector("[data-time-input]");
    const grid = root.querySelector("[data-calendar-grid]");
    const title = root.querySelector("[data-calendar-title]");
    const slotBox = root.querySelector("[data-slot-box]");
    const slotHint = root.querySelector("[data-slot-hint]");
    const summary = root.querySelector("[data-summary]");

    // Batas tanggal yang boleh dipilih, hari kerja (1=Senin … 7=Minggu), dan bulan yang sedang ditampilkan.
    const min = parse(root.dataset.min);
    const max = parse(root.dataset.max);
    const working = JSON.parse(root.dataset.working || "[1,2,3,4,5]");
    let view = parse(dateInput.value || root.dataset.min);
    view.setDate(1);

    // Memeriksa hari kerja dan batas tanggal yang boleh dipilih.
    const isoDow = (d) => (d.getDay() === 0 ? 7 : d.getDay());
    const selectable = (d) =>
        d >= min && d <= max && working.includes(isoDow(d));

    // Menampilkan ringkasan tanggal & jam yang dipilih.
    const renderSummary = () => {
        if (!summary) return;
        if (dateInput.value && timeInput.value) {
            const d = parse(dateInput.value);
            summary.textContent = `${d.getDate()} ${MONTHS[d.getMonth()]} ${d.getFullYear()} · ${timeInput.value.replace(":", ".")}`;
        } else {
            summary.textContent = "Belum dipilih";
        }
    };

    // Menggambar kalender bulan yang sedang ditampilkan (tanggal di luar batas dinonaktifkan).
    const renderCalendar = () => {
        title.textContent = `${MONTHS[view.getMonth()]} ${view.getFullYear()}`;
        grid.replaceChildren();

        DAYS.forEach((label) => {
            const cell = document.createElement("div");
            cell.className =
                "pb-1 text-center text-[11px] font-semibold text-ink-400";
            cell.textContent = label;
            grid.appendChild(cell);
        });

        const first = new Date(view.getFullYear(), view.getMonth(), 1);
        const offset = isoDow(first) - 1;
        const total = new Date(
            view.getFullYear(),
            view.getMonth() + 1,
            0,
        ).getDate();

        for (let i = 0; i < offset; i++)
            grid.appendChild(document.createElement("div"));

        for (let day = 1; day <= total; day++) {
            const date = new Date(view.getFullYear(), view.getMonth(), day);
            const button = document.createElement("button");
            button.type = "button";
            button.className = "cal-day";
            button.textContent = String(day);
            button.disabled = !selectable(date);
            button.setAttribute(
                "aria-label",
                `${day} ${MONTHS[view.getMonth()]} ${view.getFullYear()}`,
            );

            if (iso(date) === iso(new Date()))
                button.classList.add("cal-day-today");
            if (iso(date) === dateInput.value)
                button.setAttribute("aria-pressed", "true");

            button.addEventListener("click", () => selectDate(date));
            grid.appendChild(button);
        }

        root.querySelector("[data-prev]").disabled =
            view <= new Date(min.getFullYear(), min.getMonth(), 1);
        root.querySelector("[data-next]").disabled =
            view >= new Date(max.getFullYear(), max.getMonth(), 1);
    };

    // Menampilkan tombol slot jam beserta keterangan jam yang diblokir Guru BK.
    const renderSlots = (slots, blocked = []) => {
        slotBox.replaceChildren();

        slots.forEach((slot) => {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "slot";
            button.textContent = slot.label;
            button.disabled = !slot.available;
            button.setAttribute(
                "aria-pressed",
                String(timeInput.value === slot.time),
            );
            button.addEventListener("click", () => {
                timeInput.value = slot.time;
                slotBox
                    .querySelectorAll(".slot")
                    .forEach((el) => el.setAttribute("aria-pressed", "false"));
                button.setAttribute("aria-pressed", "true");
                renderSummary();
            });
            slotBox.appendChild(button);
        });

        const blockedNote = blocked.length
            ? ` Guru BK tidak tersedia: ${blocked.join("; ")}.`
            : "";

        if (!slots.some((s) => s.available)) {
            slotHint.textContent =
                (blocked.length
                    ? "Tidak ada jam tersedia pada tanggal ini."
                    : "Semua jam pada tanggal ini sudah terisi. Coba tanggal lain.") +
                blockedNote;
        } else {
            slotHint.textContent =
                "Pilih jam yang masih tersedia." + blockedNote;
        }
    };

    // Mengambil slot jam dari server untuk Guru BK & tanggal terpilih.
    const loadSlots = async () => {
        timeInput.value =
            timeInput.value && root.dataset.restoring === "1"
                ? timeInput.value
                : "";
        root.dataset.restoring = "0";
        renderSummary();

        if (!teacherSelect?.value) {
            slotBox.replaceChildren();
            slotHint.textContent =
                "Pilih Guru BK terlebih dahulu untuk melihat jam yang tersedia.";

            return;
        }

        if (!dateInput.value) {
            slotBox.replaceChildren();
            slotHint.textContent =
                "Pilih tanggal untuk melihat jam yang tersedia.";

            return;
        }

        slotHint.textContent = "Memuat jam tersedia…";

        try {
            const query = new URLSearchParams({
                id_guru_bk: teacherSelect.value,
                tanggal: dateInput.value,
            });
            const response = await fetch(`${root.dataset.slotsUrl}?${query}`, {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                credentials: "same-origin",
            });

            if (!response.ok) throw new Error("gagal");

            const payload = await response.json();
            renderSlots(payload.slots, payload.blocked ?? []);
        } catch (error) {
            slotBox.replaceChildren();
            slotHint.textContent =
                "Jam tidak dapat dimuat. Periksa koneksi lalu pilih ulang tanggal.";
        }
    };

    // Memilih tanggal: jam di-reset, kalender digambar ulang, slot dimuat.
    const selectDate = (date) => {
        dateInput.value = iso(date);
        timeInput.value = "";
        renderCalendar();
        loadSlots();
    };

    // Tombol bulan sebelumnya / berikutnya.
    root.querySelector("[data-prev]").addEventListener("click", () => {
        view = new Date(view.getFullYear(), view.getMonth() - 1, 1);
        renderCalendar();
    });

    root.querySelector("[data-next]").addEventListener("click", () => {
        view = new Date(view.getFullYear(), view.getMonth() + 1, 1);
        renderCalendar();
    });

    teacherSelect?.addEventListener("change", () => {
        timeInput.value = "";
        loadSlots();
    });

    // Mulai: pertahankan jam lama (setelah validasi gagal), lalu gambar kalender & muat slot.
    root.dataset.restoring = timeInput.value ? "1" : "0";
    renderCalendar();
    loadSlots();
}
