/* Ruang BK - SMK Wikrama Bogor */
(() => {

/* --- password-toggle.js --- */
// Saat tombol ditekan, tampilkan atau sembunyikan isi kata sandi.
document.addEventListener("click", (event) => {
    const toggle = event.target.closest("[data-toggle-password]");

    if (!toggle) return;

    const input = document.getElementById(
        toggle.getAttribute("data-toggle-password"),
    );

    if (!input) return;

    const reveal = input.type === "password";
    input.type = reveal ? "text" : "password";
    toggle.setAttribute("aria-pressed", String(reveal));
    toggle.setAttribute(
        "aria-label",
        reveal ? "Sembunyikan kata sandi" : "Tampilkan kata sandi",
    );
    toggle.querySelector("[data-eye-open]")?.classList.toggle("hidden", reveal);
    toggle
        .querySelector("[data-eye-closed]")
        ?.classList.toggle("hidden", !reveal);
});


/* --- chat.js --- */
// Ruang chat: gulir ke pesan terbaru dan ambil pesan baru secara berkala.
const room = document.querySelector("[data-chat]");

if (room) {
    const list = room.querySelector("[data-chat-list]");
    const url = room.dataset.pollUrl;
    let lastId = Number(room.dataset.lastId || 0);
    let closed = room.dataset.closed === "1";

    // Menggulir daftar pesan & halaman ke paling bawah.
    const scrollToEnd = (smooth = false) => {
        list.scrollTo({
            top: list.scrollHeight,
            behavior: smooth ? "smooth" : "auto",
        });
        window.scrollTo({
            top: document.body.scrollHeight,
            behavior: smooth ? "smooth" : "auto",
        });
    };

    // Membuat elemen balon chat (kanan = pesan sendiri, kiri = lawan bicara).
    const bubble = ({ mine, text, time }) => {
        const row = document.createElement("div");
        row.className = `flex flex-col ${mine ? "items-end" : "items-start"}`;

        const body = document.createElement("div");
        body.className = `bubble ${mine ? "bubble-out" : "bubble-in"}`;
        body.textContent = text;

        const stamp = document.createElement("span");
        stamp.className = "mt-1 px-1 text-[11px] text-ink-400";
        stamp.textContent = time ?? "";

        row.append(body, stamp);

        return row;
    };

    // Mengambil pesan baru dan memuat ulang halaman jika sesi sudah ditutup.
    const poll = async () => {
        if (closed || document.hidden) return;

        try {
            const response = await fetch(`${url}?after=${lastId}`, {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                credentials: "same-origin",
            });

            if (!response.ok) return;

            const data = await response.json();

            if (data.messages.length) {
                const nearBottom =
                    list.scrollHeight - list.scrollTop - list.clientHeight <
                    120;
                list.querySelector("[data-chat-empty]")?.remove();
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

    // Mulai mengecek pesan baru setiap enam detik.
    scrollToEnd();
    window.setInterval(poll, 6000);
    document.addEventListener(
        "visibilitychange",
        () => !document.hidden && poll(),
    );
}


/* --- schedule-picker.js --- */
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


/* --- enhancements.js --- */
// Tampilkan/sembunyikan panel (mis. formulir ubah jadwal) lewat tombol [data-toggle-target="id-panel"].
document.addEventListener("click", (event) => {
    const button = event.target.closest?.("[data-toggle-target]");
    const target = button && document.getElementById(button.dataset.toggleTarget);

    if (!target) return;

    const open = target.classList.toggle("hidden") === false;
    target.classList.toggle("grid", open);
    button.setAttribute("aria-expanded", String(open));

    if (open) target.querySelector("input:not([type=hidden]), select")?.focus();
});

// Konfirmasi untuk aksi yang tidak bisa dibatalkan (form dengan data-confirm).
document.addEventListener("submit", (event) => {
    const message =
        event.target.closest?.("form[data-confirm]")?.dataset.confirm;

    if (message && !window.confirm(message)) event.preventDefault();
});

// Mencegah kirim ganda: tombol submit dinonaktifkan setelah formulir valid dikirim.
document.addEventListener("submit", (event) => {
    const form = event.target;

    if (
        !(form instanceof HTMLFormElement) ||
        form.hasAttribute("data-allow-resubmit")
    )
        return;

    // Biarkan browser menjalankan validasi bawaan dulu.
    requestAnimationFrame(() => {
        if (event.defaultPrevented) return;

        form.querySelectorAll(
            'button[type="submit"], button:not([type])',
        ).forEach((button) => {
            if (button.hasAttribute("data-keep-enabled")) return;
            button.disabled = true;
            button.setAttribute("aria-busy", "true");
        });
    });
});

// Memulihkan tombol saat halaman dimuat dari cache riwayat (tombol "kembali").
window.addEventListener("pageshow", (event) => {
    if (!event.persisted) return;

    document.querySelectorAll('button[aria-busy="true"]').forEach((button) => {
        button.disabled = false;
        button.removeAttribute("aria-busy");
    });
});

// Textarea tumbuh mengikuti isi.
document.addEventListener("input", (event) => {
    const area = event.target.closest?.("textarea[data-autogrow]");

    if (!area) return;

    area.style.height = "auto";
    area.style.height = `${Math.min(area.scrollHeight, 160)}px`;
});

// Kirim pesan dengan Enter (Shift+Enter = baris baru).
document.addEventListener("keydown", (event) => {
    const area = event.target.closest?.("textarea[data-submit-on-enter]");

    if (!area || event.key !== "Enter" || event.shiftKey || event.isComposing)
        return;

    event.preventDefault();

    if (area.value.trim() !== "") area.form?.requestSubmit();
});

// Pemilih status online Guru BK: kirim formulir saat saklar diubah.
document.addEventListener("change", (event) => {
    const toggle = event.target.closest?.("[data-autosubmit]");

    if (toggle) toggle.form?.requestSubmit();
});

// Dropdown ringan (details[data-dropdown]): tutup saat klik di luar atau menekan Escape.
document.addEventListener("click", (event) => {
    document
        .querySelectorAll("details[data-dropdown][open]")
        .forEach((menu) => {
            if (!menu.contains(event.target)) menu.removeAttribute("open");
        });
});

// Menekan Escape menutup semua dropdown yang terbuka.
document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;

    document
        .querySelectorAll("details[data-dropdown][open]")
        .forEach((menu) => {
            menu.removeAttribute("open");
            menu.querySelector("summary")?.focus();
        });
});

// Penghitung "n dipilih" pada kelompok chip kategori.
// Memperbarui label jumlah checkbox yang sedang dipilih dalam satu kelompok.
const refreshChipCount = (group) => {
    const counter = group.querySelector("[data-chip-count]");

    if (counter)
        counter.textContent = `${group.querySelectorAll('input[type="checkbox"]:checked').length} dipilih`;
};

// Perbarui penghitung setiap kali chip dicentang, dan sekali saat halaman dimuat.
document.addEventListener("change", (event) => {
    const group = event.target.closest?.("[data-chip-group]");

    if (group) refreshChipCount(group);
});

document.querySelectorAll("[data-chip-group]").forEach(refreshChipCount);


/* --- dashboard-charts.js --- */
// Menampilkan grafik laporan pada dashboard Guru BK.
// Data grafik dibaca dari elemen JSON yang terhubung ke setiap canvas.
window.addEventListener("load", () => {
    const canvases = document.querySelectorAll("canvas[data-chart]");

    if (!canvases.length || typeof window.Chart === "undefined") return;

    const brand = "#335ac2"; // --color-brand-600
    const brandSoft = "rgba(51, 90, 194, 0.10)";
    const ink = "#5b6478"; // teks sumbu
    const grid = "#eef1f6"; // garis bantu tipis

    window.Chart.defaults.font.family =
        '"Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif';
    window.Chart.defaults.color = ink;

    // Menentukan tampilan keterangan saat grafik disentuh.
    const tooltip = {
        backgroundColor: "#172033",
        padding: 10,
        cornerRadius: 8,
        displayColors: false,
        callbacks: {
            label: (context) =>
                `${context.parsed[context.chart.options.indexAxis === "y" ? "x" : "y"]} laporan`,
        },
    };

    // Membuat grafik untuk setiap area grafik pada halaman.
    canvases.forEach((canvas) => {
        const source = document.getElementById(canvas.dataset.chartSource);
        if (!source) return;

        let data;
        try {
            data = JSON.parse(source.textContent);
        } catch {
            return;
        }

        const isBar = canvas.dataset.chart === "bar";
        const valueAxis = {
            beginAtZero: true,
            ticks: { precision: 0 },
            grid: { color: grid },
            border: { display: false },
        };
        const labelAxis = { grid: { display: false }, border: { color: grid } };

        new window.Chart(canvas, {
            type: isBar ? "bar" : "line",
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: "Laporan",
                        data: data.values,
                        borderColor: brand,
                        backgroundColor: isBar ? brand : brandSoft,
                        borderWidth: isBar ? 0 : 2,
                        borderRadius: isBar ? 4 : 0,
                        borderSkipped: "start",
                        maxBarThickness: 22,
                        fill: !isBar,
                        tension: 0.3,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: "#fff",
                        pointBorderWidth: 2,
                    },
                ],
            },
            options: {
                indexAxis: isBar ? "y" : "x",
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: "index", intersect: false },
                plugins: { legend: { display: false }, tooltip },
                scales: isBar
                    ? { x: valueAxis, y: labelAxis }
                    : { x: labelAxis, y: valueAxis },
            },
        });
    });
});


