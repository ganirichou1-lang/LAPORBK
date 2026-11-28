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
