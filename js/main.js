(() => {
  "use strict";
  window.ppReady = true;

  /* Start zawsze od góry strony.
     Telefon pamięta przewinięcie i końcówkę adresu (#kontakt) z poprzedniej wizyty.
     Wyjątek: wejście z linku prowadzącego wprost do sekcji (np. z Google lub od znajomego). */
  if ("scrollRestoration" in history) history.scrollRestoration = "manual";
  const nav0 = performance.getEntriesByType && performance.getEntriesByType("navigation")[0];
  const navType = nav0 ? nav0.type : "navigate";
  const toTop = () => {
    if (location.hash) history.replaceState(null, "", location.pathname + location.search);
    window.scrollTo({ top: 0, left: 0, behavior: "instant" });
  };
  if (!location.hash || navType === "reload" || navType === "back_forward") {
    toTop();
    window.addEventListener("load", () => { if (!location.hash) window.scrollTo({ top: 0, left: 0, behavior: "instant" }); });
    window.addEventListener("pageshow", (e) => { if (e.persisted) toTop(); });
  }

  /* Kliknięcia w menu przewijają do sekcji, ale nie zostawiają #kotwicy w adresie */
  document.addEventListener("click", (e) => {
    const a = e.target.closest('a[href^="#"]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey) return;
    const id = a.getAttribute("href").slice(1);
    const target = id ? document.getElementById(id) : null;
    if (!target && id !== "top") return;
    e.preventDefault();
    if (target && target.tagName === "DETAILS") target.open = true;
    (target || document.body).scrollIntoView({ behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth", block: "start" });
    if (id === "top") window.scrollTo({ top: 0, behavior: "smooth" });
    history.replaceState(null, "", location.pathname + location.search);
    if (target && !target.matches("a, button, input, select, textarea, summary, [tabindex]")) {
      target.setAttribute("tabindex", "-1");
      target.focus({ preventScroll: true });
    }
  });

  const header = document.querySelector(".header");
  const nav = document.getElementById("nav");
  const burger = document.getElementById("burger");

  /* Nagłówek: tło po przewinięciu */
  const onScroll = () => header.classList.toggle("is-scrolled", window.scrollY > 20);
  onScroll();
  window.addEventListener("scroll", onScroll, { passive: true });

  /* Menu mobilne */
  const setMenu = (open) => {
    nav.classList.toggle("is-open", open);
    header.classList.toggle("menu-open", open);
    burger.setAttribute("aria-expanded", String(open));
    burger.setAttribute("aria-label", open ? "Zamknij menu" : "Otwórz menu");
  };
  burger.addEventListener("click", () => setMenu(!nav.classList.contains("is-open")));
  nav.querySelectorAll("a").forEach((a) => a.addEventListener("click", () => setMenu(false)));
  document.addEventListener("keydown", (e) => e.key === "Escape" && setMenu(false));

  /* Animacje pojawiania się */
  const reveals = document.querySelectorAll(".reveal");
  if ("IntersectionObserver" in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (en.isIntersecting) { en.target.classList.add("is-visible"); io.unobserve(en.target); }
      });
    }, { threshold: 0.12, rootMargin: "0px 0px -40px 0px" });
    reveals.forEach((el) => io.observe(el));
  } else {
    reveals.forEach((el) => el.classList.add("is-visible"));
  }

  /* Podświetlanie aktywnej pozycji menu */
  const links = [...nav.querySelectorAll("a.nav__top")];
  const sections = links.map((l) => document.querySelector(l.getAttribute("href"))).filter(Boolean);
  if ("IntersectionObserver" in window) {
    const spy = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        links.forEach((l) => l.classList.toggle("is-active", l.getAttribute("href") === "#" + en.target.id));
      });
    }, { rootMargin: "-45% 0px -50% 0px" });
    sections.forEach((s) => spy.observe(s));
  }

  /* Pasek sekcji (tablet/telefon): podświetla bieżącą sekcję i przewija się do niej */
  const strip = document.getElementById("secbar");
  if (strip && "IntersectionObserver" in window) {
    const sLinks = [...strip.querySelectorAll("a")];
    const sSecs = sLinks.map((l) => document.querySelector(l.getAttribute("href"))).filter(Boolean);
    const stripSpy = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        sLinks.forEach((l) => {
          const on = l.getAttribute("href") === "#" + en.target.id;
          l.classList.toggle("is-active", on);
          if (on && strip.offsetParent !== null) {
            const left = l.offsetLeft - (strip.clientWidth - l.offsetWidth) / 2;
            strip.scrollTo({ left: Math.max(0, left), behavior: "smooth" });
          }
        });
      });
    }, { rootMargin: "-40% 0px -55% 0px" });
    sSecs.forEach((s) => stripSpy.observe(s));
  }

  /* Podmenu: rozwijanie przyciskiem (telefon i klawiatura), Esc zamyka */
  nav.querySelectorAll(".sub-toggle").forEach((btn) => {
    btn.addEventListener("click", () => {
      const item = btn.closest(".nav__item");
      const open = !item.classList.contains("is-open");
      nav.querySelectorAll(".nav__item.is-open").forEach((i) => {
        i.classList.remove("is-open");
        i.querySelector(".sub-toggle").setAttribute("aria-expanded", "false");
      });
      item.classList.toggle("is-open", open);
      btn.setAttribute("aria-expanded", String(open));
    });
  });
  document.addEventListener("keydown", (e) => {
    if (e.key !== "Escape") return;
    nav.querySelectorAll(".nav__item.is-open").forEach((i) => {
      i.classList.remove("is-open");
      i.querySelector(".sub-toggle").setAttribute("aria-expanded", "false");
    });
  });

  /* Link do punktu kontraktu otwiera ten punkt */
  const openDetails = () => {
    const el = location.hash && document.getElementById(location.hash.slice(1));
    if (el && el.tagName === "DETAILS") el.open = true;
  };
  window.addEventListener("hashchange", openDetails);
  openDetails();

  /* Kopiowanie numeru konta */
  const iban = document.querySelector(".iban");
  const ibanMsg = document.querySelector(".iban__msg");
  if (iban) {
    iban.addEventListener("click", async () => {
      try {
        await navigator.clipboard.writeText(iban.dataset.copy);
        ibanMsg.textContent = "Skopiowano numer konta ✓";
      } catch {
        ibanMsg.textContent = "Zaznacz i skopiuj numer ręcznie.";
      }
      setTimeout(() => (ibanMsg.textContent = ""), 2500);
    });
  }

  /* Formularz kontaktowy */
  /* Formularz kontaktowy (sekcja może być wyłączona w panelu) */
  const form = document.getElementById("contact-form");
  if (form) {

  const msg = document.getElementById("form-msg");
  const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  const validate = () => {
    let ok = true;
    const name = form.elements.name, email = form.elements.email, consent = form.elements.consent;
    [name, email].forEach((f) => f.classList.remove("is-invalid"));
    consent.closest(".check").classList.remove("is-invalid");
    if (name.value.trim().length < 2) { name.classList.add("is-invalid"); ok = false; }
    if (!emailRe.test(email.value.trim())) { email.classList.add("is-invalid"); ok = false; }
    if (!consent.checked) { consent.closest(".check").classList.add("is-invalid"); ok = false; }
    return ok;
  };

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    msg.className = "form__msg";
    if (!validate()) {
      msg.textContent = "Uzupełnij wymagane pola zaznaczone na czerwono.";
      msg.classList.add("err");
      return;
    }
    const btn = form.querySelector("button[type=submit]");
    btn.disabled = true;
    msg.textContent = "Wysyłanie…";

    try {
      if (location.protocol === "file:") throw new Error("preview");
      const res = await fetch(form.action, {
        method: "POST",
        body: new FormData(form),
        headers: { "X-Requested-With": "fetch", Accept: "application/json" },
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.ok) throw new Error(data.error || "Błąd serwera");
      msg.textContent = "Dziękuję za wiadomość. Odezwę się najszybciej, jak to możliwe.";
      msg.classList.add("ok");
      form.reset();
    } catch (err) {
      msg.textContent = err.message === "preview"
        ? "Podgląd lokalny: formularz zadziała po wgraniu strony na serwer z PHP."
        : (msg.dataset.fallback || "Nie udało się wysłać. Spróbuj zadzwonić.");
      msg.classList.add("err");
    } finally {
      btn.disabled = false;
    }
  });

  }

  const y = document.getElementById("year");
  if (y) y.textContent = new Date().getFullYear();
})();

