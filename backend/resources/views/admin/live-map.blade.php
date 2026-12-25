@extends('admin.layouts.app', ['title' => 'Live map', 'crumb' => 'Overview'])

@push('head')
<style>
  .side { display: flex; flex-direction: column; gap: 14px; max-height: calc(100vh - var(--topbar-h) - 150px); min-height: 560px; }
  .side .card { padding: 16px; }
  .side-list { flex: 1; overflow-y: auto; padding: 6px; }
  .emp-row { display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 16px; cursor: pointer; transition: background-color .2s; }
  .emp-row:hover { background: var(--surface-2); }
  .emp-row.sel { background: var(--g-mint); }
  .emp-row .t { font-weight: 600; font-size: 13.5px; }
  .emp-row .s { font-size: 12px; color: var(--text-3); }
  .emp-row .age { margin-left: auto; font-size: 11.5px; color: var(--text-3); text-align: right; white-space: nowrap; }
  .detail { display: none; }
  .detail.show { display: block; }
  .mini-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin: 14px 0; }
  .mini-stats > div { background: var(--surface-2); border-radius: 12px; padding: 10px; }
  .mini-stats b { display: block; font-size: 16px; font-variant-numeric: tabular-nums; }
  .mini-stats span { font-size: 11.5px; color: var(--text-3); }
  /* real map (Step 14) */
  #gmap { position: absolute; inset: 0; }
  .map-state { position: absolute; inset: 0; display: grid; place-items: center; text-align: center; padding: 24px; z-index: 1; }
  .map-state .ms { font-size: 40px; color: var(--text-3); }
  .map-state b { display: block; font-family: var(--font-head); font-size: 17px; margin-top: 6px; }
  .map-state span { font-size: 13px; color: var(--text-3); }
  .gm-marker { position: relative; margin: 0; transform: translateY(22px); }
  .marker .late { position: absolute; top: -4px; left: -4px; width: 18px; height: 18px; border-radius: 50%; background: var(--warn); color: #fff; display: grid; place-items: center; border: 2px solid #fff; }
  .marker .late .ms { font-size: 12px; }
  .map-shell.far .marker .ring { width: 18px; height: 18px; border-width: 4px; }
  .map-shell.far .marker .ring .av, .map-shell.far .marker .lbl, .map-shell.far .marker .bang, .map-shell.far .marker .late { display: none; }
  .map-shell.far .gm-marker { transform: translateY(9px); }
  .pin-dot { width: 22px; height: 22px; border-radius: 50%; border: 2.5px solid #fff; color: #fff; display: grid; place-items: center; font: 700 11px/1 var(--font); box-shadow: 0 2px 6px rgba(0,0,0,.3); transform: translateY(11px); }
  .pin-dot.stop { background: var(--stopped); }
  .pin-dot.stop.longest { width: 28px; height: 28px; transform: translateY(14px); }
  .pin-dot.visit { background: var(--brand-strong); }
  .pin-dot.visit .ms { font-size: 13px; }
  .pin-dot.store { width: 12px; height: 12px; background: var(--text-3); border-width: 2px; transform: translateY(6px); }
  .pin-dot.ghost { width: 16px; height: 16px; background: var(--sel, #7c3aed); transform: translateY(8px); }
  .updated.warn { color: var(--warn-t, #92400e); }
  .updated.warn .live-dot { background: var(--warn); animation: none; }
  .play { display: flex; align-items: center; gap: 8px; margin-top: 10px; }
  .play input[type=range] { flex: 1; accent-color: var(--brand); }
  .play .clock { font-variant-numeric: tabular-nums; font-size: 12.5px; width: 40px; text-align: right; }
  .play .spd { display: flex; gap: 4px; }
  .play .spd button { padding: 2px 7px; border-radius: 99px; font-size: 11.5px; font-weight: 700; background: var(--surface-2); border: 0; cursor: pointer; color: var(--text-2); }
  .play .spd button.on { background: var(--ink, #111); color: #fff; }
</style>
@endpush

@section('content')
  <div class="page-head">
    <div class="lead">Last known position of everyone on duty. Ages show how fresh each point is. Employees off duty are listed but never shown on the map.</div>
    <div class="actions">
      <span class="updated" id="upd"><span class="live-dot"></span><span id="updTxt">Updated <b id="updAt">--:--</b> · polls every {{ $cfg['pollSec'] }} s</span></span>
      <button class="btn btn-ghost" id="refresh" type="button"><span class="ms">refresh</span>Refresh</button>
    </div>
  </div>

  <div class="grid grid-side">
    <div class="map-shell" id="mapShell">
      <div id="gmap"></div>
      <div class="map-state" id="mapState" @if ($cfg['key']) hidden @endif>
        <div><span class="ms">map</span><b>Map not set up yet</b><span>Add <span class="mono">GOOGLE_MAPS_JS_KEY</span> and <span class="mono">GOOGLE_MAPS_MAP_ID</span> to .env.<br>The list, statuses and details on the right keep working.</span></div>
      </div>
      <div class="map-chips"><div class="chips" data-single id="chips"></div></div>
      <div class="map-ctrl">
        <button class="icon-btn" id="zfit" type="button" aria-label="Fit all" title="Fit all"><span class="ms">fit_screen</span></button>
        <button class="icon-btn" id="stores" type="button" aria-label="Show stores" title="Show stores" aria-pressed="false"><span class="ms">storefront</span></button>
      </div>
      <div class="map-legend">
        <span><i></i>Moving</span>
        <span><i style="border-color:var(--stopped)"></i>Stopped</span>
        <span><i style="border-style:dashed;border-color:var(--offline)"></i>Offline / no location</span>
        <span><i style="border-color:var(--alert)"></i>Alert</span>
        <span><i style="border-width:2px;border-color:var(--offduty);opacity:.6"></i>On break</span>
        <span><svg width="26" height="6"><line x1="1" y1="3" x2="25" y2="3" stroke="var(--offline)" stroke-width="3" stroke-dasharray="2 5" stroke-linecap="round"/></svg>No data</span>
      </div>
    </div>

    <div class="side">
      <div class="card detail" id="detail"></div>
      <div class="card pad-0" style="flex:1;display:flex;flex-direction:column;min-height:0">
        <div style="padding:14px 14px 6px">
          <label class="search" style="width:100%;background:var(--surface-2);border-color:transparent;height:38px"><span class="ms">search</span><input id="q" type="search" placeholder="Find an employee" aria-label="Find an employee"></label>
        </div>
        <div class="side-list" id="list" aria-label="Employees (list view of the map)"><div class="empty"><span class="ms">hourglass_empty</span>Loading…</div></div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  const CFG = @json($cfg);
  const { ui, animate, esc, $, $$ } = Admin;
  // server status → demo colour class
  const KIND = { moving: "moving", stopped: "stopped", waiting: "stopped", offline: "offline", no_location: "offline", on_break: "offduty", off_duty: "offduty" };
  const kind = e => e.badge ? "alert" : KIND[e.status];
  const ORDER = { alert: 0, offline: 1, stopped: 2, moving: 3, offduty: 4 };
  let E = [], filter = "all", q = "", selected = null, lastOk = null;
  let map = null, gm = null, markers = {}, routeLayer = [], storePins = null, storesOn = false;

  /* ---------- Google map (optional) ---------- */
  function mapState(title, text) {
    $("#mapState").hidden = false;
    $("#mapState").innerHTML = `<div><span class="ms">map</span><b>${esc(title)}</b><span>${text}</span></div>`;
  }
  window.gm_authFailure = () => { map = null; mapState("Map unavailable", "Google refused the map key (check the key, its referrer and quota).<br>The list keeps updating."); };
  window.initLiveMap = async () => {
    try {
      const [{ Map }, { AdvancedMarkerElement }] = await Promise.all([google.maps.importLibrary("maps"), google.maps.importLibrary("marker")]);
      gm = { Map, AdvancedMarkerElement };
      map = new Map($("#gmap"), { center: CFG.center, zoom: CFG.zoom, mapId: CFG.mapId, disableDefaultUI: true, zoomControl: true, gestureHandling: "greedy" });
      map.addListener("zoom_changed", () => $("#mapShell").classList.toggle("far", map.getZoom() < 13));
      $("#mapShell").classList.toggle("far", CFG.zoom < 13);
      drawMarkers(true);
    } catch (err) { map = null; mapState("Map unavailable", "The map couldn't load. The list keeps updating."); }
  };
  if (CFG.key) {
    const s = document.createElement("script");
    s.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(CFG.key)}&v=weekly&loading=async&callback=initLiveMap`;
    s.async = true;
    s.onerror = () => mapState("Map unavailable", "Couldn't reach Google Maps. The list keeps updating.");
    document.head.appendChild(s);
  }

  function markerHTML(e) {
    return `<span class="pulse"></span>
      <div class="ring">${ui.av(e)}</div>
      ${e.badge ? '<span class="bang">!</span>' : e.fresh === "delayed" ? '<span class="late" title="Delayed"><span class="ms">schedule</span></span>' : ""}
      <span class="lbl">${esc(e.name.split(" ")[0])}</span>`;
  }
  function drawMarkers(fit) {
    if (!map) return;
    const seen = new Set();
    E.filter(e => e.lat !== null && visible(e)).forEach(e => {
      seen.add(e.id);
      let m = markers[e.id];
      if (!m) {
        const el = document.createElement("div");
        el.addEventListener("click", ev => { ev.stopPropagation(); select(e.id); });
        m = markers[e.id] = new gm.AdvancedMarkerElement({ map, content: el, title: e.name });
      }
      m.content.className = `gm-marker marker ${kind(e)} ${selected === e.id ? "sel" : ""}`;
      m.content.innerHTML = markerHTML(e);
      m.position = { lat: e.lat, lng: e.lng };
      m.zIndex = selected === e.id ? 999 : 10 - ORDER[kind(e)];
      if (!m.map) m.map = map;
    });
    Object.entries(markers).forEach(([id, m]) => { if (!seen.has(+id)) m.map = null; });
    if (fit) fitAll();
  }
  function fitAll() {
    if (!map) return;
    const pts = E.filter(e => e.lat !== null && visible(e));
    if (!pts.length) return;
    if (pts.length === 1) { map.setCenter(pts[0]); map.setZoom(15); return; }
    const b = new google.maps.LatLngBounds();
    pts.forEach(e => b.extend(e));
    map.fitBounds(b, 60);
  }
  $("#zfit").onclick = () => selected && routeData ? fitRoute() : fitAll();

  /* ---------- stores layer ---------- */
  $("#stores").onclick = async () => {
    if (!map) return Admin.toast("The map isn't set up yet", "map");
    storesOn = !storesOn;
    $("#stores").setAttribute("aria-pressed", storesOn);
    $("#stores").classList.toggle("on", storesOn);
    if (!storePins) {
      const rows = await (await fetch(CFG.urls.customers, { headers: { Accept: "application/json" } })).json();
      storePins = rows.map(([name, lat, lng]) => { const el = document.createElement("div"); el.className = "pin-dot store"; return new gm.AdvancedMarkerElement({ position: { lat, lng }, content: el, title: name }); });
    }
    storePins.forEach(p => p.map = storesOn ? map : null);
  };

  /* ---------- chips + list ---------- */
  const CHIPS = [["all", "All"], ["moving", "Moving"], ["stopped", "Stopped"], ["offline", "Offline"], ["alert", "Alert"], ["offduty", "Off duty"]];
  $("#chips").innerHTML = CHIPS.map(([v, l]) => `<button class="chip ${v === "all" ? "on" : ""}" type="button" data-v="${v}">${l} <span class="n" data-n="${v}">0</span></button>`).join("");
  $("#chips").addEventListener("chipchange", e => { filter = e.detail; drawMarkers(); renderList(true); });
  $("#q").addEventListener("input", e => { q = e.target.value.toLowerCase(); renderList(); });
  const visible = e => filter === "all" || kind(e) === filter;
  const age = e => e.age_min === null ? "—" : e.age_min === 0 ? "now" : `${e.age_min} min ago`;
  const badgeOf = e => ui.badge(kind(e), e.alert || e.label);

  function renderList(anim) {
    CHIPS.forEach(([v]) => $(`[data-n="${v}"]`).textContent = v === "all" ? E.length : E.filter(e => kind(e) === v).length);
    const rows = E.filter(visible).filter(e => !q || e.name.toLowerCase().includes(q) || (e.phone || "").includes(q))
      .sort((a, b) => ORDER[kind(a)] - ORDER[kind(b)] || a.name.localeCompare(b.name));
    $("#list").innerHTML = rows.map(e => `
      <div class="emp-row ${selected === e.id ? "sel" : ""}" data-id="${e.id}" tabindex="0">
        ${ui.av(e)}
        <div style="min-width:0"><div class="t">${esc(e.name)}</div><div class="s">${badgeOf(e)}</div></div>
        <div class="age">${age(e)}<br><span style="font-size:11px">${e.km} km</span></div>
      </div>`).join("") || `<div class="empty"><span class="ms">person_off</span>No one matches.</div>`;
    $$(".emp-row").forEach(r => { r.onclick = () => select(+r.dataset.id); r.onkeydown = ev => { if (ev.key === "Enter") select(+r.dataset.id); }; });
    if (anim) animate($$(".emp-row"), { opacity: [0, 1], x: [10, 0] }, { stagger: .02, duration: .25 });
  }

  /* ---------- polling (paused while the tab is hidden) ---------- */
  let timer = null;
  async function poll() {
    clearTimeout(timer);
    try {
      const r = await fetch(CFG.urls.positions, { headers: { Accept: "application/json" } });
      if (!r.ok) throw new Error(r.status);
      const data = await r.json();
      const first = !E.length;
      E = data.employees; lastOk = data.at;
      $("#upd").classList.remove("warn");
      $("#updTxt").innerHTML = `Updated <b>${esc(data.at)}</b> · polls every ${CFG.pollSec} s`;
      renderList(first); drawMarkers(first);
      if (selected) renderDetail(false);
    } catch (err) {
      $("#upd").classList.add("warn");
      $("#updTxt").textContent = lastOk ? `Couldn't refresh · showing data from ${lastOk}` : "Couldn't load positions";
    }
    if (!document.hidden) timer = setTimeout(poll, CFG.pollSec * 1000);
  }
  document.addEventListener("visibilitychange", () => { if (document.hidden) clearTimeout(timer); else poll(); });
  $("#refresh").onclick = () => poll().then(() => Admin.toast("Positions refreshed", "sync"));

  /* ---------- selection: detail card + day route + playback ---------- */
  let routeDate = CFG.today, routeData = null, routeTimer = null, play = null;
  function select(id) {
    const changed = selected !== id;
    selected = id;
    if (changed) { routeDate = CFG.today; routeData = null; }
    renderList(); drawMarkers();
    renderDetail(true);
    const e = E.find(x => x.id === id);
    if (map && e && e.lat !== null) { map.panTo(e); if (map.getZoom() < 14) map.setZoom(15); }
    loadRoute();
  }
  function renderDetail(full) {
    const e = E.find(x => x.id === selected), d = $("#detail");
    if (!e) return closeDetail();
    // Today: the poll's numbers are the newest (route reloads only every 3 min); past days: the route's
    const s = routeData && routeDate !== CFG.today ? routeData.summary : routeData
      ? { km: Math.max(e.km, routeData.summary.km), visits: Math.max(e.visits, routeData.summary.visits), stops: Math.max(e.stops, routeData.summary.stops) }
      : { km: e.km, visits: e.visits, stops: e.stops };
    const statsHTML = `
        <div><b>${s.km}</b><span>km</span></div>
        <div><b>${s.visits}</b><span>visits</span></div>
        <div><b>${routeDate === CFG.today && e.battery !== null ? e.battery + "%" : s.stops}</b><span>${routeDate === CFG.today && e.battery !== null ? "battery" : "stops"}</span></div>`;
    if (!full && $("#detStatus")) {
      $("#detStatus").innerHTML = badgeOf(e);
      $("#detAge").textContent = lastPointText(e);
      $("#detStats").innerHTML = statsHTML;
      return;
    }
    d.innerHTML = `
      <div class="row">${ui.av(e, "lg")}
        <div><div style="font-family:var(--font-head);font-weight:700;font-size:16px">${esc(e.name)}</div><div class="faint" style="font-size:12px">${esc(e.phone || "")}</div></div>
        <button class="more-btn" style="margin-left:auto" id="closeDet" type="button" aria-label="Close"><span class="ms">close</span></button>
      </div>
      <div class="mt-2" id="detStatus">${badgeOf(e)}</div>
      <div class="faint mt-1" style="font-size:12px" id="detAge">${lastPointText(e)}</div>
      <div class="row mt-2" style="gap:8px"><label class="faint" style="font-size:12px" for="rDate">Route of</label><input type="date" class="input" id="rDate" value="${routeDate}" max="${CFG.today}" style="height:34px;flex:1"></div>
      <div class="mini-stats" id="detStats">${statsHTML}
      </div>
      <div id="playBox"></div>
      <div class="row mt-2">
        <a class="btn btn-ink btn-sm" href="${CFG.urls.employee.replace("__ID__", e.id)}"><span class="ms">timeline</span>Employee page</a>
        ${e.phone ? `<a class="btn btn-ghost btn-sm" href="tel:${esc(e.phone.replace(/\s/g, ""))}"><span class="ms">call</span>Call</a>` : ""}
      </div>`;
    if (!d.classList.contains("show")) { d.classList.add("show"); animate(d, { opacity: [0, 1], y: [-12, 0], scale: [.97, 1] }, { spring: true, stiffness: 320, damping: 26 }); }
    $("#closeDet").onclick = closeDetail;
    $("#rDate").onchange = ev => { routeDate = ev.target.value || CFG.today; loadRoute(true); };
    renderPlay();
  }
  function lastPointText(e) {
    if (e.status === "off_duty") return "Not tracked while off duty";
    return e.lat === null ? `No position yet today` : `Last point ${age(e)}${kind(e) === "offline" ? " · shown at last known place" : ""}`;
  }
  function closeDetail() {
    selected = null; routeData = null; stopPlay(); clearRoute(); clearInterval(routeTimer);
    $("#detail").classList.remove("show");
    renderList(); drawMarkers();
  }

  async function loadRoute(fit = true) {
    clearInterval(routeTimer);
    const id = selected;
    try {
      const r = await fetch(CFG.urls.route.replace("__ID__", id) + "?date=" + routeDate, { headers: { Accept: "application/json" } });
      if (!r.ok) throw new Error(r.status);
      const data = await r.json();
      if (selected !== id) return;
      routeData = data;
      renderDetail(true);
      drawRoute(fit);
    } catch (err) { Admin.toast("Couldn't load the route", "error"); }
    if (routeDate === CFG.today) routeTimer = setInterval(() => loadRoute(false), 180000);   // 3 min
  }

  function clearRoute() { routeLayer.forEach(o => o.setMap ? o.setMap(null) : (o.map = null)); routeLayer = []; }
  function pin(cls, html, pos, title) {
    const el = document.createElement("div");
    el.className = "pin-dot " + cls; el.innerHTML = html;
    const m = new gm.AdvancedMarkerElement({ map, position: pos, content: el, title });
    routeLayer.push(m);
    return m;
  }
  function drawRoute(fit) {
    if (!map) return;
    stopPlay(); clearRoute();
    const P = routeData.points;
    // split where the phone sent nothing for longer than gap_min → dashed grey "no data" line
    let seg = [];
    const solid = path => routeLayer.push(new google.maps.Polyline({ map, path, strokeColor: "#2f7a4d", strokeWeight: 4, strokeOpacity: .9,
      icons: [{ icon: { path: google.maps.SymbolPath.FORWARD_OPEN_ARROW, scale: 2.2, strokeColor: "#2f7a4d" }, offset: "60px", repeat: "140px" }] }));
    const gap = path => routeLayer.push(new google.maps.Polyline({ map, path, strokeOpacity: 0,
      icons: [{ icon: { path: "M 0,-1 0,1", strokeOpacity: .9, strokeColor: "#9ca3af", scale: 3 }, offset: "0", repeat: "12px" }] }));
    P.forEach((p, i) => {
      const ll = { lat: p[0], lng: p[1] };
      if (i && p[2] - P[i - 1][2] > CFG.gapSec) { if (seg.length > 1) solid(seg); gap([seg[seg.length - 1], ll]); seg = []; }
      seg.push(ll);
    });
    if (seg.length > 1) solid(seg);
    routeData.stops.forEach((s, i) => pin("stop" + (s.longest ? " longest" : ""), i + 1, s, `Stop ${i + 1} · ${s.from}–${s.to} · ${s.min} min${s.place ? " · " + s.place : ""}`));
    routeData.visits.forEach(v => pin("visit", '<span class="ms">storefront</span>', v, `${v.store || "Visit"} · ${v.at}`));
    if (fit) fitRoute();
  }
  function fitRoute() {
    if (!map || !routeData) return;
    const all = routeData.points.map(p => ({ lat: p[0], lng: p[1] })).concat(routeData.visits);
    if (!all.length) return;
    const b = new google.maps.LatLngBounds();
    all.forEach(p => b.extend(p));
    map.fitBounds(b, 60);
  }

  /* playback: 1× = 5 minutes of the day per second */
  const hm = ts => new Date(ts * 1000).toLocaleTimeString("en-GB", { hour: "2-digit", minute: "2-digit", timeZone: "Asia/Kolkata" });
  function renderPlay() {
    const box = $("#playBox");
    if (!box) return;
    const P = routeData ? routeData.points : [];
    if (!map || P.length < 2) { box.innerHTML = P.length < 2 && routeData ? `<div class="faint" style="font-size:12px">No route for this day.</div>` : ""; return; }
    const t0 = P[0][2], t1 = P[P.length - 1][2];
    box.innerHTML = `<div class="play">
      <button class="btn btn-ghost btn-sm btn-icon" id="pBtn" type="button" aria-label="Play"><span class="ms">play_arrow</span></button>
      <input type="range" id="pRange" min="${t0}" max="${t1}" value="${t0}" step="1" aria-label="Time of day">
      <span class="clock" id="pClock">${hm(t0)}</span>
      <span class="spd">${[1, 2, 4].map(n => `<button type="button" data-spd="${n}" class="${n === 1 ? "on" : ""}">${n}×</button>`).join("")}</span></div>`;
    let speed = 1;
    $$("[data-spd]").forEach(b => b.onclick = () => { speed = +b.dataset.spd; $$("[data-spd]").forEach(x => x.classList.toggle("on", x === b)); });
    const ghost = () => play?.ghost || (play = { ghost: pin("ghost", "", { lat: P[0][0], lng: P[0][1] }, "Playback") }).ghost;
    const seek = t => {
      let i = P.findIndex(p => p[2] >= t); if (i < 0) i = P.length - 1;
      const a = P[Math.max(0, i - 1)], b = P[i], f = b[2] === a[2] ? 1 : Math.min(1, Math.max(0, (t - a[2]) / (b[2] - a[2])));
      ghost().position = { lat: a[0] + (b[0] - a[0]) * f, lng: a[1] + (b[1] - a[1]) * f };
      $("#pClock").textContent = hm(t);
    };
    $("#pRange").oninput = ev => seek(+ev.target.value);
    $("#pBtn").onclick = () => {
      if (play?.raf) return stopPlay(true);
      ghost();
      if (+$("#pRange").value >= t1) $("#pRange").value = t0;
      let last = performance.now(), t = +$("#pRange").value;
      $("#pBtn").innerHTML = '<span class="ms">pause</span>';
      const step = now => {
        t = Math.min(t1, t + (now - last) / 1000 * 300 * speed);   // 300 s of the day per second at 1×
        last = now; $("#pRange").value = t; seek(t);
        if (t >= t1) return stopPlay(true);
        play.raf = requestAnimationFrame(step);
      };
      play.raf = requestAnimationFrame(step);
    };
  }
  function stopPlay(keepGhost) {
    if (play?.raf) cancelAnimationFrame(play.raf);
    if (play) play.raf = null;
    if ($("#pBtn")) $("#pBtn").innerHTML = '<span class="ms">play_arrow</span>';
    if (!keepGhost) play = null;
  }

  poll();
</script>
@endpush
