/* Pomocnik wydajności: efekt przewijania liczy się tylko, gdy jego element jest blisko ekranu.
   Zwraca { on }; przy wejściu i wyjściu z obszaru woła onChange (ostatnie przeliczenie = poprawny stan końcowy). */
window.ppNear = (els, onChange) => {
  const st = { on: true };
  if (!("IntersectionObserver" in window)) return st;
  st.on = false;
  const vis = new Set();
  const io = new IntersectionObserver((es) => {
    es.forEach((e) => (e.isIntersecting ? vis.add(e.target) : vis.delete(e.target)));
    const was = st.on;
    st.on = vis.size > 0;
    if (was !== st.on && onChange) onChange(true);
  }, { rootMargin: "60% 0px" });
  els.filter(Boolean).forEach((el) => io.observe(el));
  return st;
};
/* zapis zmiennej CSS tylko przy zmianie wartości (mniej przeliczeń stylu) */
/* klasa is-scrolling na <html> w trakcie przewijania (pauzuje zapętlone animacje) */
(() => {
  const root = document.documentElement;
  let t = 0;
  addEventListener("scroll", () => {
    if (!t) root.classList.add("is-scrolling");
    clearTimeout(t);
    t = setTimeout(() => { root.classList.remove("is-scrolling"); t = 0; }, 160);
  }, { passive: true });
})();
window.ppSet = (el, name, val) => { if (el["_pp" + name] !== val) { el["_pp" + name] = val; el.style.setProperty(name, val); } };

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


/* Drzewko wykształcenia w „O mnie”: pofalowana łodyga (jak fasola) rysuje się przy przewijaniu,
   przy każdym punkcie rozwija się liść, a między punktami skręcają się wąsy czepne */
(() => {
  "use strict";
  const tl = document.querySelector(".about .timeline");
  if (!tl) return;
  const items = [...tl.children];
  if (!items.length) return;
  tl.classList.add("timeline--grow");
  const still = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const NS = "http://www.w3.org/2000/svg";
  const svg = document.createElementNS(NS, "svg");
  svg.setAttribute("class", "tl-vine");
  svg.setAttribute("aria-hidden", "true");
  svg.innerHTML = '<defs><linearGradient id="tl-vine-grad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8fbf8c"/><stop offset=".55" stop-color="#7aa880"/><stop offset="1" stop-color="#3c6a48"/></linearGradient></defs>';
  tl.prepend(svg);
  const mk = (cls) => { const p = document.createElementNS(NS, "path"); p.setAttribute("class", cls); p.setAttribute("pathLength", "1"); svg.appendChild(p); return p; };
  const track = mk("tl-vine__track"), stem = mk("tl-vine__stem");
  let curls = [], nodes = [], total = 1, last = 0;
  const CX = 14, A = 6; /* środek łodygi w SVG i wychylenie fali */
  const build = () => {
    nodes = items.map((li) => li.offsetTop + 13);
    last = nodes[nodes.length - 1];
    const top = nodes[0];
    svg.setAttribute("height", last + 4); svg.style.height = (last + 4) + "px";
    svg.setAttribute("viewBox", `0 0 28 ${last + 4}`);
    /* fala: w każdym odcinku między punktami jedno pełne wygięcie; przechodzi przez każdy punkt */
    let d = `M${CX} ${top}`;
    curls.forEach((c) => c.remove()); curls = [];
    for (let i = 0; i < nodes.length - 1; i++) {
      const y0 = nodes[i], y1 = nodes[i + 1], h = y1 - y0, s = i % 2 ? 1 : -1;
      d += ` C${CX + s * A * 1.6} ${y0 + h * 0.25}, ${CX + s * A * 1.6} ${y0 + h * 0.45}, ${CX} ${y0 + h * 0.5}`;
      d += ` S${CX - s * A * 1.6} ${y0 + h * 0.95}, ${CX} ${y1}`;
      /* wąs czepny: odchodzi z wygięcia na zewnątrz i zwija się w spiralkę */
      const bx = CX + s * A * 1.15, by = y0 + h * 0.3, dir = s;
      const c = mk("tl-vine__curl");
      c.setAttribute("d", `M${bx} ${by} c${dir * 5} -2 ${dir * 9} 2 ${dir * 8} 6 c${-dir * 1} 3 ${-dir * 5} 3 ${-dir * 5} 0 c0 -2 ${dir * 2} -3 ${dir * 3} -1`);
      c.dataset.y = by;
      curls.push(c);
    }
    track.setAttribute("d", d);
    stem.setAttribute("d", d);
    total = last - top;
  };
  let ticking = false;
  let near;
  const update = (force) => {
    ticking = false;
    if (near && !near.on && force !== true) return;
    const r = tl.getBoundingClientRect();
    const reach = still ? Infinity : innerHeight * 0.65 - r.top;
    const prog = Math.max(0, Math.min(1, (reach - nodes[0]) / total));
    stem.style.strokeDashoffset = String(1 - prog);
    items.forEach((li, i) => li.classList.toggle("is-on", reach >= nodes[i]));
    curls.forEach((c) => c.classList.toggle("is-on", reach >= +c.dataset.y + 10));
  };
  const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } };
  addEventListener("scroll", onScroll, { passive: true });
  addEventListener("resize", () => { build(); update(true); });
  near = window.ppNear([tl], update);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => { build(); update(true); });
  build(); update(true);
})();

