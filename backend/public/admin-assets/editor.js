/* Rich text editor (18h §5) for <textarea data-editor> (Blog, News, Careers bodies). No dependencies.
   The textarea stays the form field: the editor writes its HTML back on every change, and the server cleans
   it (App\Support\RichText) to the tags the website styles. Toolbar: paragraph/H2/H3, bold/italic, lists,
   quote, "Good to know" box, link, image from the media library (full width / left / right + caption),
   divider, undo/redo, HTML source view, and a preview drawn with the website's own CSS
   (data-preview-css="url1 url2" on the textarea). */
(() => {
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const B = (cmd, icon, label, extra = "") => `<button type="button" class="rte-b" data-cmd="${cmd}" title="${label}" aria-label="${label}" ${extra}><span class="ms">${icon}</span></button>`;
  const SEP = `<span class="rte-sep" aria-hidden="true"></span>`;

  const BAR = `
    <select class="rte-block" aria-label="Text style" title="Text style">
      <option value="p">Paragraph</option><option value="h2">Heading</option><option value="h3">Subheading</option>
    </select>${SEP}
    ${B("bold", "format_bold", "Bold (Ctrl+B)")}${B("italic", "format_italic", "Italic (Ctrl+I)")}${SEP}
    ${B("insertUnorderedList", "format_list_bulleted", "Bulleted list")}${B("insertOrderedList", "format_list_numbered", "Numbered list")}
    ${B("quote", "format_quote", "Quote")}${B("fact", "lightbulb", "“Good to know” box")}${SEP}
    ${B("link", "link", "Add link (Ctrl+K)")}${B("unlink", "link_off", "Remove link")}
    ${B("image", "add_photo_alternate", "Insert image from Media")}${B("hr", "horizontal_rule", "Divider")}${SEP}
    <span class="rte-imgbar" hidden>${B("img-full", "panorama", "Image: full width")}${B("img-left", "format_image_left", "Image: left, text wraps")}${B("img-right", "format_image_right", "Image: right, text wraps")}${B("img-del", "hide_image", "Remove image")}${SEP}</span>
    ${B("undo", "undo", "Undo (Ctrl+Z)")}${B("redo", "redo", "Redo")}
    <span class="rte-grow"></span>
    ${B("source", "code", "Edit HTML source")}${B("preview", "visibility", "Preview as on the website")}`;

  // Light client tidy for pasted HTML (the server does the real cleaning).
  const KEEP = new Set(["P", "BR", "H2", "H3", "STRONG", "B", "EM", "I", "U", "UL", "OL", "LI", "BLOCKQUOTE", "A", "IMG", "FIGURE", "FIGCAPTION", "HR"]);
  function tidy(html) {
    const doc = new DOMParser().parseFromString(html, "text/html");
    doc.querySelectorAll("script,style,meta,link,title,iframe,object,svg,o\\:p").forEach(n => n.remove());
    const walk = el => [...el.children].forEach(c => {
      walk(c);
      if (/^H[14-6]$/.test(c.tagName)) { const h = doc.createElement(c.tagName === "H1" ? "h2" : "h3"); h.append(...c.childNodes); c.replaceWith(h); return; }
      if (c.tagName === "DIV") { const p = doc.createElement("p"); p.append(...c.childNodes); c.replaceWith(p); return; }
      if (!KEEP.has(c.tagName)) { c.replaceWith(...c.childNodes); return; }
      [...c.attributes].forEach(a => { if (!["href", "src", "alt"].includes(a.name)) c.removeAttribute(a.name); });
    });
    walk(doc.body);
    return doc.body.innerHTML;
  }

  function mount(ta) {
    if (ta._rte) return;
    const wrap = document.createElement("div");
    wrap.className = "rte";
    wrap.innerHTML = `<div class="rte-bar" role="toolbar" aria-label="Formatting">${BAR}</div>
      <div class="rte-area" contenteditable="true" role="textbox" aria-multiline="true" aria-label="${esc(ta.getAttribute("aria-label") || "Body")}"></div>
      <div class="rte-foot"><span class="rte-count"></span><span>Tip: 3 or more headings build the “On this page” menu.</span></div>`;
    ta.insertAdjacentElement("beforebegin", wrap);
    wrap.appendChild(ta);
    ta.classList.add("rte-src");
    ta.hidden = true;
    ta._rte = wrap;

    const area = wrap.querySelector(".rte-area"), bar = wrap.querySelector(".rte-bar"),
      block = wrap.querySelector(".rte-block"), imgbar = wrap.querySelector(".rte-imgbar"), count = wrap.querySelector(".rte-count");
    area.innerHTML = ta.value.trim() || "<p><br></p>";
    try { document.execCommand("defaultParagraphSeparator", false, "p"); } catch (e) {}

    let source = false, savedRange = null, selImg = null;
    const sync = () => {
      if (!source) ta.value = area.innerHTML.replace(/ class="rte-sel"/g, "").replace(/<p><br><\/p>$/, "");
      const words = (area.innerText || "").trim().split(/\s+/).filter(Boolean).length;
      count.textContent = `${words} word${words === 1 ? "" : "s"} · ~${Math.max(1, Math.round(words / 200))} min read`;
    };
    const saveSel = () => { const s = getSelection(); if (s.rangeCount && area.contains(s.anchorNode)) savedRange = s.getRangeAt(0).cloneRange(); };
    const restoreSel = () => { area.focus(); if (savedRange) { const s = getSelection(); s.removeAllRanges(); s.addRange(savedRange); } };
    const exec = (cmd, val = null) => { restoreSel(); document.execCommand(cmd, false, val); sync(); state(); };
    const insert = html => exec("insertHTML", html);

    function currentBlock() {
      let n = getSelection().anchorNode;
      while (n && n !== area) { if (n.nodeType === 1 && /^(P|H2|H3|BLOCKQUOTE|LI|DIV|FIGURE)$/.test(n.tagName)) return n; n = n.parentNode; }
      return null;
    }
    function state() {
      if (source) return;
      ["bold", "italic", "insertUnorderedList", "insertOrderedList"].forEach(c => {
        const b = bar.querySelector(`[data-cmd="${c}"]`);
        let on = false; try { on = document.queryCommandState(c); } catch (e) {}
        b.classList.toggle("on", on); b.setAttribute("aria-pressed", on);
      });
      const blk = currentBlock();
      const tag = blk ? blk.tagName.toLowerCase() : "p";
      block.value = ["h2", "h3"].includes(tag) ? tag : "p";
      bar.querySelector('[data-cmd="quote"]').classList.toggle("on", !!blk?.closest?.("blockquote"));
    }
    function selectImg(img) {
      area.querySelectorAll(".rte-sel").forEach(x => x.classList.remove("rte-sel"));
      selImg = img;
      if (img) img.classList.add("rte-sel");
      imgbar.hidden = !img;
    }

    area.addEventListener("input", sync);
    area.addEventListener("keyup", () => { saveSel(); state(); });
    area.addEventListener("mouseup", () => { saveSel(); state(); });
    area.addEventListener("blur", saveSel);
    area.addEventListener("click", e => selectImg(e.target.tagName === "IMG" ? e.target : null));
    area.addEventListener("keydown", e => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") { e.preventDefault(); saveSel(); run("link"); }
      if ((e.key === "Delete" || e.key === "Backspace") && selImg) { e.preventDefault(); run("img-del"); }
    });
    area.addEventListener("paste", e => {
      const html = e.clipboardData.getData("text/html"), text = e.clipboardData.getData("text/plain");
      e.preventDefault();
      if (html) insert(tidy(html));
      else insert(text.split(/\n{2,}/).map(p => `<p>${esc(p).replace(/\n/g, "<br>")}</p>`).join(""));
    });
    block.addEventListener("change", () => exec("formatBlock", `<${block.value}>`));
    bar.addEventListener("mousedown", e => { if (e.target.closest(".rte-b")) { saveSel(); e.preventDefault(); } });
    bar.addEventListener("click", e => { const b = e.target.closest(".rte-b"); if (b) run(b.dataset.cmd); });

    function figureOf(img) { return img?.closest("figure") || img; }
    function run(cmd) {
      switch (cmd) {
        case "quote": {
          const blk = currentBlock();
          exec("formatBlock", blk?.closest?.("blockquote") ? "<p>" : "<blockquote>");
          break;
        }
        case "fact": {
          const sel = getSelection().toString();
          insert(`<div class="fact"><b>Good to know</b>${esc(sel) || "Write the tip here."}</div><p><br></p>`);
          break;
        }
        case "link": {
          const cur = getSelection().anchorNode?.parentElement?.closest("a")?.getAttribute("href") || "https://";
          const url = prompt("Link address (https://…, /page, mailto:…)", cur);
          if (url === null) return restoreSel();
          if (!url.trim() || url === "https://") return exec("unlink");
          if (getSelection().isCollapsed && !getSelection().anchorNode?.parentElement?.closest("a")) insert(`<a href="${esc(url.trim())}">${esc(url.trim())}</a>`);
          else exec("createLink", url.trim());
          break;
        }
        case "image":
          if (!window.MediaPicker?.available) { Admin.toast("No access to the media library", "error"); return; }
          MediaPicker.open({
            title: "Insert an image",
            onPick: it => insert(`<figure><img src="${esc(it.url)}" alt="${esc(it.alt || "")}"><figcaption>${esc(it.alt || "")}</figcaption></figure><p><br></p>`),
          });
          break;
        case "hr": insert("<hr><p><br></p>"); break;
        case "img-full": case "img-left": case "img-right": {
          if (!selImg) return;
          let fig = figureOf(selImg);
          if (fig.tagName !== "FIGURE") { const f = document.createElement("figure"); fig.replaceWith(f); f.appendChild(selImg); fig = f; }
          fig.className = cmd === "img-full" ? "" : cmd.slice(4);
          if (!fig.className) fig.removeAttribute("class");
          sync();
          break;
        }
        case "img-del": if (selImg) { figureOf(selImg).remove(); selectImg(null); sync(); } break;
        case "source": {
          source = !source;
          if (source) { sync(); ta.hidden = false; area.hidden = true; }
          else { area.innerHTML = ta.value.trim() || "<p><br></p>"; ta.hidden = true; area.hidden = false; sync(); }
          bar.querySelectorAll(".rte-b, .rte-block").forEach(b => { if (!["source", "preview"].includes(b.dataset.cmd)) b.disabled = source; });
          bar.querySelector('[data-cmd="source"]').classList.toggle("on", source);
          (source ? ta : area).focus();
          break;
        }
        case "preview": preview(); break;
        default: exec(cmd);
      }
    }

    function preview() {
      sync();
      const css = (ta.dataset.previewCss || "").split(/\s+/).filter(Boolean).map(u => `<link rel="stylesheet" href="${esc(u)}">`).join("");
      const form = ta.form;
      const title = form?.querySelector('[name="title"]')?.value || "";
      const theme = document.documentElement.dataset.theme === "dark" ? "dark" : "light";
      const w = document.createElement("div");
      w.className = "mp-wrap";
      w.innerHTML = `<div class="mp rte-prev" role="dialog" aria-modal="true" aria-label="Preview">
        <div class="mp-head"><h3>Preview <span class="faint" style="font-weight:500;font-size:13px">· as it will look on the website</span></h3>
          <button type="button" class="icon-btn mp-x" aria-label="Close"><span class="ms">close</span></button></div>
        <iframe title="Article preview"></iframe></div>`;
      document.body.appendChild(w);
      const close = () => { w.remove(); document.removeEventListener("keydown", onKey, true); };
      const onKey = e => { if (e.key === "Escape") { e.stopPropagation(); close(); } };
      document.addEventListener("keydown", onKey, true);
      w.addEventListener("click", e => { if (e.target === w || e.target.closest(".mp-x")) close(); });
      const fr = w.querySelector("iframe");
      fr.srcdoc = `<!doctype html><html data-theme="${theme}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
        <link href="https://fonts.googleapis.com/css2?family=Anton&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">${css}
        <style>body{padding:40px 24px;background:var(--paper)} .pv{max-width:760px;margin:0 auto} .pv h1{font:400 clamp(34px,5vw,56px)/1 var(--display,Anton);text-transform:uppercase;margin:0 0 28px}</style></head>
        <body><div class="pv">${title ? `<h1>${esc(title)}</h1>` : ""}<article class="prose">${ta.value}</article></div>
        <script>document.querySelectorAll("a").forEach(a=>a.addEventListener("click",e=>e.preventDefault()))<\/script></body></html>`;
    }

    ta.form?.addEventListener("submit", () => { if (!source) sync(); });
    sync();
  }

  const init = root => root.querySelectorAll("textarea[data-editor]").forEach(mount);
  document.addEventListener("DOMContentLoaded", () => init(document));
  if (document.readyState !== "loading") init(document);
  window.AdminEditor = { mount };
})();
