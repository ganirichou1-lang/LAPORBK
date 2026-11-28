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
