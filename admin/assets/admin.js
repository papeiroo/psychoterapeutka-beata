/* Panel strony: listy, edytor tekstu, podgląd zdjęć, ostrzeżenie o niezapisanych zmianach. */
(() => {
  "use strict";
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

  /* Menu na telefonie */
  const navBtn = document.querySelector("[data-nav-toggle]");
  const side = document.getElementById("side");
  if (navBtn && side) {
    navBtn.addEventListener("click", () => {
      const open = side.classList.toggle("is-open");
      navBtn.setAttribute("aria-expanded", String(open));
    });
  }

  /* Potwierdzenia */
  document.addEventListener("click", (e) => {
    const b = e.target.closest("[data-confirm]");
    if (b && !window.confirm(b.dataset.confirm)) e.preventDefault();
  });

  /* Niezapisane zmiany */
  let dirty = false;
  const markDirty = () => {
    dirty = true;
    $$("[data-dirty]").forEach((el) => (el.hidden = false));
  };
  const form = document.querySelector("[data-form]");
  if (form) {
    form.addEventListener("input", markDirty);
    form.addEventListener("change", markDirty);
    form.addEventListener("submit", () => {
      syncRich();
      dirty = false;
    });
    window.addEventListener("beforeunload", (e) => {
      if (dirty) { e.preventDefault(); e.returnValue = ""; }
    });
  }

  /* ---------- Edytor tekstu ---------- */
  const syncRich = () => {
    $$("[data-rich]").forEach((box) => {
      const area = box.querySelector(".rich__area");
      box.querySelector("textarea").value = area.innerHTML.trim() === "<br>" ? "" : area.innerHTML;
    });
  };
  const initRich = (root) => {
    $$("[data-rich]", root).forEach((box) => {
      if (box.dataset.ready) return;
      box.dataset.ready = "1";
      const area = box.querySelector(".rich__area");
      if (!area.innerHTML.trim()) area.innerHTML = "<p><br></p>";
      box.querySelector(".rich__bar").addEventListener("mousedown", (e) => e.preventDefault()); // nie gubimy zaznaczenia
      box.querySelector(".rich__bar").addEventListener("click", (e) => {
        const b = e.target.closest("button[data-cmd]");
        if (!b) return;
        area.focus();
        const cmd = b.dataset.cmd;
        if (cmd === "createLink") {
          const url = window.prompt("Wklej adres strony (https://…), e-mail (mailto:…) lub telefon (tel:…):", "https://");
          if (!url || url === "https://") return;
          if (!/^(https?:\/\/|mailto:|tel:)/i.test(url)) { window.alert("Adres musi zaczynać się od https://, mailto: lub tel:"); return; }
          document.execCommand("createLink", false, url);
        } else if (cmd === "formatBlock") {
          // drugie kliknięcie w śródtytule wraca do zwykłego akapitu
          const cur = (document.queryCommandValue("formatBlock") || "").toLowerCase();
          document.execCommand("formatBlock", false, cur === b.dataset.val ? "p" : b.dataset.val);
        } else {
          document.execCommand(cmd, false, null);
        }
        markDirty();
      });
      // wklejanie zawsze jako zwykły tekst (bez obcych stylów z Worda/stron)
      area.addEventListener("paste", (e) => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData("text/plain");
        document.execCommand("insertText", false, text);
      });
      area.addEventListener("input", markDirty);
    });
  };
  try { document.execCommand("defaultParagraphSeparator", false, "p"); } catch (_) { /* starsze przeglądarki */ }
  initRich(document);

  /* ---------- Listy (dodaj / usuń / przesuń) ---------- */
  let uid = 0;
  const renumber = (list) => {
    const items = $$(":scope > [data-items] > [data-item]", list);
    items.forEach((it, i) => {
      const n = it.querySelector(":scope > .list__head [data-num]");
      if (n) n.textContent = i + 1;
      it.querySelector(":scope > .list__head [data-up]").disabled = i === 0;
      it.querySelector(":scope > .list__head [data-down]").disabled = i === items.length - 1;
    });
    const add = list.querySelector(":scope > [data-add]");
    if (add) add.disabled = items.length >= Number(list.dataset.max || 99);
  };
  $$("[data-list]").forEach(renumber);

  document.addEventListener("click", (e) => {
    const btn = e.target.closest("[data-add],[data-del],[data-up],[data-down]");
    if (!btn) return;
    const list = btn.closest("[data-list]");

    if (btn.matches("[data-add]")) {
      const tpl = list.querySelector(":scope > template[data-tpl]");
      const ph = list.dataset.ph;
      const html = tpl.innerHTML.split(ph).join("n" + Date.now().toString(36) + (uid++));
      const holder = document.createElement("div");
      holder.innerHTML = html;
      const item = holder.firstElementChild;
      list.querySelector(":scope > [data-items]").appendChild(item);
      $$("[data-list]", item).forEach(renumber);
      initRich(item);
      renumber(list);
      markDirty();
      const first = item.querySelector("input, textarea, .rich__area");
      if (first) first.focus();
      return;
    }

    const item = btn.closest("[data-item]");
    if (btn.matches("[data-del]")) {
      const title = item.querySelector("input")?.value?.trim();
      if (!window.confirm("Usunąć tę pozycję" + (title ? ": „" + title + "”" : "") + "?\nZmiana będzie zapisana po kliknięciu „Zapisz zmiany”.")) return;
      item.remove();
    } else if (btn.matches("[data-up]") && item.previousElementSibling) {
      item.parentNode.insertBefore(item, item.previousElementSibling);
    } else if (btn.matches("[data-down]") && item.nextElementSibling) {
      item.parentNode.insertBefore(item.nextElementSibling, item);
    }
    renumber(list);
    markDirty();
    btn.focus();
  });

  /* ---------- Zdjęcia: podgląd kadru przed wysłaniem ---------- */
  const posX = { left: "0%", center: "50%", right: "100%" };
  const posY = { start: "0%", top: "18%", center: "50%", bottom: "100%" };
  $$("[data-slot]").forEach((slot) => {
    const file = slot.querySelector("[data-file]");
    const img = slot.querySelector("[data-preview]");
    const fx = slot.querySelector("[data-fx]");
    const fy = slot.querySelector("[data-fy]");
    const apply = () => {
      img.style.objectPosition = (fx ? posX[fx.value] : "50%") + " " + (fy ? posY[fy.value] : "50%");
    };
    [fx, fy].forEach((s) => s && s.addEventListener("change", apply));
    file.addEventListener("change", () => {
      const f = file.files[0];
      if (!f) return;
      if (f.size > 10 * 1024 * 1024) {
        window.alert("To zdjęcie ma ponad 10 MB. Wybierz mniejsze.");
        file.value = "";
        return;
      }
      img.src = URL.createObjectURL(f);
      apply();
    });
    slot.addEventListener("submit", () => {
      const b = slot.querySelector("button.btn--primary");
      if (b && file.files.length) { b.textContent = "Wgrywanie…"; }
    });
  });
})();