/* Hero: rozmyte kwiaty w tle przesuwają się wolniej niż strona (głębia, paralaksa); portret zostaje na miejscu */
(() => {
  "use strict";
  const bg = document.querySelector(".hero__photo-bg");
  if (!bg || matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  const hero = bg.closest(".hero");
  let ticking = false;
  const update = () => {
    ticking = false;
    const y = window.scrollY;
    if (y > hero.offsetHeight + 200) return;
    bg.style.setProperty("--py", (y * 0.4).toFixed(1) + "px");
  };
  addEventListener("scroll", () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  update();
})();

/* Ścieżka „Jak wygląda terapia”: linia wypełnia się przy przewijaniu, etapy zapalają się po kolei */
(() => {
  "use strict";
  const g = document.querySelector(".growth");
  if (!g) return;
  const list = g.querySelector(".growth__list");
  const steps = [...g.querySelectorAll(".growth__step")];
  if (!list || !steps.length) return;
  if (matchMedia("(prefers-reduced-motion: reduce)").matches) return; /* bez ruchu: wszystko widoczne od razu */
  g.classList.add("growth--scroll");
  const mqV = matchMedia("(max-width: 920px)");
  let ticking = false, near, lastP = -1;
  const update = (force) => {
    ticking = false;
    if (near && !near.on && force !== true) return;
    const r = list.getBoundingClientRect();
    const vh = innerHeight;
    const vertical = mqV.matches;
    let p;
    if (vertical) {
      /* pionowo: linia rośnie, gdy lista przesuwa się przez środek ekranu */
      p = (vh * 0.62 - r.top) / Math.max(1, r.height - 40);
    } else {
      /* poziomo: od momentu, gdy ścieżka wjeżdża na ekran, do chwili, gdy jest w górnej części */
      p = (vh * 0.88 - r.top) / (vh * 0.5);
    }
    p = Math.round(Math.max(0, Math.min(1, p)) * 400) / 400;
    if (p === lastP) return;
    lastP = p;
    list.style.setProperty("--gp", String(p));
    const n = steps.length;
    steps.forEach((s, i) => s.classList.toggle("is-on", p >= (n === 1 ? 0 : i / (n - 1)) - 0.001 && p > 0));
  };
  near = window.ppNear([list], update);
  addEventListener("scroll", () => { if (!ticking && near.on) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  addEventListener("resize", () => update(true));
  update(true);
})();

/* 1. Pasek postępu czytania pod menu */
(() => {
  "use strict";
  const bar = document.getElementById("readbar");
  if (!bar) return;
  let ticking = false;
  const update = () => {
    ticking = false;
    const max = document.documentElement.scrollHeight - innerHeight;
    bar.style.transform = `scaleX(${max > 0 ? Math.min(1, scrollY / max) : 0})`;
  };
  addEventListener("scroll", () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  addEventListener("resize", update);
  update();
})();

/* 2. Opinie: ocena odlicza się od 0,0 i gwiazdki zapalają się po kolei, gdy sekcja wjedzie na ekran */
(() => {
  "use strict";
  const sec = document.getElementById("opinie");
  if (!sec || !("IntersectionObserver" in window)) return;
  if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  const num = sec.querySelector(".reviews__num");
  const stars = sec.querySelector(".stars--big");
  if (!num || !stars) return;
  const target = parseFloat(num.textContent.replace(",", ".")) || 0;
  const dec = (num.textContent.split(/[.,]/)[1] || "").length || 1;
  stars.innerHTML = [...stars.textContent.trim()].map((c) => `<span class="star">${c === "★" ? "★" : c}</span>`).join("");
  stars.classList.add("stars--anim");
  const starEls = [...stars.querySelectorAll(".star")];
  num.textContent = (0).toFixed(dec).replace(".", ",");
  const io = new IntersectionObserver((ents) => {
    if (!ents.some((e) => e.isIntersecting)) return;
    io.disconnect();
    const t0 = performance.now(), dur = 1400;
    const step = (now) => {
      const k = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - k, 3);
      num.textContent = (target * e).toFixed(dec).replace(".", ",");
      if (k < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
    starEls.forEach((s, i) => setTimeout(() => s.classList.add("is-on"), 250 + i * 220));
  }, { threshold: 0.45 });
  io.observe(sec);
})();

/* 3. Cytaty na pasach ze zdjęciami: słowa wyłaniają się w miarę przewijania */
(() => {
  "use strict";
  if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  const quotes = [...document.querySelectorAll(".band__quote")];
  if (!quotes.length) return;
  const sets = quotes.map((q) => {
    q.setAttribute("aria-label", q.textContent.trim());
    const words = q.textContent.trim().split(/ +/);
    q.innerHTML = words.map((w) => `<span class="w" aria-hidden="true">${w.replace(/&/g, "&amp;").replace(/</g, "&lt;")}</span>`).join(" ");
    q.classList.add("band__quote--anim");
    return { q, ws: [...q.querySelectorAll(".w")] };
  });
  let ticking = false;
  const update = (force) => {
    ticking = false;
    const vh = innerHeight;
    sets.forEach(({ q, ws, near }) => {
      if (near && !near.on && force !== true) return;
      const r = q.getBoundingClientRect();
      /* od wejścia cytatu na dół ekranu do chwili, gdy jest nieco nad środkiem */
      const p = Math.max(0, Math.min(1, (vh * 0.92 - r.top) / (vh * 0.5)));
      const lit = Math.round(p * ws.length);
      if (lit === sets.lit?.get(q)) return;
      (sets.lit ||= new Map()).set(q, lit);
      ws.forEach((w, i) => w.classList.toggle("is-on", i < lit));
    });
  };
  sets.forEach((o) => { o.near = window.ppNear([o.q], update); });
  addEventListener("scroll", () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  addEventListener("resize", () => update(true));
  update(true);
})();

/* ===== Efekty przy przewijaniu 4–7 ===== */
(() => {
  "use strict";
  if (matchMedia("(prefers-reduced-motion: reduce)").matches || !("IntersectionObserver" in window)) return;
  document.documentElement.classList.add("fx");
  const clamp = (v) => Math.max(0, Math.min(1, v));
  const once = (els, opts, stagger) => {
    const io = new IntersectionObserver((ents) => ents.forEach((en) => {
      if (!en.isIntersecting) return;
      const el = en.target, i = +el.dataset.fxi || 0;
      setTimeout(() => el.classList.add("is-in"), i * stagger);
      io.unobserve(el);
    }), opts);
    els.forEach((el, i) => { el.dataset.fxi = i; io.observe(el); });
  };
  /* 4. karty zakresu pomocy: kaskadowo; na telefonie indeks do stosu */
  const cards = [...document.querySelectorAll(".cards .card")];
  cards.forEach((c, i) => c.style.setProperty("--i", i));
  once(cards, { threshold: 0.18 }, 140);
  /* 5. punkty kontraktu kolejno */
  once([...document.querySelectorAll(".accordion details")], { threshold: 0.2 }, 90);
  /* 6. pinezka na mapie */
  once([...document.querySelectorAll(".map__consent .zl__icon")], { threshold: 0.6 }, 0);

  const img = document.querySelector(".contract__img img");
  const price = document.querySelector(".pricing--one");
  const pay = price && price.querySelector(".payment");
  const nImg = window.ppNear([img && img.parentElement]);
  const nPrice = window.ppNear([price]);
  const S = window.ppSet;
  let ticking = false;
  const update = (force) => {
    ticking = false;
    const vh = innerHeight;
    const all = force === true;
    /* 5. zdjęcie gabinetu: od przybliżonego (1,18) do pełnego kadru, z lekkim przesunięciem */
    if (img && (all || nImg.on)) {
      const r = img.parentElement.getBoundingClientRect();
      const p = clamp((vh - r.top) / (vh + r.height));
      S(img, "--zs", (1.24 - 0.12 * p).toFixed(3));
      S(img, "--zy", ((0.5 - p) * 8).toFixed(2) + "%");
    }
    /* 7. cennik: obrót 3D i wjazd z dołu, potem wysuwa się pasek płatności */
    if (price && (all || nPrice.on)) {
      const r = price.getBoundingClientRect();
      const p = clamp((vh - r.top) / (vh * 0.6));
      S(price, "--rx", (14 * (1 - p)).toFixed(2) + "deg");
      S(price, "--ty", (60 * (1 - p)).toFixed(1) + "px");
      S(price, "--sc", (0.94 + 0.06 * p).toFixed(3));
      if (pay) {
        const q = clamp((p - 0.6) / 0.4);
        S(pay, "--py2", (100 * (1 - q)).toFixed(1) + "%");
        S(pay, "--po", q.toFixed(2));
      }
    }
  };
  addEventListener("scroll", () => { if (!ticking && (nImg.on || nPrice.on)) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  addEventListener("resize", () => update(true));
  update(true);
})();

/* Gabinet: znacznik „teraz otwarte / zamknięte” liczony według czasu w Warszawie */
(() => {
  "use strict";
  const box = document.getElementById("godziny");
  const pill = document.getElementById("hours-now");
  if (!box || !pill) return;
  let hours = {};
  try { hours = JSON.parse(box.dataset.hours || "{}"); } catch (e) { return; }
  const names = ["", "pon.", "wt.", "śr.", "czw.", "pt.", "sob.", "niedz."];
  const toMin = (t) => { const [h, m] = String(t).split(":").map(Number); return h * 60 + (m || 0); };
  const now = () => {
    const p = new Intl.DateTimeFormat("en-GB", { timeZone: "Europe/Warsaw", weekday: "short", hour: "2-digit", minute: "2-digit", hour12: false }).formatToParts(new Date());
    const g = (t) => (p.find((x) => x.type === t) || {}).value;
    const wd = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 }[g("weekday")];
    return { d: wd, m: toMin(`${g("hour")}:${g("minute")}`) };
  };
  const render = () => {
    const { d, m } = now();
    box.querySelectorAll(".hours__list li").forEach((li) => li.classList.toggle("is-today", li.dataset.days.split(",").includes(String(d))));
    const today = hours[d];
    if (today && m >= toMin(today[0]) && m < toMin(today[1])) {
      pill.textContent = `Teraz otwarte · do ${today[1]}`;
      pill.className = "hours__now hours__now--open";
    } else {
      let label = "";
      for (let i = 0; i < 8 && !label; i++) {
        const dd = ((d - 1 + i) % 7) + 1, h = hours[dd];
        if (!h || (i === 0 && m >= toMin(h[0]))) continue;
        label = i === 0 ? `dziś ${h[0]}` : i === 1 ? `jutro ${h[0]}` : `${names[dd]} ${h[0]}`;
      }
      pill.textContent = label ? `Zamknięte · otwarcie ${label}` : "Zamknięte";
      pill.className = "hours__now hours__now--closed";
    }
    pill.hidden = false;
  };
  render();
  setInterval(render, 60000);
})();

/* Galeria gabinetu: powiększanie zdjęć (lightbox), strzałki i Esc */
(() => {
  "use strict";
  const posters = [...document.querySelectorAll(".poster[data-full]")];
  const dlg = document.getElementById("lightbox");
  if (!posters.length || !dlg || typeof dlg.showModal !== "function") return;
  const img = document.getElementById("lightbox-img"), cap = document.getElementById("lightbox-cap");
  const prev = dlg.querySelector(".lightbox__nav--prev"), next = dlg.querySelector(".lightbox__nav--next");
  let i = 0, opener = null;
  const show = (k) => {
    i = (k + posters.length) % posters.length;
    img.src = posters[i].dataset.full; img.alt = posters[i].dataset.alt || ""; cap.textContent = cap.dataset.text || posters[i].dataset.alt || "";
    img.style.animation = "none"; void img.offsetWidth; img.style.animation = "";
  };
  prev.hidden = next.hidden = posters.length < 2;
  posters.forEach((p, k) => p.addEventListener("click", () => { opener = p; show(k); dlg.showModal(); }));
  dlg.querySelector(".lightbox__close").addEventListener("click", () => dlg.close());
  prev.addEventListener("click", () => show(i - 1));
  next.addEventListener("click", () => show(i + 1));
  dlg.addEventListener("click", (e) => { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener("keydown", (e) => { if (e.key === "ArrowLeft") show(i - 1); if (e.key === "ArrowRight") show(i + 1); });
  dlg.addEventListener("close", () => { if (opener) opener.focus(); });
})();

/* Umów wizytę: kroki 1–2–3 zapalają się po kolei w miarę przewijania */
(() => {
  "use strict";
  const ol = document.querySelector(".booking .steps");
  if (!ol || matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  const items = [...ol.children];
  if (!items.length) return;
  ol.classList.add("steps--scroll");
  let ticking = false, near;
  const update = (force) => {
    ticking = false;
    if (near && !near.on && force !== true) return;
    const r = ol.getBoundingClientRect();
    const p = Math.max(0, Math.min(1, (innerHeight * 0.82 - r.top) / (innerHeight * 0.4)));
    window.ppSet(ol, "--sp", p.toFixed(3));
    const n = items.length;
    items.forEach((li, i) => li.classList.toggle("is-on", p > 0 && p >= (n === 1 ? 0 : i / (n - 1)) - 0.001));
  };
  near = window.ppNear([ol], update);
  addEventListener("scroll", () => { if (!ticking && near.on) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  addEventListener("resize", () => update(true));
  update(true);
})();


/* ===== Pływający przycisk „Do góry” (pojawia się po przewinięciu) ===== */
(() => {
  "use strict";
  const b = document.getElementById("to-top");
  if (!b) return;
  let on = false;
  const check = () => {
    const show = scrollY > innerHeight * 0.8;
    if (show !== on) { on = show; b.classList.toggle("is-on", show); }
  };
  addEventListener("scroll", check, { passive: true });
  check();
  b.addEventListener("click", (e) => {
    e.preventDefault();
    const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
    scrollTo({ top: 0, behavior: reduce ? "auto" : "smooth" });
    document.querySelector(".brand")?.focus({ preventScroll: true });
  });
})();

/* Logo w stopce zachowuje się jak logo w nagłówku: ta sama budowa, rysowanie kółek (gdy stopka wjedzie na ekran) i efekt po najechaniu */
(() => {
  "use strict";
  const src = document.querySelector(".header .brand");
  const dst = document.querySelector(".footer__logo");
  if (!src || !dst || window.self !== window.top) return; /* w trybie edycji (ramka) zostaje oryginał */
  dst.innerHTML = src.innerHTML;
  dst.classList.add("brand", "brand--footer");
  if (!("IntersectionObserver" in window)) { dst.classList.add("is-in"); return; }
  const io = new IntersectionObserver((es) => {
    if (!es.some((e) => e.isIntersecting)) return;
    io.disconnect();
    dst.classList.add("is-in");
  }, { threshold: 0.6 });
  io.observe(dst);
})();