/* --- landing.js --- */
// Interaksi & animasi halaman muka (landing page). Hanya aktif bila ada elemen [data-landing].
(() => {
    const root = document.querySelector("[data-landing]");
    if (!root) return;

    document.body.classList.remove("lp-no-js");

    const reduceMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;
    const finePointer = window.matchMedia(
        "(hover: hover) and (pointer: fine)",
    ).matches;
    // Membatasi nilai agar tetap berada dalam rentang yang ditentukan.
    const clamp = (value, min = 0, max = 1) =>
        Math.min(max, Math.max(min, value));

    // Menjalankan tugas gulir bersama agar halaman tetap ringan.
    const scrollTasks = [];
    let ticking = false;
    // Menjalankan seluruh tugas gulir yang sudah didaftarkan.
    const runScrollTasks = () => {
        scrollTasks.forEach((task) => task());
        ticking = false;
    };
    // Menjadwalkan tugas gulir satu kali per frame agar tidak berulang terlalu sering.
    const onScroll = () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(runScrollTasks);
        }
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", onScroll, { passive: true });

    /* ---------- Progres gulir, navigasi, tombol ke atas ---------- */
    const nav = root.querySelector("[data-nav]");
    const toTop = root.querySelector("[data-to-top]");
    scrollTasks.push(() => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        document.documentElement.style.setProperty(
            "--lp-scroll",
            String(max > 0 ? clamp(window.scrollY / max) : 0),
        );
        nav?.classList.toggle("is-scrolled", window.scrollY > 40);
        toTop?.classList.toggle("is-visible", window.scrollY > 900);
    });
    toTop?.addEventListener("click", () =>
        window.scrollTo({ top: 0, behavior: reduceMotion ? "auto" : "smooth" }),
    );

    // Tautan menu aktif sesuai bagian yang sedang terlihat.
    const navLinks = [...root.querySelectorAll("[data-nav-link]")];
    const sectionObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                navLinks.forEach((link) =>
                    link.classList.toggle(
                        "is-active",
                        link.getAttribute("href") === `#${entry.target.id}`,
                    ),
                );
            });
        },
        { rootMargin: "-45% 0px -50% 0px" },
    );
    navLinks.forEach((link) => {
        const section = document.querySelector(link.getAttribute("href"));
        if (section) sectionObserver.observe(section);
    });

    /* ---------- Menu ponsel ---------- */
    const menu = root.querySelector("[data-menu]");
    const menuButton = root.querySelector("[data-menu-toggle]");
    // Membuka atau menutup menu ponsel dan menyelaraskan status aksesibilitasnya.
    const setMenu = (open) => {
        menu?.classList.toggle("is-open", open);
        menuButton?.setAttribute("aria-expanded", String(open));
        menuButton?.classList.toggle("is-open", open);
        document.documentElement.style.overflow = open ? "hidden" : "";
    };
    menuButton?.addEventListener("click", () =>
        setMenu(!menu.classList.contains("is-open")),
    );
    menu?.querySelectorAll("a").forEach((link) =>
        link.addEventListener("click", () => setMenu(false)),
    );
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && menu?.classList.contains("is-open"))
            setMenu(false);
    });
    window
        .matchMedia("(min-width: 1024px)")
        .addEventListener("change", (event) => event.matches && setMenu(false));

    /* ---------- Muncul saat digulir ---------- */
    const revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add("is-visible");
                revealObserver.unobserve(entry.target);
            });
        },
        { rootMargin: "0px 0px -8% 0px", threshold: 0.12 },
    );
    root.querySelectorAll("[data-reveal]").forEach((el) =>
        revealObserver.observe(el),
    );

    /* ---------- Angka menghitung naik ---------- */
    // Memformat angka dengan pemisah ribuan sesuai lokal Indonesia.
    const formatNumber = (value) =>
        new Intl.NumberFormat("id-ID").format(value);
    const countObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                countObserver.unobserve(entry.target);

                const el = entry.target;
                const target = Number(el.dataset.count) || 0;
                const suffix = el.dataset.suffix ?? "";

                if (reduceMotion || target === 0) {
                    el.textContent = formatNumber(target) + suffix;

                    return;
                }

                const duration = 1600;
                const start = performance.now();
                // Memperbarui angka secara bertahap hingga mencapai nilai target.
                const step = (now) => {
                    const progress = clamp((now - start) / duration);
                    const eased = 1 - Math.pow(1 - progress, 4);
                    el.textContent =
                        formatNumber(Math.round(target * eased)) + suffix;
                    if (progress < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
            });
        },
        { threshold: 0.6 },
    );
    root.querySelectorAll("[data-count]").forEach((el) =>
        countObserver.observe(el),
    );

    /* ---------- Judul yang terisi warna kata demi kata ---------- */
    root.querySelectorAll("[data-fill]").forEach((heading) => {
        const words = [...heading.querySelectorAll(".lp-fill-word")];
        scrollTasks.push(() => {
            const rect = heading.getBoundingClientRect();
            const viewport = window.innerHeight;
            const progress = reduceMotion
                ? 1
                : clamp(
                      (viewport * 0.9 - rect.top) /
                          (rect.height + viewport * 0.45),
                  );
            const lit = Math.round(progress * words.length);
            words.forEach((word, index) =>
                word.classList.toggle("is-on", index < lit),
            );
        });
    });

    /* ---------- Garis alur yang terisi ---------- */
    root.querySelectorAll("[data-steps]").forEach((list) => {
        const steps = [...list.querySelectorAll(".lp-step")];
        scrollTasks.push(() => {
            const rect = list.getBoundingClientRect();
            const viewport = window.innerHeight;
            const progress = reduceMotion
                ? 1
                : clamp((viewport * 0.75 - rect.top) / (rect.height * 0.9));
            list.style.setProperty("--lp-steps", progress.toFixed(3));
            steps.forEach((step, index) =>
                step.classList.toggle(
                    "is-done",
                    progress >=
                        (steps.length === 1 ? 0 : index / (steps.length - 1)) -
                            0.02,
                ),
            );
        });
    });

    /* ---------- Parallax hero & kemiringan cincin kartu ---------- */
    const hero = root.querySelector("[data-hero]");
    const stage = root.querySelector("[data-ring]");
    if (hero && finePointer && !reduceMotion) {
        const layers = [...hero.querySelectorAll("[data-depth]")];
        hero.addEventListener("pointermove", (event) => {
            const rect = hero.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width;
            const y = (event.clientY - rect.top) / rect.height;
            hero.style.setProperty("--lp-mx", x.toFixed(3));
            hero.style.setProperty("--lp-my", y.toFixed(3));
            layers.forEach((layer) => {
                const depth = Number(layer.dataset.depth) || 0;
                layer.style.transform = `translate3d(${((x - 0.5) * depth).toFixed(1)}px, ${((y - 0.5) * depth * 0.6).toFixed(1)}px, 0)`;
            });
            stage?.style.setProperty(
                "--lp-tilt-x",
                `${(-4 + (y - 0.5) * -10).toFixed(2)}deg`,
            );
            stage?.style.setProperty(
                "--lp-tilt-z",
                `${((x - 0.5) * 4).toFixed(2)}deg`,
            );
        });
        hero.addEventListener("pointerleave", () => {
            layers.forEach((layer) => {
                layer.style.transform = "";
            });
            stage?.style.setProperty("--lp-tilt-x", "-4deg");
            stage?.style.setProperty("--lp-tilt-z", "0deg");
        });
    }

    // Saat hero sudah tidak terlihat, putaran cincin & awan dihentikan agar hemat baterai.
    if (hero) {
        new IntersectionObserver(([entry]) => {
            hero.style.setProperty(
                "--lp-play",
                entry.isIntersecting ? "running" : "paused",
            );
            hero.querySelectorAll(".lp-ring, .lp-cloud-layer").forEach((el) => {
                el.style.animationPlayState = entry.isIntersecting
                    ? ""
                    : "paused";
            });
        }).observe(hero);
    }

    /* ---------- Kartu miring, spotlight, tombol magnetik ---------- */
    if (finePointer && !reduceMotion) {
        root.querySelectorAll("[data-tilt]").forEach((card) => {
            card.addEventListener("pointermove", (event) => {
                const rect = card.getBoundingClientRect();
                const x = (event.clientX - rect.left) / rect.width - 0.5;
                const y = (event.clientY - rect.top) / rect.height - 0.5;
                card.style.setProperty("--rx", `${(-y * 7).toFixed(2)}deg`);
                card.style.setProperty("--ry", `${(x * 9).toFixed(2)}deg`);
            });
            card.addEventListener("pointerleave", () => {
                card.style.setProperty("--rx", "0deg");
                card.style.setProperty("--ry", "0deg");
            });
        });

        root.querySelectorAll("[data-magnetic]").forEach((button) => {
            button.addEventListener("pointermove", (event) => {
                const rect = button.getBoundingClientRect();
                const x = event.clientX - rect.left - rect.width / 2;
                const y = event.clientY - rect.top - rect.height / 2;
                button.style.transform = `translate(${(x * 0.18).toFixed(1)}px, ${(y * 0.28).toFixed(1)}px)`;
            });
            button.addEventListener("pointerleave", () => {
                button.style.transform = "";
            });
        });
    }

    // Efek sorotan (spotlight) mengikuti posisi kursor di kartu.
    root.querySelectorAll(".lp-spot").forEach((card) => {
        card.addEventListener("pointermove", (event) => {
            const rect = card.getBoundingClientRect();
            card.style.setProperty("--sx", `${event.clientX - rect.left}px`);
            card.style.setProperty("--sy", `${event.clientY - rect.top}px`);
        });
    });

    /* ---------- Tab peran (siswa / Guru BK) ---------- */
    root.querySelectorAll("[data-tabs]").forEach((tabs) => {
        const buttons = [...tabs.querySelectorAll('[role="tab"]')];
        // Mengaktifkan tab dan panel yang sesuai, serta memindahkan fokus bila diminta.
        const select = (index, focus = false) => {
            tabs.dataset.active = String(index);
            buttons.forEach((button, i) => {
                const active = i === index;
                button.setAttribute("aria-selected", String(active));
                button.tabIndex = active ? 0 : -1;
                document
                    .getElementById(button.getAttribute("aria-controls"))
                    ?.classList.toggle("is-active", active);
            });
            if (focus) buttons[index].focus();
        };
        buttons.forEach((button, index) => {
            button.addEventListener("click", () => select(index));
            button.addEventListener("keydown", (event) => {
                if (event.key === "ArrowRight" || event.key === "ArrowLeft") {
                    event.preventDefault();
                    select(
                        (index +
                            (event.key === "ArrowRight" ? 1 : -1) +
                            buttons.length) %
                            buttons.length,
                        true,
                    );
                }
            });
        });
    });

    /* ---------- FAQ ---------- */
    root.querySelectorAll("[data-faq]").forEach((item) => {
        const button = item.querySelector("button");
        button?.addEventListener("click", () => {
            const open = !item.classList.contains("is-open");
            item.classList.toggle("is-open", open);
            button.setAttribute("aria-expanded", String(open));
        });
    });

    // Jalankan sekali saat awal agar tampilan sesuai posisi gulir sekarang.
    runScrollTasks();
})();


