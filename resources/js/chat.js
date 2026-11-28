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
