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
