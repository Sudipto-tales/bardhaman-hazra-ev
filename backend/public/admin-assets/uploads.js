/* Upload previews for every <input type="file"> in the admin (18h §3).
   - Image files → thumbnail tiles (name · size · ✕ to drop that file before saving).
   - Other files (PDF, CSV) → a chip with an icon, name and size.
   - data-current="url" on the input shows the saved image as a "Current" tile until a new file is picked.
   - .dropzone labels accept dropped files.
   Delegated on document, so inputs added later (colour rows, drawer templates) work too. */
(() => {
  const kb = n => n < 1024 * 1024 ? Math.max(1, Math.round(n / 1024)) + " KB" : (n / 1048576).toFixed(1) + " MB";
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const urls = new WeakMap();   // input → object URLs to revoke on the next change

  // Preview box sits right after the dropzone label or the input itself.
  function box(input) {
    if (input._upBox && input._upBox.isConnected) return input._upBox;
    const el = document.createElement("div");
    el.className = "up-preview";
    const anchor = input.closest(".dropzone") || input;
    anchor.insertAdjacentElement("afterend", el);
    input._upBox = el;
    return el;
  }

  function render(input) {
    (urls.get(input) || []).forEach(u => URL.revokeObjectURL(u));
    const made = [];
    const files = [...(input.files || [])];
    const el = box(input);
    let html = "";
    if (!files.length && input.dataset.current) {
      html = `<figure class="up-tile is-current"><img src="${esc(input.dataset.current)}" alt=""><figcaption><span>Current</span></figcaption></figure>`;
    }
    files.forEach((f, i) => {
      if (f.type.startsWith("image/")) {
        const u = URL.createObjectURL(f); made.push(u);
        html += `<figure class="up-tile"><img src="${u}" alt=""><figcaption><span title="${esc(f.name)}">${esc(f.name)}</span><small>${kb(f.size)}</small></figcaption>`
             + `<button type="button" class="up-x" data-up-rm="${i}" aria-label="Remove ${esc(f.name)}"><span class="ms">close</span></button></figure>`;
      } else {
        const icon = f.type === "application/pdf" ? "picture_as_pdf" : "description";
        html += `<div class="up-chip"><span class="ms">${icon}</span><span class="n" title="${esc(f.name)}">${esc(f.name)}</span><small>${kb(f.size)}</small>`
             + `<button type="button" class="up-x" data-up-rm="${i}" aria-label="Remove ${esc(f.name)}"><span class="ms">close</span></button></div>`;
      }
    });
    if (files.length && input.dataset.current) html += `<div class="up-note">Replaces the current file when you save.</div>`;
    urls.set(input, made);
    el.innerHTML = html;
    el.hidden = html === "";
  }

  // Drop one picked file: rebuild the FileList without it.
  function removeAt(input, idx) {
    const dt = new DataTransfer();
    [...input.files].forEach((f, i) => { if (i !== idx) dt.items.add(f); });
    input.files = dt.files;
    render(input);
  }

  const isFile = el => el && el.matches && el.matches('input[type="file"]');

  document.addEventListener("change", ev => { if (isFile(ev.target)) render(ev.target); });

  document.addEventListener("click", ev => {
    const x = ev.target.closest("[data-up-rm]");
    if (!x) return;
    ev.preventDefault();
    const el = x.closest(".up-preview");
    const input = [...document.querySelectorAll('input[type="file"]')].find(i => i._upBox === el);
    if (input) removeAt(input, Number(x.dataset.upRm));
  });

  // Dropzones: highlight + accept drops (respects the input's accept / multiple).
  ["dragenter", "dragover"].forEach(t => document.addEventListener(t, ev => {
    const dz = ev.target.closest && ev.target.closest(".dropzone");
    if (!dz) return;
    ev.preventDefault(); dz.classList.add("over");
  }));
  ["dragleave", "drop"].forEach(t => document.addEventListener(t, ev => {
    const dz = ev.target.closest && ev.target.closest(".dropzone");
    if (!dz) return;
    ev.preventDefault(); dz.classList.remove("over");
    if (t !== "drop") return;
    const input = dz.querySelector('input[type="file"]');
    if (!input || !ev.dataTransfer.files.length) return;
    const dt = new DataTransfer();
    if (input.multiple) [...input.files].forEach(f => dt.items.add(f));
    [...ev.dataTransfer.files].slice(0, input.multiple ? undefined : 1).forEach(f => dt.items.add(f));
    input.files = dt.files;
    render(input);
  }));

  // "Choose from Media" (18h): <button data-pick-media> inside a .field holding <input type="hidden" data-media-id>
  // and the file input. Picking fills the hidden id, clears any picked file and shows the chosen image.
  document.addEventListener("click", ev => {
    const b = ev.target.closest("[data-pick-media]");
    if (!b || !window.MediaPicker) return;
    ev.preventDefault();
    const field = b.closest(".field") || b.parentElement;
    MediaPicker.open({ onPick: it => {
      const hid = field.querySelector("input[data-media-id]");
      if (hid) hid.value = it.id;
      const file = field.querySelector('input[type="file"]');
      if (file) { file.value = ""; render(file); }
      const el = file ? box(file) : field.appendChild(Object.assign(document.createElement("div"), { className: "up-preview" }));
      el.hidden = false;
      el.innerHTML = `<figure class="up-tile"><img src="${esc(it.url)}" alt=""><figcaption><span title="${esc(it.name)}">${esc(it.name)}</span><small>From Media</small></figcaption>`
        + `<button type="button" class="up-x" data-media-clear aria-label="Don't use this image"><span class="ms">close</span></button></figure><div class="up-note">Used when you save.</div>`;
    } });
  });
  document.addEventListener("click", ev => {
    const x = ev.target.closest("[data-media-clear]");
    if (!x) return;
    const field = x.closest(".field");
    const hid = field?.querySelector("input[data-media-id]");
    if (hid) hid.value = "";
    x.closest(".up-preview").innerHTML = "";
  });
  // A newly picked file wins over a Media choice.
  document.addEventListener("change", ev => {
    if (!isFile(ev.target) || !ev.target.files.length) return;
    const hid = ev.target.closest(".field")?.querySelector("input[data-media-id]");
    if (hid) hid.value = "";
  });

  // Show "Current" tiles on load (and when a drawer template is cloned in later).
  const init = root => root.querySelectorAll('input[type="file"][data-current]').forEach(render);
  init(document);
  new MutationObserver(ms => ms.forEach(m => m.addedNodes.forEach(n => { if (n.nodeType === 1) init(n); })))
    .observe(document.body, { childList: true, subtree: true });

  window.AdminUploads = { render };
})();
