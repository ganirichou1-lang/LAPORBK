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
