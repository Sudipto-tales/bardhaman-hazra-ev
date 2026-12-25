/* Media picker (18h §4): MediaPicker.open({ onPick(item) }) → modal with the library (search, load more,
   upload). item = { id, url, name, alt, w, h, size }. Urls come from <meta name="media-picker"> in the layout
   (only present for staff who can see Media). */
(() => {
  const cfg = document.querySelector('meta[name="media-picker"]');
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  function open({ onPick, title = "Choose an image" } = {}) {
    if (!cfg) { window.Admin?.toast?.("You don't have access to the media library", "error"); return; }
    const w = document.createElement("div");
    w.className = "mp-wrap";
    w.innerHTML = `<div class="mp" role="dialog" aria-modal="true" aria-label="${esc(title)}">
      <div class="mp-head"><h3>${esc(title)}</h3>
        <input class="input mp-q" type="search" placeholder="Search images…" aria-label="Search images">
        ${cfg.dataset.upload ? `<label class="btn btn-soft btn-sm" style="cursor:pointer"><span class="ms">upload</span>Upload<input type="file" accept="image/*" multiple hidden class="mp-up"></label>` : ""}
        <button type="button" class="icon-btn mp-x" aria-label="Close"><span class="ms">close</span></button></div>
      <div class="mp-body"><div class="mp-grid"></div><div class="mp-foot"><button type="button" class="btn btn-ghost btn-sm mp-more" hidden>Load more</button></div></div>
    </div>`;
    document.body.appendChild(w);
    const grid = w.querySelector(".mp-grid"), more = w.querySelector(".mp-more"), q = w.querySelector(".mp-q");
    let page = 1, timer;

    const close = () => { w.remove(); document.removeEventListener("keydown", onKey, true); };
    const onKey = e => { if (e.key === "Escape") { e.stopPropagation(); close(); } };
    document.addEventListener("keydown", onKey, true);
    w.addEventListener("click", e => { if (e.target === w || e.target.closest(".mp-x")) close(); });

    const tile = it => `<button type="button" class="mp-tile" data-id="${it.id}" title="${esc(it.name)}">
        <img src="${esc(it.url)}" alt="" loading="lazy"><span>${esc(it.name)}</span><small>${it.w && it.h ? it.w + "×" + it.h + " · " : ""}${esc(it.size)}</small></button>`;
    const items = new Map();

    async function load(reset) {
      if (reset) { page = 1; grid.innerHTML = ""; items.clear(); }
      const url = new URL(cfg.content, location.href);
      url.searchParams.set("page", page);
      if (q.value.trim()) url.searchParams.set("q", q.value.trim());
      const r = await fetch(url, { headers: { Accept: "application/json" } });
      const data = await r.json();
      data.items.forEach(it => items.set(String(it.id), it));
      grid.insertAdjacentHTML("beforeend", data.items.map(tile).join(""));
      if (page === 1 && !data.items.length) grid.innerHTML = `<div class="mp-empty">${q.value ? "No images match." : "No images yet — upload one."}</div>`;
      more.hidden = !data.more;
    }

    grid.addEventListener("click", e => {
      const t = e.target.closest(".mp-tile");
      if (!t) return;
      const it = items.get(t.dataset.id);
      close();
      onPick && onPick(it);
    });
    more.onclick = () => { page++; load(false); };
    q.addEventListener("input", () => { clearTimeout(timer); timer = setTimeout(() => load(true), 250); });

    w.querySelector(".mp-up")?.addEventListener("change", async e => {
      const files = [...e.target.files];
      if (!files.length) return;
      const fd = new FormData();
      files.forEach(f => fd.append("files[]", f));
      const r = await fetch(cfg.dataset.upload, { method: "POST", body: fd, headers: { Accept: "application/json", "X-CSRF-TOKEN": csrf } });
      const data = await r.json().catch(() => ({}));
      if (!r.ok) { window.Admin?.toast?.(Object.values(data.errors || {})[0]?.[0] || "Upload failed", "error"); return; }
      grid.querySelector(".mp-empty")?.remove();
      data.items.forEach(it => items.set(String(it.id), it));
      grid.insertAdjacentHTML("afterbegin", data.items.map(tile).join(""));
      if (data.items.length === 1) { close(); onPick && onPick(data.items[0]); }
    });

    load(true);
    setTimeout(() => q.focus(), 30);
  }

  window.MediaPicker = { open, available: !!cfg };
})();
