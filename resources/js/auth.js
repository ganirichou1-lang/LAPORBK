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
