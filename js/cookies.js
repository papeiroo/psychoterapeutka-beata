/* Baner cookies: wybór zapisany w localStorage („pp-cookies” = "all" | "necessary").
   "all" = treści zewnętrzne z [data-consent-autoload] (np. mapa Google) ładują się same.
   Link/przycisk [data-cookies-open] ponownie pokazuje baner. */
(() => {
  "use strict";
  const KEY = "pp-cookies";
  const box = document.getElementById("cookies");
  if (!box) return;
  const read = () => { try { return localStorage.getItem(KEY); } catch (e) { return null; } };
  const save = (v) => { try { localStorage.setItem(KEY, v); } catch (e) { /* tryb prywatny – wybór tylko na tę wizytę */ } };
  const autoload = () => document.querySelectorAll("[data-consent-autoload]").forEach((b) => { if (b.isConnected) b.click(); });
  const show = () => { box.hidden = false; document.documentElement.classList.add("cookies-open"); requestAnimationFrame(() => box.classList.add("is-open")); };
  const hide = () => { box.classList.remove("is-open"); document.documentElement.classList.remove("cookies-open"); setTimeout(() => { box.hidden = true; }, 300); };

  box.addEventListener("click", (e) => {
    const b = e.target.closest("[data-cookies]");
    if (!b) return;
    const v = b.dataset.cookies;
    save(v);
    hide();
    if (v === "all") autoload();
  });
  document.addEventListener("click", (e) => {
    const o = e.target.closest("[data-cookies-open]");
    if (!o) return;
    e.preventDefault();
    show();
    box.querySelector("[data-cookies]")?.focus({ preventScroll: true });
  });

  const v = read();
  if (v === "all") {
    if (document.readyState === "complete") autoload(); else addEventListener("load", autoload, { once: true });
  } else if (v !== "necessary") {
    setTimeout(show, 600);
  }
})();