/* --- auth.js --- */
// Interaksi halaman masuk & daftar: maskot "Awan", validasi langsung, dan umpan balik formulir.
(() => {
    const root = document.querySelector("[data-auth]");
    if (!root) return;

    const reduceMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;
    const mascot = root.querySelector("[data-mascot]");
    const eyes = mascot?.querySelector(".au-eyes");
    const pupils = mascot ? [...mascot.querySelectorAll(".au-pupil")] : [];
    const bubble = root.querySelector("[data-mascot-bubble]");
    const card = root.querySelector(".au-card");
    const isRegister = !!root.querySelector("[data-progress]");

    // Mengganti ekspresi maskot; holdMs > 0 mengunci ekspresi selama waktu tersebut.
    let baseState = mascot?.dataset.state ?? "idle";
    let lockedUntil = 0;
    const setState = (state, holdMs = 0) => {
        if (!mascot) return;
        if (Date.now() < lockedUntil && holdMs === 0) return;
        mascot.dataset.state = state;
        if (holdMs) {
            lockedUntil = Date.now() + holdMs;
            setTimeout(() => {
                lockedUntil = 0;
                mascot.dataset.state = currentFieldState();
            }, holdMs);
        }
    };

    // Menampilkan teks di balon ucapan maskot.
    const say = (text) => {
        if (!bubble) return;
        bubble.textContent = text;
        bubble.classList.remove("is-showing");
        void bubble.offsetWidth; // mulai ulang animasi
        bubble.classList.add("is-showing");
    };

    /* ---------- Arah pandangan ---------- */
    // Menggeser mata & pupil maskot ke arah (dx, dy) dalam rentang -1..1.
    const look = (dx, dy) => {
        if (!eyes) return;
        const x = Math.max(-1, Math.min(1, dx));
        const y = Math.max(-1, Math.min(1, dy));
        eyes.style.transform = `translate(${(x * 5).toFixed(2)}px, ${(y * 4).toFixed(2)}px)`;
        pupils.forEach((pupil) => {
            pupil.style.transform = `translate(${(x * 2.5).toFixed(2)}px, ${(y * 2).toFixed(2)}px)`;
        });
    };

    // Mata maskot mengikuti kursor (dibatasi satu kali per frame).
    let frame = 0;
    if (mascot && !reduceMotion) {
        window.addEventListener(
            "pointermove",
            (event) => {
                if (frame || document.activeElement?.matches?.("[data-watch]"))
                    return;
                frame = requestAnimationFrame(() => {
                    frame = 0;
                    const rect = mascot.getBoundingClientRect();
                    look(
                        (event.clientX - (rect.left + rect.width / 2)) /
                            (window.innerWidth / 2),
                        (event.clientY - (rect.top + rect.height / 2)) /
                            (window.innerHeight / 2),
                    );
                });
            },
            { passive: true },
        );
    }

    // Saat mengetik, mata mengikuti panjang teks (seolah membaca).
    const followTyping = (input) => {
        if (!mascot) return;
        const mascotRect = mascot.getBoundingClientRect();
        const inputRect = input.getBoundingClientRect();
        const progress = Math.min(1, (input.value.length || 0) / 28);
        const targetX =
            inputRect.left + inputRect.width * (0.15 + progress * 0.7);
        look(
            ((targetX - (mascotRect.left + mascotRect.width / 2)) /
                (window.innerWidth / 2)) *
                1.6,
            0.8,
        );
    };

    /* ---------- Status maskot sesuai kolom aktif ---------- */
    // Menentukan ekspresi maskot berdasarkan kolom yang sedang difokuskan.
    const currentFieldState = () => {
        const active = document.activeElement;
        if (!active?.matches?.("[data-watch]"))
            return baseState === "happy" ? "idle" : baseState;
        if (active.dataset.watch === "shy")
            return active.type === "text" ? "peek" : "shy";

        return "look";
    };

    // Ekspresi maskot berubah saat kolom formulir aktif/ditinggalkan.
    root.querySelectorAll("[data-watch]").forEach((input) => {
        input.addEventListener("focus", () => {
            setState(currentFieldState());
            if (input.dataset.watch === "look") followTyping(input);
        });
        input.addEventListener("input", () => {
            if (input.dataset.watch === "look") followTyping(input);
        });
        input.addEventListener("blur", () =>
            setTimeout(() => setState(currentFieldState()), 0),
        );
    });

    // Tombol tampilkan/sembunyikan kata sandi: maskot mengintip.
    root.querySelectorAll("[data-toggle-password]").forEach((button) => {
        button.addEventListener("click", () =>
            setTimeout(() => {
                const input = document.getElementById(
                    button.dataset.togglePassword,
                );
                if (!mascot || !input) return;
                const visible = input.type === "text";
                setState(
                    visible
                        ? "peek"
                        : document.activeElement === input
                          ? "shy"
                          : currentFieldState(),
                );
                if (visible) say("Aku tidak mengintip… sedikit saja 🙈");
            }, 0),
        );
    });

    /* ---------- Caps Lock ---------- */
    const capsHints = [...root.querySelectorAll("[data-caps]")];
    root.querySelectorAll('input[type="password"]').forEach((input) => {
        ["keydown", "keyup"].forEach((type) =>
            input.addEventListener(type, (event) => {
                const on =
                    typeof event.getModifierState === "function" &&
                    event.getModifierState("CapsLock");
                capsHints.forEach((hint) => {
                    hint.hidden = !on;
                });
            }),
        );
    });

    /* ---------- Masukan khusus pendaftaran ---------- */
    // Kolom angka saja (mis. NIS): huruf otomatis dibuang.
    root.querySelectorAll("[data-digits]").forEach((input) => {
        input.addEventListener("input", () => {
            const clean = input.value.replace(/\D/g, "");
            if (clean !== input.value) input.value = clean;
        });
    });
    // Kolom huruf kapital (mis. rombel), posisi kursor tetap dipertahankan.
    root.querySelectorAll("[data-uppercase]").forEach((input) => {
        input.addEventListener("input", () => {
            const { selectionStart, selectionEnd } = input;
            input.value = input.value.toUpperCase();
            input.setSelectionRange(selectionStart, selectionEnd);
        });
    });

    // Ikon centang saat format email sudah benar.
    const emailInput = root.querySelector("[data-email]");
    const validIcon = root.querySelector("[data-valid-icon]");
    const checkEmail = () =>
        validIcon?.classList.toggle(
            "is-on",
            /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(emailInput?.value ?? ""),
        );
    emailInput?.addEventListener("input", checkEmail);

    // Maskot menyapa nama depan setelah pengguna berhenti mengetik nama.
    let greetTimer = 0;
    root.querySelector("[data-greet]")?.addEventListener("input", (event) => {
        clearTimeout(greetTimer);
        greetTimer = setTimeout(() => {
            const first = event.target.value.trim().split(/\s+/)[0];
            if (first && first.length >= 2)
                say(
                    `Halo, ${first.charAt(0).toUpperCase()}${first.slice(1)}! 👋`,
                );
        }, 700);
    });

    // Kekuatan kata sandi
    const passwordInput = root.querySelector("[data-strength-source]");
    const confirmInput = root.querySelector("[data-confirm-source]");
    const strength = root.querySelector("[data-strength]");
    const strengthLabel = root.querySelector("[data-strength-label]");
    const match = root.querySelector("[data-match]");
    const levels = ["Belum diisi", "Lemah", "Cukup", "Baik", "Kuat"];
    // Skor 0–4: panjang, huruf besar-kecil, angka, dan simbol.
    const updateStrength = () => {
        if (!passwordInput || !strength) return;
        const value = passwordInput.value;
        let score = 0;
        if (value.length >= 8) score++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
        if (/\d/.test(value)) score++;
        if (/[^A-Za-z0-9]/.test(value) || value.length >= 12) score++;
        const level = value ? Math.max(1, score) : 0;
        if (level) strength.dataset.level = String(level);
        else delete strength.dataset.level;
        strengthLabel.textContent =
            value && value.length < 8 ? "Terlalu pendek" : levels[level];
    };
    // Mengecek konfirmasi kata sandi sama dengan kata sandi.
    const updateMatch = () => {
        if (!match || !confirmInput) return;
        const value = confirmInput.value;
        match.classList.remove("is-ok", "is-bad");
        if (!value) {
            match.textContent = "";
            return;
        }
        const ok = value === passwordInput.value;
        match.textContent = ok
            ? "✓ Kata sandi cocok"
            : "Belum cocok dengan kata sandi";
        match.classList.add(ok ? "is-ok" : "is-bad");
    };
    passwordInput?.addEventListener("input", () => {
        updateStrength();
        updateMatch();
    });
    confirmInput?.addEventListener("input", updateMatch);

    // Progres kelengkapan
    const tracked = [...root.querySelectorAll("[data-track]")];
    const progressBar = root.querySelector("[data-progress-bar]");
    const progressLabel = root.querySelector("[data-progress-label]");
    let celebrated = false;
    const updateProgress = () => {
        if (!tracked.length) return;
        const filled = tracked.filter((input) => {
            if (input === confirmInput)
                return (
                    input.value !== "" && input.value === passwordInput?.value
                );
            if (input === emailInput)
                return validIcon?.classList.contains("is-on");
            if (input === passwordInput) return input.value.length >= 8;

            return input.value.trim() !== "";
        }).length;
        progressBar?.style.setProperty(
            "--p",
            (filled / tracked.length).toFixed(3),
        );
        if (progressLabel)
            progressLabel.textContent = `${filled} dari ${tracked.length}`;
        if (filled === tracked.length && !celebrated) {
            celebrated = true;
            setState("happy", 1800);
            say("Data lengkap! Tinggal daftar 🎉");
        }
        if (filled < tracked.length) celebrated = false;
    };
    tracked.forEach((input) => input.addEventListener("input", updateProgress));

    /* ---------- Kirim formulir & galat ---------- */
    root.querySelectorAll("[data-auth-form]").forEach((form) => {
        form.addEventListener("submit", () => {
            requestAnimationFrame(() => {
                form.querySelector("[data-submit]")?.classList.add(
                    "is-loading",
                );
            });
            setState("happy", 4000);
            say("Sebentar ya… ✨");
        });
    });

    // Ada galat dari server: kartu bergetar & maskot sedih. Jika tidak, maskot menyapa.
    if (root.querySelector("[data-auth-error]")) {
        card?.classList.add("is-shaking");
        card?.addEventListener(
            "animationend",
            () => card.classList.remove("is-shaking"),
            { once: true },
        );
        setState("sad", 2600);
        setTimeout(() => say("Ups, coba periksa lagi ya 🙏"), 500);
    } else {
        setTimeout(
            () =>
                say(
                    isRegister
                        ? "Yuk, isi datamu dulu ✨"
                        : "Hai! Senang kamu datang 👋",
                ),
            1200,
        );
        if (baseState === "happy")
            setTimeout(() => {
                baseState = "idle";
                setState(currentFieldState());
            }, 4000);
    }

    // Kolom dengan autofocus sudah aktif sebelum skrip ini berjalan, jadi event "focus"-nya terlewat.
    const autofocused = document.activeElement;
    if (
        autofocused?.matches?.("[data-watch]") &&
        !root.querySelector("[data-auth-error]")
    ) {
        setState(currentFieldState());
        if (autofocused.dataset.watch === "look") followTyping(autofocused);
    }

    // Data lama (old input) setelah validasi gagal: perbarui indikator.
    checkEmail();
    updateStrength();
    updateMatch();
    updateProgress();
})();