/* ===== Kalendarz ZnanyLekarz: ładowany dopiero po kliknięciu (RODO) =====
   Kod widżetu leży w <template id="zl-widget-code">. Pusty szablon = przejście na profil. */
(() => {
  "use strict";
  const box = document.getElementById("zl-widget");
  if (!box || !document.getElementById("zl-load")) return;
  const btn = document.getElementById("zl-load");
  const consent = document.getElementById("zl-consent");
  const slot = document.getElementById("zl-slot");
  const fallback = document.getElementById("zl-fallback");
  const tpl = document.getElementById("zl-widget-code");
  const profile = box.dataset.profile;

  const showFallback = () => { slot.hidden = true; consent.hidden = true; fallback.hidden = false; };

  btn.addEventListener("click", () => {
    const code = tpl ? tpl.innerHTML.trim() : "";
    if (!code) { window.open(profile, "_blank", "noopener"); return; }

    consent.hidden = true;
    slot.hidden = false;
    slot.innerHTML = code;
    // Skrypty wstawione przez innerHTML się nie wykonują: odtwarzamy je.
    slot.querySelectorAll("script").forEach((old) => {
      const s = document.createElement("script");
      [...old.attributes].forEach((a) => s.setAttribute(a.name, a.value));
      s.text = old.text;
      s.onerror = showFallback;
      old.replaceWith(s);
    });
    // Jeśli po 8 s nie pojawił się iframe kalendarza, pokazujemy zapas.
    setTimeout(() => { if (!slot.querySelector("iframe")) showFallback(); }, 8000);
  });
})();

