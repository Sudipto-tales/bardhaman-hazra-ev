/* =====================================================================
   Tracker Admin — demo runtime
   - Builds sidebar + top bar around <main class="content">
   - Motion (motion.dev) animations, with a Web Animations API fallback
   - Small helpers: badges, avatars, charts (SVG), table, drawer, toasts
   Pages render their content synchronously; boot runs on DOMContentLoaded.
   ===================================================================== */
(function () {
  "use strict";

  const MOTION_URL = "https://cdn.jsdelivr.net/npm/motion@11/+esm";
  const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const esc = s => String(s ?? "").replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

  /* ---------- Theme (set early) ---------- */
  const THEME_KEY = "tracker-theme";
  document.documentElement.dataset.theme = localStorage.getItem(THEME_KEY) || "light";

  /* ---------- Motion wrapper ---------- */
  let M = null; // motion module once loaded
  const motionReady = reduce
    ? Promise.resolve(null)
    : Promise.race([
        import(MOTION_URL).then(m => (M = m)).catch(() => null),
        new Promise(r => setTimeout(() => r(null), 1500)),
      ]);

  function unit(v, u = "px") { return typeof v === "number" ? v + u : v; }
  // keyframes: { opacity:[a,b], x:[..], y:[..], scale:[..] } (+ any CSS prop)
  function toFrames(kf) {
    const n = Math.max(...Object.values(kf).map(v => (Array.isArray(v) ? v.length : 1)));
    const at = (v, i) => (Array.isArray(v) ? v[Math.min(i, v.length - 1)] : v);
    const frames = [];
    for (let i = 0; i < n; i++) {
      const f = {};
      const hasT = "x" in kf || "y" in kf || "scale" in kf || "rotate" in kf;
      if (hasT) {
        f.transform = `translate(${unit(at(kf.x ?? 0, i))}, ${unit(at(kf.y ?? 0, i))}) scale(${at(kf.scale ?? 1, i)}) rotate(${unit(at(kf.rotate ?? 0, i), "deg")})`;
      }
      for (const k in kf) if (!["x", "y", "scale", "rotate"].includes(k)) f[k] = at(kf[k], i);
      frames.push(f);
    }
    return frames;
  }
  /**
   * animate(el|els, keyframes, {duration (s), delay (s), ease, spring:true, stagger (s)})
   * Returns a promise that resolves when done.
   */
  function animate(target, kf, o = {}) {
    const els = target instanceof Element ? [target] : Array.from(target || []);
    if (!els.length) return Promise.resolve();
    if (reduce) {
      els.forEach(el => { const last = toFrames(kf).pop(); Object.assign(el.style, last); });
      return Promise.resolve();
    }
    const jobs = els.map((el, i) => {
      const delay = (o.delay || 0) + (o.stagger || 0) * i;
      if (M && !o.waapi) {
        const opts = o.spring
          ? { type: "spring", stiffness: o.stiffness || 260, damping: o.damping || 24, delay }
          : { duration: o.duration ?? 0.5, delay, ease: o.ease || [0.2, 0.8, 0.2, 1] };
        try { const c = M.animate(el, kf, opts); return Promise.resolve(c && (c.finished || c)).then(() => {}); } catch (e) { /* fall through */ }
      }
      const a = el.animate(toFrames(kf), {
        duration: (o.duration ?? (o.spring ? 0.55 : 0.5)) * 1000,
        delay: delay * 1000,
        easing: o.spring ? "cubic-bezier(.3,1.35,.5,1)" : "cubic-bezier(.2,.8,.2,1)",
        fill: "both",
      });
      return a.finished.then(() => { try { a.commitStyles(); a.cancel(); } catch (e) {} });
    });
    return Promise.all(jobs);
  }

  /* ---------- Formatting ---------- */
  const fmt = {
    inr(n, short) {
      if (short && n >= 100000) return "₹" + (n / 100000).toFixed(n >= 1000000 ? 1 : 2) + " L";
      return "₹" + Number(n).toLocaleString("en-IN");
    },
    km: n => Number(n).toFixed(1) + " km",
    n: n => Number(n).toLocaleString("en-IN"),
    time() {
      return new Date().toLocaleTimeString("en-GB", { hour: "2-digit", minute: "2-digit", timeZone: "Asia/Kolkata" });
    },
    date() {
      return new Date().toLocaleDateString("en-GB", { weekday: "long", day: "numeric", month: "long", year: "numeric", timeZone: "Asia/Kolkata" });
    },
  };

  /* ---------- Small UI pieces ---------- */
  const STATUS = {
    moving:  ["Moving", "navigation"],
    stopped: ["Stopped", "pause_circle"],
    offline: ["Offline", "cloud_off"],
    alert:   ["Alert", "error"],
    offduty: ["Off duty", "bedtime"],
  };
  function statusText(e) {
    switch (e.status) {
      case "moving": return `Moving · ${e.speed} km/h`;
      case "stopped": return `Stopped · ${e.since} min`;
      case "offline": return `Offline · last seen ${e.seen} min ago`;
      case "alert": return e.alertText || "Alert";
      default: return e.leave ? "Off duty · on leave" : "Off duty";
    }
  }
  const ui = {
    icon: (n, cls = "") => `<span class="ms ${cls}" aria-hidden="true">${n}</span>`,
    badge(kind, text, icon) {
      const s = STATUS[kind];
      return `<span class="badge ${kind}">${ui.icon(icon || (s ? s[1] : "circle"))}${esc(text || (s ? s[0] : kind))}</span>`;
    },
    status: e => ui.badge(e.status, statusText(e)),
    statusText,
    av(p, size = "") {
      return `<span class="av ${size}" style="background:${p.color || "var(--brand)"}" aria-hidden="true">${esc(p.initials || "?")}</span>`;
    },
    user(p, sub) {
      return `<div class="cell-user">${ui.av(p, "sm")}<div><div class="n">${esc(p.name)}</div>${sub ? `<div class="s">${sub}</div>` : ""}</div></div>`;
    },
    stars(n) {
      return `<span class="stars" aria-label="${n} of 5 stars">${"★".repeat(n)}<span class="off">${"★".repeat(5 - n)}</span></span>`;
    },
    outcome(key) {
      const o = (window.DEMO && DEMO.outcomes[key]) || [key, "neutral", "circle"];
      return ui.badge(o[1], o[0], o[2]);
    },
    battery(b) {
      const ic = b < 15 ? "battery_alert" : b < 40 ? "battery_3_bar" : b < 80 ? "battery_5_bar" : "battery_full";
      const cls = b < 15 ? "alert" : b < 40 ? "warn" : "neutral";
      return `<span class="badge ${cls}">${ui.icon(ic)}${b}%</span>`;
    },
  };

  /* ---------- Toasts ---------- */
  function toast(msg, icon = "check_circle") {
    let box = $(".toasts");
    if (!box) { box = document.createElement("div"); box.className = "toasts"; box.setAttribute("role", "status"); document.body.appendChild(box); }
    const t = document.createElement("div");
    t.className = "toast";
    t.innerHTML = ui.icon(icon, "fill") + `<span>${esc(msg)}</span>`;
    box.appendChild(t);
    animate(t, { opacity: [0, 1], y: [24, 0], scale: [0.9, 1] }, { spring: true, stiffness: 400, damping: 26 });
    setTimeout(() => animate(t, { opacity: [1, 0], y: [0, 12] }, { duration: 0.25 }).then(() => t.remove()), 2600);
  }

  /* ---------- Scrim / drawer / modal ---------- */
  function scrim(onClick) {
    let s = $(".scrim");
    if (!s) { s = document.createElement("div"); s.className = "scrim"; document.body.appendChild(s); }
    s.onclick = onClick;
    requestAnimationFrame(() => s.classList.add("show"));
    return s;
  }
  function hideScrim() { const s = $(".scrim"); if (s) s.classList.remove("show"); }

  function drawer({ title, sub = "", body = "", foot = "", width }) {
    closeDrawer(true);
    const d = document.createElement("aside");
    d.className = "drawer";
    d.setAttribute("role", "dialog");
    d.setAttribute("aria-modal", "true");
    if (width) d.style.width = `min(${width}px, calc(100vw - 24px))`;
    d.innerHTML = `
      <div class="drawer-head">
        <div><h3>${title}</h3>${sub ? `<div class="faint" style="font-size:13px">${sub}</div>` : ""}</div>
        <button class="icon-btn" style="margin-left:auto" data-close aria-label="Close">${ui.icon("close")}</button>
      </div>
      <div class="drawer-body">${body}</div>
      ${foot ? `<div class="drawer-foot">${foot}</div>` : ""}`;
    document.body.appendChild(d);
    scrim(() => closeDrawer());
    d.addEventListener("click", e => { if (e.target.closest("[data-close]")) closeDrawer(); });
    animate(d, { x: ["110%", "0%"] }, { spring: true, stiffness: 300, damping: 32 });
    animate($$(".drawer-body > *", d), { opacity: [0, 1], y: [14, 0] }, { delay: 0.12, stagger: 0.04, duration: 0.4 });
    initTabs(d);
    return d;
  }
  function closeDrawer(instant) {
    const d = $(".drawer");
    if (!d) return;
    if (instant) { d.remove(); return; }
    hideScrim();
    animate(d, { x: ["0%", "110%"] }, { duration: 0.3, ease: [0.4, 0, 1, 1] }).then(() => d.remove());
  }

  function modal({ title, body = "", ok = "Confirm", danger = false, onOk }) {
    const w = document.createElement("div");
    w.className = "modal-wrap";
    w.innerHTML = `<div class="modal" role="alertdialog" aria-modal="true">
      <h3>${title}</h3><div class="muted">${body}</div>
      <div class="row mt-3" style="justify-content:flex-end">
        <button class="btn btn-ghost" data-x>Cancel</button>
        <button class="btn ${danger ? "btn-danger" : "btn-ink"}" data-ok>${ok}</button>
      </div></div>`;
    document.body.appendChild(w);
    const m = $(".modal", w);
    const close = () => { hideScrim(); animate(m, { opacity: [1, 0], scale: [1, 0.94] }, { duration: 0.2 }).then(() => w.remove()); };
    scrim(close);
    animate(m, { opacity: [0, 1], scale: [0.9, 1], y: [16, 0] }, { spring: true, stiffness: 380, damping: 26 });
    $("[data-x]", w).onclick = close;
    $("[data-ok]", w).onclick = () => { close(); onOk && onOk(); };
  }

  document.addEventListener("keydown", e => {
    if (e.key === "Escape") { closeDrawer(); $$(".dropdown.open").forEach(d => d.classList.remove("open")); const mw = $(".modal-wrap [data-x]"); mw && mw.click(); document.body.classList.remove("nav-open"); }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") { const s = $(".topbar .search input"); if (s) { e.preventDefault(); s.focus(); } }
  });

  /* ---------- Tabs ---------- */
  function initTabs(root = document) {
    $$(".tabs", root).forEach(t => {
      if (t.dataset.ready) return;
      t.dataset.ready = 1;
      const ind = document.createElement("span");
      ind.className = "tab-ind";
      t.prepend(ind);
      const tabs = $$(".tab", t);
      const move = b => { ind.style.left = b.offsetLeft + "px"; ind.style.width = b.offsetWidth + "px"; };
      const select = b => {
        tabs.forEach(x => { x.classList.toggle("on", x === b); x.setAttribute("aria-selected", x === b); });
        move(b);
        const target = b.dataset.tab;
        if (target) {
          const scope = t.closest("[data-tabs-scope]") || document;
          $$("[data-panel]", scope).forEach(p => {
            const show = p.dataset.panel === target;
            p.hidden = !show;
            if (show) animate(p, { opacity: [0, 1], y: [10, 0] }, { duration: 0.35 });
          });
        }
        t.dispatchEvent(new CustomEvent("tabchange", { detail: b.dataset.tab || b.textContent.trim() }));
      };
      tabs.forEach(b => { b.setAttribute("role", "tab"); b.onclick = () => select(b); });
      const first = tabs.find(b => b.classList.contains("on")) || tabs[0];
      requestAnimationFrame(() => { tabs.forEach(x => x.classList.toggle("on", x === first)); move(first); });
      window.addEventListener("resize", () => { const on = $(".tab.on", t); on && move(on); });
    });
  }

  /* ---------- Chips (single-select filter) ---------- */
  function initChips(root = document) {
    $$(".chips[data-single]", root).forEach(c => {
      c.addEventListener("click", e => {
        const b = e.target.closest(".chip");
        if (!b) return;
        $$(".chip", c).forEach(x => x.classList.toggle("on", x === b));
        animate(b, { scale: [0.92, 1] }, { spring: true, stiffness: 500, damping: 18 });
        c.dispatchEvent(new CustomEvent("chipchange", { detail: b.dataset.v }));
      });
    });
  }

  /* ---------- Count up ---------- */
  function countUp(el) {
    const to = parseFloat(el.dataset.count);
    const dec = parseInt(el.dataset.dec || "0", 10);
    const pre = el.dataset.prefix || "", suf = el.dataset.suffix || "";
    const inr = el.dataset.inr !== undefined;
    const out = v => pre + (inr ? Number(v.toFixed(dec)).toLocaleString("en-IN", { minimumFractionDigits: dec, maximumFractionDigits: dec }) : v.toFixed(dec)) + suf;
    if (reduce) { el.textContent = out(to); return; }
    const dur = 1100, t0 = performance.now();
    const step = t => {
      const p = Math.min(1, (t - t0) / dur);
      const e = 1 - Math.pow(2, -10 * p);
      el.textContent = out(to * (p === 1 ? 1 : e));
      if (p < 1) requestAnimationFrame(step);
    };
    el.textContent = out(0);
    requestAnimationFrame(step);
  }

  /* ---------- Charts (SVG) ---------- */
  let tipEl;
  function tip(e, text) {
    if (!tipEl) { tipEl = document.createElement("div"); tipEl.className = "chart-tip"; document.body.appendChild(tipEl); }
    if (!text) { tipEl.style.opacity = 0; return; }
    tipEl.textContent = text;
    tipEl.style.left = e.clientX + "px";
    tipEl.style.top = e.clientY + "px";
    tipEl.style.opacity = 1;
  }
  function smooth(pts) {
    if (pts.length < 2) return "";
    let d = `M${pts[0][0]},${pts[0][1]}`;
    for (let i = 0; i < pts.length - 1; i++) {
      const [x0, y0] = pts[i - 1] || pts[i], [x1, y1] = pts[i], [x2, y2] = pts[i + 1], [x3, y3] = pts[i + 2] || pts[i + 1];
      const t = 0.18;
      d += ` C${x1 + (x2 - x0) * t},${y1 + (y2 - y0) * t} ${x2 - (x3 - x1) * t},${y2 - (y3 - y1) * t} ${x2},${y2}`;
    }
    return d;
  }
  let gid = 0;
  const charts = {
    /** line(el, {labels, values, compare?, height, ticks, fmt, showLabels:[idx...], dots}) */
    line(el, o) {
      const W = 600, H = o.height || 220, pl = o.axis === false ? 6 : 36, pr = 10, pt = 14, pb = o.axis === false ? 6 : 26;
      const all = o.values.concat(o.compare || []);
      const max = o.max || Math.ceil(Math.max(...all) * 1.15), min = o.min ?? 0;
      const X = i => pl + (i * (W - pl - pr)) / (o.values.length - 1);
      const Y = v => pt + (1 - (v - min) / (max - min)) * (H - pt - pb);
      const pts = o.values.map((v, i) => [X(i), Y(v)]);
      const id = "ag" + ++gid;
      let g = "";
      if (o.axis !== false) {
        const ticks = o.ticks || 4;
        for (let i = 0; i <= ticks; i++) {
          const v = min + ((max - min) * i) / ticks, y = Y(v);
          g += `<line class="grid-line" x1="${pl}" x2="${W - pr}" y1="${y}" y2="${y}"/><text class="axis" x="${pl - 8}" y="${y + 4}" text-anchor="end">${o.tickFmt ? o.tickFmt(v) : Math.round(v)}</text>`;
        }
        o.labels.forEach((l, i) => {
          if (o.labelEvery && i % o.labelEvery) return;
          g += `<text class="axis" x="${X(i)}" y="${H - 6}" text-anchor="middle">${l}</text>`;
        });
      }
      const cmp = o.compare ? `<path class="line alt" d="${smooth(o.compare.map((v, i) => [X(i), Y(v)]))}"/>` : "";
      const dots = (o.dots || []).map(i => `<circle class="pt" r="5" cx="${pts[i][0]}" cy="${pts[i][1]}"/>`).join("");
      el.innerHTML = `<svg class="chart" viewBox="0 0 ${W} ${H}">
        <defs><linearGradient id="${id}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="var(--brand)" stop-opacity=".22"/><stop offset="1" stop-color="var(--brand)" stop-opacity="0"/></linearGradient></defs>
        ${g}${cmp}
        ${o.area !== false ? `<path class="area" fill="url(#${id})" d="${smooth(pts)} L${X(o.values.length - 1)},${H - pb} L${pl},${H - pb} Z"/>` : ""}
        <path class="line main" d="${smooth(pts)}"/>
        ${dots}
        <line class="hover-x" x1="0" x2="0" y1="${pt}" y2="${H - pb}" stroke="var(--line-strong)" stroke-dasharray="3 4" opacity="0"/>
      </svg>`;
      el.dataset.animChart = "line";
      const svg = $("svg", el), hx = $(".hover-x", svg);
      svg.addEventListener("mousemove", e => {
        const r = svg.getBoundingClientRect();
        const x = ((e.clientX - r.left) / r.width) * W;
        const i = Math.max(0, Math.min(o.values.length - 1, Math.round(((x - pl) / (W - pl - pr)) * (o.values.length - 1))));
        hx.setAttribute("x1", X(i)); hx.setAttribute("x2", X(i)); hx.setAttribute("opacity", 1);
        tip(e, `${o.labels[i]} · ${o.fmt ? o.fmt(o.values[i]) : o.values[i]}`);
      });
      svg.addEventListener("mouseleave", e => { hx.setAttribute("opacity", 0); tip(e, null); });
    },
    /** bars(el, {data:[{l,v}], height, highlight:idx, fmt, ghost:true}) — rounded bars like the reference */
    bars(el, o) {
      const W = 420, H = o.height || 170, pb = o.labels === false ? 4 : 22, n = o.data.length;
      const max = o.max || Math.max(...o.data.map(d => d.v)) * 1.08;
      const slot = W / n, bw = Math.min(o.barWidth || 30, slot * 0.62), r = Math.min(10, bw / 2);
      let s = "";
      o.data.forEach((d, i) => {
        const x = i * slot + (slot - bw) / 2, h = Math.max(6, (d.v / max) * (H - pb - 6)), y = H - pb - h;
        if (o.ghost !== false) s += `<rect class="bar-bg" x="${x}" y="6" width="${bw}" height="${H - pb - 6}" rx="${r}"/>`;
        const hl = o.highlight === undefined || o.highlight === i;
        s += `<rect class="bar" data-i="${i}" x="${x}" y="${y}" width="${bw}" height="${h}" rx="${r}" style="${hl ? "" : "opacity:.45"}"/>`;
        if (o.cap) s += `<rect class="bar-top" x="${x + 3}" y="${y + 3}" width="${bw - 6}" height="${Math.min(8, h / 3)}" rx="3" opacity=".9"/>`;
        if (o.labels !== false) s += `<text class="axis" x="${x + bw / 2}" y="${H - 5}" text-anchor="middle">${d.l}</text>`;
      });
      el.innerHTML = `<svg class="chart" viewBox="0 0 ${W} ${H}">${s}</svg>`;
      el.dataset.animChart = "bars";
      $$(".bar", el).forEach(b => {
        b.addEventListener("mousemove", e => tip(e, `${o.data[b.dataset.i].l} · ${o.fmt ? o.fmt(o.data[b.dataset.i].v) : o.data[b.dataset.i].v}`));
        b.addEventListener("mouseleave", e => tip(e, null));
      });
    },
    /** candles(el, values) — the "energy overview" floating bars */
    candles(el, vals, o = {}) {
      const W = 220, H = o.height || 110, n = vals.length, slot = W / n, bw = 7;
      let s = "";
      vals.forEach((v, i) => {
        const h = 18 + v * (H - 30), y = (H - h) / 2 + Math.sin(i * 1.7) * 10;
        const light = i % 3 === 1;
        s += `<rect class="bar" x="${i * slot + (slot - bw) / 2}" y="${y}" width="${bw}" height="${h}" rx="3.5" style="${light ? "fill:var(--brand-faint)" : i === n - 3 ? "fill:#bdb6ee" : ""}"/>`;
      });
      el.innerHTML = `<svg class="chart" viewBox="0 0 ${W} ${H}">${s}</svg>`;
      el.dataset.animChart = "bars";
    },
    /** gauge(el, pct) — semicircle of ticks */
    gauge(el, pct, o = {}) {
      const n = o.ticks || 44, cx = 130, cy = 128, r1 = 82, r2 = 118;
      let s = "";
      for (let i = 0; i < n; i++) {
        const a = Math.PI + (i / (n - 1)) * Math.PI;
        const c = Math.cos(a), si = Math.sin(a);
        const on = i / (n - 1) <= pct / 100;
        s += `<line class="g-tick${on ? " on" : ""}" data-on="${on ? 1 : 0}" x1="${cx + c * r1}" y1="${cy + si * r1}" x2="${cx + c * r2}" y2="${cy + si * r2}"/>`;
      }
      el.innerHTML = `<div class="gauge"><svg viewBox="0 0 260 134">${s}</svg><div class="g-val" data-count="${pct}" data-suffix="%">${pct}%</div></div>`;
      el.dataset.animChart = "gauge";
    },
    /** donut(el, pct, {size, stroke}) */
    donut(el, pct, o = {}) {
      const size = o.size || 76, sw = o.stroke || 12, r = (size - sw) / 2, c = 2 * Math.PI * r;
      el.innerHTML = `<svg width="${size}" height="${size}" viewBox="0 0 ${size} ${size}" style="transform:rotate(-90deg);display:block">
        <circle cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" stroke="var(--brand-soft)" stroke-width="${sw}"/>
        <circle class="donut-val" cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" stroke="var(--brand)" stroke-width="${sw}" stroke-linecap="round"
          stroke-dasharray="${c}" stroke-dashoffset="${c * (1 - pct / 100)}" data-c="${c}" data-target="${c * (1 - pct / 100)}"/>
      </svg>`;
      el.dataset.animChart = "donut";
    },
    spark(el, vals, o = {}) {
      charts.line(el, { labels: vals.map((_, i) => i), values: vals, axis: false, area: false, height: o.height || 60, dots: [vals.length - 1], fmt: o.fmt });
    },
  };

  function playChart(el) {
    const kind = el.dataset.animChart;
    if (reduce || !kind || el.dataset.played) return;
    el.dataset.played = 1;
    if (kind === "line") {
      $$("path.line", el).forEach(p => {
        const len = p.getTotalLength ? p.getTotalLength() * 1.2 : 1000;
        p.style.strokeDasharray = p.classList.contains("alt") ? "" : len;
        if (!p.classList.contains("alt")) {
          p.animate([{ strokeDashoffset: len }, { strokeDashoffset: 0 }], { duration: 1300, easing: "cubic-bezier(.4,0,.2,1)", fill: "both" })
            .finished.then(() => { p.style.strokeDasharray = ""; });
        } else {
          p.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 900, delay: 400, fill: "both" });
        }
      });
      $$("path.area", el).forEach(p => p.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 900, delay: 400, fill: "both" }));
      $$(".pt", el).forEach((p, i) => p.animate([{ transform: "scale(0)" }, { transform: "scale(1.3)" }, { transform: "scale(1)" }], { duration: 500, delay: 900 + i * 90, easing: "ease-out", fill: "both" }));
    }
    if (kind === "bars") {
      $$(".bar, .bar-top", el).forEach((b, i) => {
        const idx = b.classList.contains("bar-top") ? i - 0.5 : i;
        b.animate([{ transform: "scaleY(0)" }, { transform: "scaleY(1)" }], { duration: 750, delay: 80 + idx * 45, easing: "cubic-bezier(.3,1.3,.5,1)", fill: "both" });
      });
    }
    if (kind === "gauge") {
      const ticks = $$(".g-tick", el);
      ticks.forEach(t => t.classList.remove("on"));
      ticks.forEach((t, i) => { if (t.dataset.on === "1") setTimeout(() => t.classList.add("on"), 200 + i * 22); });
    }
    if (kind === "donut") {
      const c = $(".donut-val", el);
      c.animate([{ strokeDashoffset: c.dataset.c }, { strokeDashoffset: c.dataset.target }], { duration: 1300, easing: "cubic-bezier(.4,0,.2,1)", fill: "both" });
    }
    $$("[data-count]", el).forEach(countUp);
  }

  /* ---------- Table ---------- */
  /**
   * table(container, {
   *   columns: [{ key, label, render(row) -> html, sort: true|fn(row) , align: 'r'|'c' }],
   *   rows, searchText(row) -> string, filters: [{ label, options:[[v,label]], test(row, v) }],
   *   pageSize, onRow(row), footer(rows) -> html|null, groupBy(row)->label, toolbarRight: html, empty
   * })
   */
  function table(host, cfg) {
    const st = { q: "", f: {}, sort: cfg.defaultSort || null, dir: cfg.defaultDir || 1, page: 1 };
    const size = cfg.pageSize || 10;
    host.classList.add("card", "table-card");
    host.innerHTML = `
      <div class="toolbar">
        ${cfg.searchText ? `<label class="search">${ui.icon("search")}<input type="search" placeholder="${cfg.searchPlaceholder || "Search…"}" aria-label="Search"></label>` : ""}
        ${(cfg.filters || []).map((f, i) => `<select class="select pillish" data-f="${i}" aria-label="${f.label}"><option value="">${f.label}: All</option>${f.options.map(o => `<option value="${o[0]}">${o[1]}</option>`).join("")}</select>`).join("")}
        <span class="spacer"></span>
        ${cfg.toolbarRight || ""}
      </div>
      <div class="table-wrap"><table class="tbl"><thead><tr>${cfg.columns.map((c, i) => `<th class="${c.align || ""} ${c.sort ? "sortable" : ""}" data-c="${i}">${c.label}${c.sort ? ` <span class="ms">unfold_more</span>` : ""}</th>`).join("")}</tr></thead><tbody></tbody><tfoot></tfoot></table></div>
      <div class="table-foot"><span class="info"></span><div class="pager"></div></div>`;
    const tbody = $("tbody", host), tfoot = $("tfoot", host);
    const q = $(".toolbar input", host);
    if (q) q.addEventListener("input", () => { st.q = q.value.toLowerCase(); st.page = 1; render(true); });
    $$("select[data-f]", host).forEach(s => s.addEventListener("change", () => { st.f[s.dataset.f] = s.value; st.page = 1; render(true); }));
    $$("th.sortable", host).forEach(th => th.addEventListener("click", () => {
      const i = +th.dataset.c;
      st.dir = st.sort === i ? -st.dir : 1; st.sort = i;
      $$("th.sortable .ms", host).forEach(m => (m.textContent = "unfold_more"));
      $(".ms", th).textContent = st.dir === 1 ? "arrow_upward" : "arrow_downward";
      render(true);
    }));
    function rows() {
      let r = cfg.rows.slice();
      if (st.q && cfg.searchText) r = r.filter(x => cfg.searchText(x).toLowerCase().includes(st.q));
      (cfg.filters || []).forEach((f, i) => { if (st.f[i]) r = r.filter(x => f.test(x, st.f[i])); });
      if (st.sort !== null) {
        const c = cfg.columns[st.sort];
        const val = typeof c.sort === "function" ? c.sort : x => x[c.key];
        r.sort((a, b) => { const A = val(a), B = val(b); return (A > B ? 1 : A < B ? -1 : 0) * st.dir; });
      }
      return r;
    }
    function render(anim) {
      const all = rows();
      const pages = Math.max(1, Math.ceil(all.length / size));
      st.page = Math.min(st.page, pages);
      const view = all.slice((st.page - 1) * size, st.page * size);
      let html = "", lastG;
      view.forEach(r => {
        if (cfg.groupBy) {
          const g = cfg.groupBy(r);
          if (g !== lastG) { html += `<tr class="group"><td colspan="${cfg.columns.length}">${g}</td></tr>`; lastG = g; }
        }
        html += `<tr class="${cfg.onRow ? "clickable" : ""}" data-id="${cfg.rows.indexOf(r)}">${cfg.columns.map(c => `<td class="${c.align || ""}">${c.render ? c.render(r) : esc(r[c.key])}</td>`).join("")}</tr>`;
      });
      tbody.innerHTML = html || `<tr><td colspan="${cfg.columns.length}"><div class="empty">${ui.icon("search_off")}${cfg.empty || "Nothing matches these filters."}</div></td></tr>`;
      const f = cfg.footer && all.length ? cfg.footer(all) : "";
      tfoot.innerHTML = f || "";
      $(".info", host).textContent = all.length ? `Showing ${(st.page - 1) * size + 1}–${(st.page - 1) * size + view.length} of ${all.length}` : "0 results";
      $(".pager", host).innerHTML = pages > 1 ? Array.from({ length: pages }, (_, i) => `<button class="${i + 1 === st.page ? "on" : ""}" data-p="${i + 1}">${i + 1}</button>`).join("") : "";
      $$(".pager button", host).forEach(b => (b.onclick = () => { st.page = +b.dataset.p; render(true); }));
      if (cfg.onRow) $$("tbody tr.clickable", host).forEach(tr => tr.addEventListener("click", e => { if (!e.target.closest("button,a,input")) cfg.onRow(cfg.rows[+tr.dataset.id]); }));
      if (anim) animate($$("tbody tr", host), { opacity: [0, 1], y: [8, 0] }, { stagger: 0.025, duration: 0.35 });
      host.dispatchEvent(new CustomEvent("rendered", { detail: all }));
    }
    render(false);
    return { render, state: st, setRows(r) { cfg.rows = r; render(true); } };
  }

  /* ---------- Shell ---------- */
  let navInit = () => {};
  const NAV = [
    { label: "Overview", items: [
      ["index.html", "space_dashboard", "Dashboard"],
      ["live-map.html", "map", "Live map"],
    ] },
    { label: "People", items: [
      ["employees.html", "badge", "Field employees"],
      ["staff.html", "manage_accounts", "Staff"],
      ["roles.html", "shield_person", "Roles"],
    ] },
    { label: "Attendance", items: [
      ["attendance-daily.html", "how_to_reg", "Daily"],
      ["attendance-records.html", "fact_check", "All records"],
      ["attendance-sheet.html", "calendar_month", "Monthly sheet"],
      ["holidays.html", "beach_access", "Holidays & leave"],
    ] },
    { label: "Sales", items: [
      ["visits.html", "storefront", "Visit reports"],
      ["customers.html", "store", "Customers"],
      ["products.html", "inventory_2", "Products"],
    ] },
    { label: "Monitoring", items: [
      ["alerts.html", "notifications_active", "Alerts", "alerts"],
      ["reports-distance.html", "route", "Distance & time"],
      ["reports-products.html", "bar_chart", "Sales by product"],
    ] },
    { label: "System", items: [
      ["app-releases.html", "system_update", "App releases"],
      ["settings.html", "settings", "Settings"],
    ] },
  ];

  /* ---------- Roles (demo) ----------
     Letters per module: v view, c create, u update (edit), d delete, e export.
     Same matrix as docs/implementation/07 §7.8, plus the new System pages (Super Admin only by default). */
  const MODULES = [
    ["dashboard", "Dashboard"], ["map", "Live map"], ["employee", "Field employees"], ["staff", "Staff"], ["role", "Roles"],
    ["attendance", "Attendance"], ["holiday", "Holidays & leave"], ["visit", "Visit reports"], ["customer", "Customers"],
    ["product", "Products & categories"], ["alert", "Alerts"], ["report_dist", "Distance & time report"], ["report_sales", "Sales report"],
    ["app_release", "App releases"], ["settings", "Settings"],
  ];
  const ROLES = {
    super_admin: { name: "Super Admin", who: { name: "Arjun Mehra", initials: "AM", color: "#121614" }, all: true,
      note: "Everything. Only a Super Admin can edit other Super Admins." },
    manager: { name: "Manager", who: { name: "Meera Iyer", initials: "MI", color: "#5b4fb0" },
      note: "Runs the field team day to day: map, people, visits, alerts.",
      p: { dashboard: "v", map: "v", employee: "vcu", attendance: "ve", holiday: "v", visit: "ve", customer: "v", alert: "vu", report_dist: "ve", report_sales: "ve" } },
    hr: { name: "HR", who: { name: "Shalini Verma", initials: "SV", color: "#9a3d6b" },
      note: "People and attendance. No sales, no live map.",
      p: { dashboard: "v", employee: "vcu", attendance: "vcue", holiday: "vcud", report_dist: "ve" } },
    sales_coordinator: { name: "Sales Coordinator", who: { name: "Dev Malhotra", initials: "DM", color: "#2563a8" },
      note: "Customers and visit reports. Sees products, can't change them.",
      p: { dashboard: "v", employee: "v", customer: "vcude", visit: "ve", product: "v", report_sales: "ve" } },
    website_editor: { name: "Website Editor", who: { name: "Tanvi Kapoor", initials: "TK", color: "#3a7d7a" },
      note: "Product catalogue only (app list now, website pages in Step 16).",
      p: { dashboard: "v", product: "vcude" } },
  };
  const PAGE_PERM = {
    "live-map.html": "map.v", "employees.html": "employee.v", "employee-view.html": "employee.v", "staff.html": "staff.v", "roles.html": "role.v",
    "attendance-daily.html": "attendance.v", "attendance-records.html": "attendance.v", "attendance-sheet.html": "attendance.e", "holidays.html": "holiday.v",
    "visits.html": "visit.v", "visit-view.html": "visit.v", "customers.html": "customer.v",
    "products.html": "product.v", "product-view.html": "product.v", "product-form.html": "product.c|product.u", "products-import.html": "product.c",
    "alerts.html": "alert.v", "reports-distance.html": "report_dist.v", "reports-products.html": "report_sales.v",
    "app-releases.html": "app_release.v", "settings.html": "settings.v",
  };
  const ROLE_KEY = "tracker-role";
  let roleKey = localStorage.getItem(ROLE_KEY);
  if (!ROLES[roleKey]) roleKey = "super_admin";
  const role = ROLES[roleKey];
  // can("product.c"), can("product.c|product.u") = any of them
  function can(spec) {
    if (!spec || role.all) return true;
    return spec.split("|").some(s => { const [m, a] = s.trim().split("."); return (role.p[m] || "").includes(a || "v"); });
  }
  function setRole(k) { localStorage.setItem(ROLE_KEY, k); location.reload(); }

  // Real panel (Laravel): the server renders the shell and checks permissions; skip the demo role logic.
  const SERVER = () => !!document.querySelector(".shell");

  function applyPerms(content) {
    if (SERVER()) return;
    $$("[data-perm]").forEach(el => { if (!can(el.dataset.perm)) el.remove(); });
    $$("[data-role]").forEach(el => { if (!el.dataset.role.split("|").includes(roleKey)) el.remove(); });
    const page = (location.pathname.split("/").pop() || "index.html").toLowerCase();
    if (content && !can(PAGE_PERM[page])) {
      content.innerHTML = `<div class="card sage no-access" style="max-width:560px;margin:40px auto;text-align:center;padding:40px 32px">
        <span class="icon-circle dark" style="width:64px;height:64px;margin:0 auto"><span class="ms" style="font-size:30px">lock</span></span>
        <h2 class="mt-3" style="font-size:22px">${esc(role.name)} can't open this page</h2>
        <p class="muted mt-1">In the real panel this page isn't in the menu and its address returns <b>403</b>. A Super Admin can grant it in <b>Roles</b>.</p>
        <div class="row mt-3" style="justify-content:center"><a class="btn btn-ink" href="index.html"><span class="ms">space_dashboard</span>Back to dashboard</a><button class="btn btn-ghost" onclick="Admin.setRole('super_admin')">View as Super Admin</button></div>
      </div>`;
    }
  }

  function buildShell() {
    const content = $(".content");
    if (!content) return;
    const server = SERVER();
    const here = (location.pathname.split("/").pop() || "index.html").toLowerCase();
    const active = document.body.dataset.nav || here;
    const openAlerts = window.DEMO ? DEMO.alerts.filter(a => a.open).length : 0;

    if (!server) {
    const shell = document.createElement("div");
    shell.className = "shell";
    shell.innerHTML = `
      <aside class="sidebar" aria-label="Main navigation">
        <div class="brand">
          <div class="brand-mark">${ui.icon("explore", "fill")}</div>
          <div><div class="brand-name">Tracker</div><div class="brand-sub">Field team admin</div></div>
        </div>
        <nav class="nav"><span class="nav-pill"></span>
          ${NAV.map(g => ({ ...g, items: g.items.filter(([href]) => can(PAGE_PERM[href])) })).filter(g => g.items.length).map(g => `<div class="nav-group"><div class="nav-label">${g.label}</div>
            ${g.items.map(([href, ic, label, count]) => `<a class="nav-item ${href === active ? "active" : ""}" href="${href}" ${href === active ? 'aria-current="page"' : ""}>${ui.icon(ic)}<span>${label}</span>${count === "alerts" && openAlerts ? `<span class="count">${openAlerts}</span>` : ""}</a>`).join("")}
          </div>`).join("")}
        </nav>
        <div class="sidebar-foot">
          <div class="icon-circle dark">${ui.icon("install_mobile")}</div>
          <div><div class="t">Install the admin app</div><div class="s">Add to home screen (PWA)</div></div>
        </div>
      </aside>
      <div class="main">
        <header class="topbar">
          <button class="icon-btn menu-btn" aria-label="Open menu">${ui.icon("menu")}</button>
          <div class="crumbs">
            <div class="c">${document.body.dataset.crumb || "Tracker"}</div>
            <h1>${document.body.dataset.title || document.title.split("·")[0].trim()}</h1>
          </div>
          <div class="top-actions">
            <label class="search">${ui.icon("search")}<input type="search" placeholder="Search employees, stores…" aria-label="Search"><kbd>Ctrl K</kbd></label>
            <button class="icon-btn" id="themeBtn" aria-label="Toggle dark mode">${ui.icon(document.documentElement.dataset.theme === "dark" ? "light_mode" : "dark_mode")}</button>
            <div style="position:relative">
              <button class="icon-btn" id="bellBtn" aria-label="Alerts" aria-haspopup="true">${ui.icon("notifications")}${openAlerts ? '<span class="dot"></span>' : ""}</button>
              <div class="dropdown" id="bellDd" role="menu"></div>
            </div>
            <div style="position:relative">
              <button class="me" id="meBtn" aria-haspopup="true">${ui.av(role.who, "sm")}<div class="txt"><div class="n">${esc(role.who.name)}</div><div class="r">${esc(role.name)}</div></div>${ui.icon("expand_more")}</button>
              <div class="dropdown me-dd" id="meDd" role="menu">
                <div class="dd-head">${ui.av(role.who)}<div style="margin-left:10px"><b>${esc(role.who.name)}</b><div class="faint" style="font-size:12px">${esc(role.name)}</div></div></div>
                <a class="dd-item" href="profile.html">${ui.icon("account_circle")}<div><div class="t">My profile</div><div class="s">Name, password, 2FA, sessions</div></div></a>
                <a class="dd-item" href="plan.html">${ui.icon("map")}<div><div class="t">Admin plan</div><div class="s">Roles, products, releases, settings</div></div></a>
                <div class="dd-label">Demo: view the panel as</div>
                ${Object.entries(ROLES).map(([k, r]) => `<button class="dd-item role-opt ${k === roleKey ? "on" : ""}" data-role-k="${k}">${ui.icon(k === roleKey ? "radio_button_checked" : "radio_button_unchecked")}<div><div class="t">${esc(r.name)}</div><div class="s">${esc(r.who.name)}</div></div></button>`).join("")}
                <a class="dd-item" href="login.html">${ui.icon("logout")}<div><div class="t">Sign out</div></div></a>
              </div>
            </div>
          </div>
        </header>
      </div>`;
    content.parentNode.insertBefore(shell, content);
    $(".main", shell).appendChild(content);
    }

    // bell dropdown
    const dd = $("#bellDd");
    if (window.DEMO && !server) {
      dd.innerHTML = `<div class="dd-head"><b>Open alerts</b><a class="link" style="margin-left:auto;font-size:13px" href="alerts.html">View all</a></div>` +
        DEMO.alerts.filter(a => a.open).map(a => {
          const t = DEMO.alertTypes[a.type], e = emp(a.emp);
          return `<a class="dd-item" href="alerts.html"><span class="icon-circle" style="background:var(--${t[2]}-c);color:var(--${t[2] === "alert" ? "alert-t" : t[2]});border:0">${ui.icon(t[1])}</span><div><div class="t">${t[0]}</div><div class="s">${e.name} · ${a.ago}</div></div></a>`;
        }).join("");
    }
    $("#bellBtn").onclick = e => {
      e.stopPropagation();
      const open = !dd.classList.contains("open");
      dd.classList.toggle("open", open);
      if (open) {
        animate(dd, { opacity: [0, 1], scale: [0.92, 1], y: [-8, 0] }, { spring: true, stiffness: 420, damping: 28 });
        animate($$(".dd-item", dd), { opacity: [0, 1], x: [12, 0] }, { delay: 0.05, stagger: 0.04, duration: 0.3 });
      }
    };
    document.addEventListener("click", e => { if (!e.target.closest("#bellDd")) dd.classList.remove("open"); });

    // user menu (profile, demo role switch, sign out)
    const md = $("#meDd");
    $("#meBtn").onclick = e => {
      e.stopPropagation();
      const open = !md.classList.contains("open");
      md.classList.toggle("open", open);
      if (open) {
        animate(md, { opacity: [0, 1], scale: [0.92, 1], y: [-8, 0] }, { spring: true, stiffness: 420, damping: 28 });
        animate($$(".dd-item, .dd-label", md), { opacity: [0, 1], x: [12, 0] }, { delay: 0.04, stagger: 0.03, duration: 0.28 });
      }
    };
    document.addEventListener("click", e => { if (!e.target.closest("#meDd")) md.classList.remove("open"); });
    $$(".role-opt", md).forEach(b => b.onclick = () => setRole(b.dataset.roleK));

    // demo banner when not Super Admin
    if (roleKey !== "super_admin" && !server) {
      const b = document.createElement("div");
      b.className = "role-banner";
      b.innerHTML = `${ui.icon("visibility")}<span>Demo: viewing as <b>${esc(role.name)}</b></span><button class="chip" type="button">Back to Super Admin</button>`;
      document.body.appendChild(b);
      $("button", b).onclick = () => setRole("super_admin");
    }

    // theme toggle
    $("#themeBtn").onclick = () => {
      const next = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
      document.documentElement.dataset.theme = next;
      localStorage.setItem(THEME_KEY, next);
      const ic = $("#themeBtn .ms");
      animate(ic, { rotate: [-90, 0], scale: [0.4, 1] }, { spring: true, stiffness: 300, damping: 16 });
      ic.textContent = next === "dark" ? "light_mode" : "dark_mode";
    };

    // mobile nav
    $(".menu-btn").onclick = () => { document.body.classList.add("nav-open"); scrim(() => { document.body.classList.remove("nav-open"); hideScrim(); }); };

    // sliding nav pill (Motion spring) — follows hover, rests on the active item
    const nav = $(".nav"), pill = $(".nav-pill");
    const act = $(".nav-item.active", nav);
    const moveTo = it => {
      if (!it) { animate(pill, { opacity: 0 }, { duration: 0.2 }); return; }
      const y = it.offsetTop;
      animate(pill, { y, opacity: 1 }, { spring: true, stiffness: 420, damping: 34 });
    };
    pill.style.top = "0";
    navInit = () => { if (act) animate(pill, { y: act.offsetTop, opacity: 1 }, { duration: 0.01 }); };
    $$(".nav-item", nav).forEach(it => it.addEventListener("mouseenter", () => moveTo(it)));
    nav.addEventListener("mouseleave", () => moveTo(act));
  }

  /* ---------- Entrance choreography ---------- */
  function entranceTargets() {
    const out = [];
    const groups = ".bento, .grid, .stat-strip, .stack, [data-stagger]";
    const walk = el => {
      if (el.matches(groups)) Array.from(el.children).forEach(walk);
      else out.push(el);
    };
    Array.from($(".content")?.children || []).forEach(walk);
    return out.filter(el => !el.matches("script, template, .drawer"));
  }

  function boot() {
    applyPerms($(".content"));
    buildShell();
    initTabs();
    initChips();
    const targets = entranceTargets();
    targets.forEach(t => { t.style.opacity = 0; t.style.transition = "none"; });
    document.body.classList.add("ready");

    motionReady.then(() => {
      navInit();
      if (!reduce) {
        const side = $$(".sidebar .nav-item");
        animate(side, { opacity: [0, 1], x: [-14, 0] }, { stagger: 0.02, duration: 0.4 });
      }
      animate(targets, { opacity: [0, 1], y: [26, 0], scale: [0.98, 1] }, { spring: true, stiffness: 220, damping: 26, stagger: 0.055 })
        .then(() => targets.forEach(t => { t.style.transform = ""; t.style.transition = ""; t.style.willChange = ""; }));

      // charts + counters when visible
      const io = new IntersectionObserver(es => es.forEach(en => {
        if (!en.isIntersecting) return;
        io.unobserve(en.target);
        const el = en.target;
        if (el.dataset.count !== undefined) countUp(el); else playChart(el);
      }), { threshold: 0.25 });
      setTimeout(() => {
        $$("[data-anim-chart]").forEach(el => io.observe(el));
        $$("[data-count]").filter(el => !el.closest("[data-anim-chart]")).forEach(el => io.observe(el));
        $$(".progress > i").forEach((b, i) => b.animate([{ transform: "scaleX(0)" }, { transform: "scaleX(1)" }], { duration: 1000, delay: 200 + i * 60, easing: "cubic-bezier(.3,1.1,.5,1)", fill: "both" }));
      }, 150);
      document.dispatchEvent(new CustomEvent("admin:ready"));
    });
  }

  document.addEventListener("DOMContentLoaded", boot);

  window.Admin = { animate, ui, fmt, toast, drawer, closeDrawer, modal, table, charts, initTabs, initChips, countUp, playChart, esc, $, $$, motionReady,
    can, setRole, roleKey, role, ROLES, MODULES, PAGE_PERM, NAV };
})();