/* --- presence.js --- */
// Status online Guru BK otomatis: selama halaman Ruang BK terbuka dan sedang dilihat,
// browser mengirim sinyal "masih di sini" setiap 45 detik. Bila tab ditutup/disembunyikan,
// sinyal berhenti dan server menandai offline setelah ±2 menit.
(() => {
    const url = document.body.dataset.presenceUrl;
    if (!url) return;

    const token =
        document.querySelector('meta[name="csrf-token"]')?.content ?? "";
    const INTERVAL = 45_000;
    let timer = 0;
    let lastSent = Date.now(); // pemuatan halaman sendiri sudah tercatat oleh server

    // Mengirim sinyal kehadiran ke server.
    const ping = () => {
        lastSent = Date.now();
        fetch(url, {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": token,
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
            credentials: "same-origin",
            keepalive: true,
        }).catch(() => {
            /* jaringan putus: coba lagi pada interval berikutnya */
        });
    };

    // Memulai (ulang) pengiriman sinyal berkala.
    const start = () => {
        clearInterval(timer);
        timer = setInterval(ping, INTERVAL);
    };

    // Tab terlihat: kirim sinyal & lanjutkan. Tab disembunyikan: hentikan sinyal.
    document.addEventListener("visibilitychange", () => {
        if (document.visibilityState === "visible") {
            if (Date.now() - lastSent > INTERVAL / 2) ping();
            start();
        } else {
            clearInterval(timer);
        }
    });

    if (document.visibilityState === "visible") start();
})();


})();