/* ===== Mapa Google: ładowana dopiero po kliknięciu (RODO) ===== */
(() => {
  "use strict";
  const map = document.getElementById("map");
  const btn = document.getElementById("map-load");
  if (!map || !btn) return;
  btn.addEventListener("click", () => {
    const f = document.createElement("iframe");
    f.src = map.dataset.src;
    f.title = map.dataset.title || "Mapa";
    f.loading = "lazy";
    f.referrerPolicy = "no-referrer-when-downgrade";
    map.querySelector(".map__consent").remove();
    map.appendChild(f);
  });
})();


/* Drzewko wykształcenia w „O mnie”: pień rośnie razem z przewijaniem, punkty zapalają się po kolei */
(() => {
  "use strict";
  const tl = document.querySelector(".about .timeline");
  if (!tl) return;
  const items = [...tl.children];
  if (!items.length) return;
  tl.classList.add("timeline--grow");
  const still = matchMedia("(prefers-reduced-motion: reduce)").matches;
  let ticking = false;
  const update = () => {
    ticking = false;
    const r = tl.getBoundingClientRect();
    const dots = items.map((li) => li.offsetTop + 13);
    const last = dots[dots.length - 1] - 13;
    tl.style.setProperty("--trunk", last + "px");
    /* punkt „zapala się”, gdy minie 65% wysokości okna */
    const reach = still ? Infinity : innerHeight * 0.65 - r.top;
    const fill = Math.max(0, Math.min(last, reach - 13));
    tl.style.setProperty("--fill", fill + "px");
    items.forEach((li, i) => li.classList.toggle("is-on", reach >= dots[i]));
  };
  const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } };
  addEventListener("scroll", onScroll, { passive: true });
  addEventListener("resize", onScroll);
  update();
})();
