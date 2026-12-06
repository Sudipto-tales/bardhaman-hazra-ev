/* ev-details.html?model=<id> — data-driven scooter detail page.
   Reads HZ.MODELS + HZ.MODEL_DETAIL + HZ.PACKS (scripts/data.js). Choosing a battery updates
   price, range, battery specs, spec table, savings calculator and enquiry form together.
   Motion: hero reveal + scroll zoom, count-up figures, colour crossfade, mode gauge,
   drag slider (momentum + snap), reading progress, final CTA zoom. Reduced motion respected. */
(() => {
const { $, $$, clamp, reduce } = Site;
const EASE = 'cubic-bezier(.16,1,.3,1)';
const inr = n => '₹' + Math.round(n).toLocaleString('en-IN');
const emi = p => inr(Math.round(p * 1.1 / 24 / 10) * 10);
const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

/* ── model ── */
const q = new URLSearchParams(location.search);
const base = HZ.MODELS.find(m => m.id === q.get('model')) || HZ.MODELS.find(m => m.id === 'matic-s1') || HZ.MODELS[0];
const D = HZ.MODEL_DETAIL[base.id];
const M = { ...base, ...D };
const packs = Object.keys(M.v);                       // ['gr','li'] or ['li']
let pk = packs.includes('li') ? 'li' : packs[0];      // default: lithium if offered
const V = () => M.v[pk], P = () => HZ.PACKS[pk];
const maxKm = Math.max(...packs.map(k => M.v[k].km));
const [first, ...rest] = M.name.split(' ');

document.title = `${M.name} | Hazra Electrical Bike`;
$('meta[name=description]').content = `${M.name}: up to ${maxKm} km claimed range, ${M.top} km/h top speed, from ${inr(M.from)} ex-showroom. Colours, battery options, running cost and full specifications.`;
$('link[rel=canonical]').href = `https://hazraelectricalbike.com/ev-details.html?model=${M.id}`;
$('meta[property="og:title"]').content = document.title;
$$('[data-ride]').forEach(a => a.href = `test-ride.html?model=${M.id}`);
const text = { name: M.name, tag: M.tag, line: M.line, first, last: (rest.join(' ') || M.name) + '.',
  groundTxt: `${M.ground} mm of ground clearance clears speed breakers and potholes.`,
  bootTxt: `${M.boot} litres under the seat — room for a helmet and a laptop bag.` };
$$('[data-m]').forEach(el => { if (text[el.dataset.m] != null) el.textContent = text[el.dataset.m]; });
$('#heroImg').src = M.img; $('#heroImg').style.objectPosition = M.pos; $('#heroImg').alt = M.name;
$('#finImg').src = M.img;
$('#enqModel').value = M.id;
if (!M.lic) $('#careReg').textContent = `The ${M.name} tops out at 25 km/h, so it needs no licence or registration. Ride it home the same day.`;

/* ── count-up: <b data-count="120" data-dec="1"> ── */
const fmtN = (v, d) => d ? v.toFixed(d) : Math.round(v).toLocaleString('en-IN');
function tween(el, to, { dur = 1400, dec = 0, from = 0, pre = '', fmt } = {}) {
  const f = fmt || (v => pre + fmtN(v, dec));
  if (reduce) { el.textContent = f(to); return; }
  cancelAnimationFrame(el._raf); const t0 = performance.now();
  const step = t => { const k = clamp((t - t0) / dur), e = 1 - Math.pow(1 - k, 4); el.textContent = f(from + (to - from) * e); if (k < 1) el._raf = requestAnimationFrame(step); };
  el._raf = requestAnimationFrame(step);
}
const cIO = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting) return; const el = e.target;
  tween(el, +el.dataset.count, { dec: +(el.dataset.dec || 0) }); cIO.unobserve(el); }), { threshold: .5 });
const counts = c => $$('[data-count]', c).forEach(el => { el.textContent = '0'; cIO.observe(el); });

/* ── hero stats ── */
$('#heroStats').innerHTML = [[M.top, 'km/h top speed'], [maxKm, 'km claimed range'], [M.motor[1].toLocaleString('en-IN'), 'W peak power'], [inr(M.from), 'ex-showroom from']]
  .map(([b, s]) => `<div><b>${b}</b><span>${s}</span></div>`).join('');

/* ── highlights ── */
const HL = [
  ['gauge', 'Peak power', `${M.motor[1].toLocaleString('en-IN')} W`, `Instant pull from a ${M.motor[0].toLocaleString('en-IN')} W rated hub motor.`],
  ['route', 'Claimed range', `${maxKm} km`, 'On one full charge in Eco mode, measured on city routes.'],
  ['disc', M.brakes[1] === 'Disc' ? 'Front & rear disc' : M.brakes[0] === 'Disc' ? 'Front disc brake' : 'Combi drum brakes', M.brakes.join(' / '), 'Confident stops in traffic, in the wet and with a passenger.'],
  ['battery-charging', 'Smart BMS', 'Always on', 'Watches every cell for heat, charge and faults.'],
  ['droplets', 'Water resistant', 'IP67 motor', 'Sealed hub motor and battery for monsoon roads.'],
  ['key-round', 'Anti-theft & remote', 'Keyless', 'Remote lock, alarm and find-my-scooter beep.']
];
$('#hl').innerHTML = HL.map(([ic, h, v, p], i) => `<article class="pd-hl__it" data-anim="up" style="--d:${i * .06}s"><span class="pd-hl__n">0${i + 1}</span>
  <span class="card__ico"><i data-lucide="${ic}"></i></span><h3>${h}</h3><b>${esc(v)}</b><p>${p}</p></article>`).join('');

/* ── colours: crossfade between two stacked images ── */
const stage = $('#colStage'), cImgs = $$('.pd-col__img', stage), sw = $('#colSw');
let cIdx = 0, front = 0;
$('#colTot').textContent = String(M.sw.length).padStart(2, '0');
sw.innerHTML = M.sw.map(([hex, name], i) => `<button type="button" role="radio" aria-checked="${i === 0}" aria-label="${esc(name)}" style="--sw:${hex}" data-i="${i}"><span></span></button>`).join('');
function setColour(i, first) {
  cIdx = (i + M.sw.length) % M.sw.length; const [hex, name, img] = M.sw[cIdx];
  stage.style.setProperty('--tint', hex);
  $('#colName').textContent = name; $('#colIdx').textContent = String(cIdx + 1).padStart(2, '0');
  $$('button', sw).forEach((b, k) => b.setAttribute('aria-checked', k === cIdx));
  const next = cImgs[first ? 0 : 1 - front];
  next.src = img || M.img; next.style.objectPosition = M.pos; next.alt = `${M.name} in ${name}`;
  if (!first) { cImgs[front].classList.remove('on'); next.classList.add('on'); front = 1 - front; }
}
sw.addEventListener('click', e => { const b = e.target.closest('button'); if (b) setColour(+b.dataset.i); });
sw.addEventListener('keydown', e => { const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key]; if (!d) return;
  e.preventDefault(); setColour(cIdx + d); $$('button', sw)[cIdx].focus(); });
let sx = null;
stage.addEventListener('pointerdown', e => { sx = e.clientX; });
addEventListener('pointerup', e => { if (sx == null) return; const dx = e.clientX - sx; sx = null; if (Math.abs(dx) > 40) setColour(cIdx + (dx < 0 ? 1 : -1)); });
setColour(0, true);

/* ── design chapters (same behaviour as our-story) ── */
const its = $$('.chap__it'), chImgs = $$('.chap__media img');
const chIO = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting) return; const i = its.indexOf(e.target);
  its.forEach((x, k) => x.classList.toggle('on', k === i)); chImgs.forEach((x, k) => x.classList.toggle('on', k === i)); }), { rootMargin: '-45% 0px -45% 0px' });
its.forEach(x => chIO.observe(x));

/* ── performance figures ── */
const kpis = () => [[M.top, 'km/h top speed'], [maxKm, 'km claimed range'], [M.motor[1], 'W peak power'], [M.load, 'kg load capacity']];
$('#perfKpis').innerHTML = kpis().map(([b, s], i) => `<div data-anim="up" style="--d:${i * .08}s"><b data-count="${b}">0</b><span>${s}</span></div>`).join('');
counts($('#perfKpis'));

/* ── riding modes ── */
const slow = M.top <= 25;
const MODES = [
  { k: 'Eco', spd: slow ? 15 : Math.round(M.top * .55 / 5) * 5, rng: 1, for: 'Daily commute, longest range', txt: 'Gentle pick-up and a lower top speed. Squeezes every kilometre out of the battery.' },
  { k: 'City', spd: slow ? 20 : Math.round(M.top * .8 / 5) * 5, rng: .86, for: 'Traffic and mixed roads', txt: 'Balanced throttle for stop-start traffic. The mode most riders leave it in.' },
  { k: 'Sport', spd: M.top, rng: .72, for: 'Open roads and flyovers', txt: 'Full power and quickest pick-up. Overtake with confidence.' }
];
const tabs = $('.pd-modes__tabs'), arc = $('#gaugeArc');
tabs.innerHTML = MODES.map((m, i) => `<button type="button" role="tab" aria-selected="${i === 0}" data-i="${i}">${m.k}</button>`).join('');
let mode = 0;
function setMode(i, animate = true) {
  const prev = MODES[mode]; mode = i; const m = MODES[i];
  $$('button', tabs).forEach((b, k) => b.setAttribute('aria-selected', k === i));
  tabs.style.setProperty('--x', i);
  arc.style.strokeDashoffset = 100 - (m.spd / Math.max(M.top, 1)) * 92;
  const km = Math.round(V().km * m.rng);
  tween($('#modeSpd'), m.spd, { from: animate ? prev.spd : 0, dur: 900 });
  tween($('#modeKm'), km, { from: animate ? +$('#modeKm').textContent || 0 : 0, dur: 900 });
  $('#modeFor').textContent = m.for; $('#modeTxt').textContent = m.txt;
}
tabs.addEventListener('click', e => { const b = e.target.closest('button'); if (b) setMode(+b.dataset.i); });
tabs.addEventListener('keydown', e => { const d = { ArrowRight: 1, ArrowLeft: -1 }[e.key]; if (!d) return; const i = (mode + d + 3) % 3; setMode(i); $$('button', tabs)[i].focus(); });
const mIO = new IntersectionObserver(es => { if (es[0].isIntersecting) { setMode(0, false); mIO.disconnect(); } }, { threshold: .4 });
arc.style.strokeDashoffset = 100; mIO.observe($('#modes'));

/* ── battery pack toggle + specs ── */
function batSpecs() {
  const v = V(), p = P();
  $('#batSpecs').innerHTML = [['Chemistry', p.name], ['Pack', v.pack], ['Capacity', `${v.kwh} kWh`], ['Claimed range', `${v.km} km`], ['Charging time', p.charge], ['Life', `${p.cycles} cycles`], ['Battery warranty', `${p.warranty} year${p.warranty > 1 ? 's' : ''}`]]
    .map(([k, val]) => `<div><dt>${k}</dt><dd>${val}</dd></div>`).join('');
}
$('#packToggle').innerHTML = packs.map(k => `<button type="button" role="radio" data-k="${k}">${HZ.PACKS[k].name}</button>`).join('');
$('#packToggle').addEventListener('click', e => { const b = e.target.closest('button'); if (b) setPack(b.dataset.k); });
if (packs.length < 2) $('#packToggle').classList.add('one');

/* ── spec accordion ── */
const specGroups = () => { const v = V(), p = P(); return [
  ['Performance', 'gauge', [['Top speed', `${M.top} km/h`], ['Rated power', `${M.motor[0].toLocaleString('en-IN')} W`], ['Peak power', `${M.motor[1].toLocaleString('en-IN')} W`], ['Torque', `${M.torque} Nm`], ['Riding modes', 'Eco · City · Sport'], ['Motor', 'BLDC hub motor, IP67']]],
  ['Battery & charging', 'battery-charging', [['Chemistry', p.name], ['Pack', v.pack], ['Capacity', `${v.kwh} kWh`], ['Claimed range', `${v.km} km`], ['Charging time', p.charge], ['Charger', 'Portable, 15A socket'], ['BMS', 'Smart BMS with thermal cut-off']]],
  ['Chassis & brakes', 'disc', [['Frame', 'Tubular steel'], ['Front suspension', 'Telescopic hydraulic'], ['Rear suspension', 'Dual hydraulic shock absorbers'], ['Front brake', M.brakes[0]], ['Rear brake', M.brakes[1]], ['Wheels', `${M.wheel}" alloy, tubeless tyres`]]],
  ['Dimensions & weight', 'ruler', [['Kerb weight', `${M.kerb} kg`], ['Load capacity', `${M.load} kg`], ['Ground clearance', `${M.ground} mm`], ['Seat height', `${M.seat} mm`], ['Under-seat storage', `${M.boot} L`]]],
  ['Technology & safety', 'cpu', [['Display', 'Digital LCD cluster'], ['Lighting', 'Full LED'], ['Security', 'Remote lock, anti-theft alarm, find-my-scooter'], ['Convenience', 'USB charging, reverse assist, side-stand sensor'], ['Licence & registration', M.lic ? 'Required' : 'Not required (25 km/h)']]],
  ['Warranty', 'badge-check', [['Battery', `${p.warranty} year${p.warranty > 1 ? 's' : ''}`], ['Motor, controller, frame', '1 year + 1 year free on registration'], ['Charger & tyres', '1 year'], ['Extended warranty', 'Up to 2 more years (paid)']]]
]; };
const spec = $('#spec');
function renderSpec() {
  const open = $$('.pd-spec__q', spec).map(b => b.getAttribute('aria-expanded') === 'true');
  spec.innerHTML = specGroups().map(([h, ic, rows], i) => `<div class="pd-spec__g"><button class="pd-spec__q" type="button" aria-expanded="${open.length ? open[i] : i === 0}" aria-controls="sp${i}" id="spq${i}">
    <span class="pd-spec__ic"><i data-lucide="${ic}"></i></span><span>${h}</span><small>${rows.length} items</small><i class="pd-spec__x" aria-hidden="true"></i></button>
    <div class="pd-spec__a" id="sp${i}" role="region" aria-labelledby="spq${i}"><div><dl>${rows.map(([k, v]) => `<div><dt>${k}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl></div></div></div>`).join('');
  syncAll(); Site.icons();
}
const allOpen = () => $$('.pd-spec__q', spec).every(b => b.getAttribute('aria-expanded') === 'true');
const syncAll = () => { $('#specAll span').textContent = allOpen() ? 'Collapse all' : 'Expand all'; };
spec.addEventListener('click', e => { const b = e.target.closest('.pd-spec__q'); if (!b) return; b.setAttribute('aria-expanded', b.getAttribute('aria-expanded') !== 'true'); syncAll(); });
$('#specAll').onclick = () => { const o = !allOpen(); $$('.pd-spec__q', spec).forEach(b => b.setAttribute('aria-expanded', o)); syncAll(); };
$('#specLink').onclick = async () => {
  const url = `${location.origin}${location.pathname}?model=${M.id}#specs`;
  try { await navigator.clipboard.writeText(url); Site.toast('Spec link copied.'); } catch (e) { Site.toast(url); }
};

/* ── savings calculator ── */
const calc = $('#calc'), unit = { km: v => `${v} km`, days: v => `${v} days`, mil: v => `${v} km/l`, pet: v => `₹${v}/l`, tar: v => `₹${(+v).toFixed(1)}/unit`, mnt: v => inr(v) };
const last = {};
function runCalc() {
  const n = k => +calc.elements[k].value;
  Object.keys(unit).forEach(k => { calc.querySelector(`output[data-for=${k}]`).textContent = unit[k](calc.elements[k].value);
    const r = calc.elements[k]; r.style.setProperty('--v', ((r.value - r.min) / (r.max - r.min) * 100) + '%'); });
  const v = V(), kmMonth = n('km') * n('days');
  const cpkP = n('pet') / n('mil'), cpkE = v.kwh / v.km * 1.15 * n('tar');
  const year = Math.max(0, (cpkP - cpkE) * kmMonth * 12 + n('mnt') - 1500);
  const set = (id, val, f) => { tween($(id), val, { from: last[id] || 0, dur: 700, fmt: f }); last[id] = val; };
  set('#svYear', year, inr); set('#svMonth', year / 12, inr); set('#sv5', year * 5, inr);
  set('#cpkP', cpkP, x => '₹' + x.toFixed(2)); set('#cpkE', cpkE, x => '₹' + x.toFixed(2));
  $('#barP').style.width = '100%'; $('#barE').style.width = Math.max(2, cpkE / cpkP * 100) + '%';
}
calc.addEventListener('input', runCalc);

/* ── variants + summary ── */
function renderVariants() {
  $('#varList').innerHTML = packs.map(k => { const v = M.v[k], p = HZ.PACKS[k];
    return `<label class="pd-var__it"><input type="radio" name="pack" value="${k}" ${k === pk ? 'checked' : ''}>
      <span class="pd-var__card"><span class="pd-var__top"><b>${p.name}</b><span class="tag">${v.pack}</span></span>
      <span class="pd-var__px">${inr(v.p)}</span>
      <span class="pd-var__facts"><span><b>${v.km}</b> km range</span><span><b>${p.charge}</b> charge</span><span><b>${p.warranty} yr</b> battery warranty</span></span>
      <span class="pd-var__note">${p.note}</span></span></label>`; }).join('');
  $('#enqVar').innerHTML = packs.map(k => `<option value="${k}" ${k === pk ? 'selected' : ''}>${HZ.PACKS[k].name} · ${M.v[k].pack} · ${inr(M.v[k].p)}</option>`).join('') + '<option value="">Not sure yet</option>';
}
$('#varList').addEventListener('change', e => setPack(e.target.value));
function summary() {
  const v = V(), p = P();
  $('#sumName').textContent = `${M.name} · ${p.name}`;
  $('#sumSub').textContent = `${v.pack} · ${v.kwh} kWh`;
  tween($('#sumPrice'), v.p, { from: last.price || v.p * .9, dur: 800, fmt: inr }); last.price = v.p;
  $('#sumEmi').textContent = emi(v.p);
  $('#sumTicks').innerHTML = [`${v.km} km claimed range`, `${p.charge} full charge`, `${p.warranty}-year battery warranty`, M.lic ? 'Registration help at the showroom' : 'No licence or registration needed']
    .map(t => `<li>${t}</li>`).join('');
}
function setPack(k) {
  if (!M.v[k]) return; pk = k;
  $$('#packToggle button').forEach(b => b.setAttribute('aria-checked', b.dataset.k === k));
  $$('#varList input').forEach(i => i.checked = i.value === k);
  if ($('#enqVar').querySelector(`option[value="${k}"]`)) $('#enqVar').value = k;
  batSpecs(); summary(); runCalc(); renderSpec();
  $('#modeKm').textContent = Math.round(V().km * MODES[mode].rng);
}

/* ── Hazra Care: drag slider with momentum + snap ── */
const vp = $('#careVp'), track = $('#careTrack'), cards = $$('.pd-care__it', track);
let x = 0, startX = 0, startPos = 0, drag = false, moved = 0, vel = 0, lastX = 0, lastT = 0;
const maxX = () => Math.min(0, vp.clientWidth - track.scrollWidth);
const offs = () => cards.map(c => -c.offsetLeft + cards[0].offsetLeft);
function go(to, anim = true) {
  x = clamp(to, maxX(), 0);
  track.style.transition = anim && !reduce ? `transform .9s ${EASE}` : 'none';
  track.style.transform = `translate3d(${x}px,0,0)`;
  const p = maxX() ? x / maxX() : 0;
  $('#careBar').style.transform = `scaleX(${(.2 + p * .8).toFixed(3)})`;
  $('#careP').disabled = x >= 0; $('#careN').disabled = x <= maxX() + 1;
}
const snap = target => { const o = offs(); let best = o[0]; o.forEach(v => { if (Math.abs(v - target) < Math.abs(best - target)) best = v; }); go(Math.max(best, maxX())); };
vp.addEventListener('pointerdown', e => { if (e.button) return; drag = true; moved = 0; startX = lastX = e.clientX; startPos = x; lastT = performance.now(); vel = 0;
  track.style.transition = 'none'; vp.classList.add('drag'); });
addEventListener('pointermove', e => { if (!drag) return; const dx = e.clientX - startX; moved = Math.max(moved, Math.abs(dx));
  if (moved > 4) vp.setPointerCapture?.(e.pointerId);
  const t = performance.now(); vel = (e.clientX - lastX) / Math.max(t - lastT, 1); lastX = e.clientX; lastT = t;
  let nx = startPos + dx; const mx = maxX(); if (nx > 0) nx *= .35; if (nx < mx) nx = mx + (nx - mx) * .35;
  x = nx; track.style.transform = `translate3d(${x}px,0,0)`; });
addEventListener('pointerup', () => { if (!drag) return; drag = false; vp.classList.remove('drag'); snap(x + vel * 260); });
vp.addEventListener('click', e => { if (moved > 6) { e.preventDefault(); e.stopPropagation(); } }, true);
vp.addEventListener('dragstart', e => e.preventDefault());
const nearest = () => { const o = offs(); return o.reduce((b, v, i) => Math.abs(v - x) < Math.abs(o[b] - x) ? i : b, 0); };
$('#careP').onclick = () => go(offs()[Math.max(nearest() - 1, 0)]);
$('#careN').onclick = () => { const o = offs(); go(Math.max(o[Math.min(nearest() + 1, o.length - 1)], maxX())); };
vp.tabIndex = 0; vp.setAttribute('aria-label', 'Hazra Care — use arrow keys to scroll');
vp.addEventListener('keydown', e => { if (e.key === 'ArrowRight') { e.preventDefault(); $('#careN').click(); } if (e.key === 'ArrowLeft') { e.preventDefault(); $('#careP').click(); } });
track.addEventListener('focusin', e => { const c = e.target.closest('.pd-care__it'); if (c) { vp.scrollLeft = 0; go(Math.max(-c.offsetLeft + cards[0].offsetLeft, maxX())); } });
addEventListener('resize', () => go(x, false));

/* ── more models: closest in price ── */
$('#moreList').innerHTML = HZ.MODELS.filter(m => m.id !== M.id).sort((a, b) => Math.abs(a.from - M.from) - Math.abs(b.from - M.from)).slice(0, 3)
  .map((m, i) => `<a class="pd-more" href="ev-details.html?model=${m.id}" data-anim="up" style="--d:${i * .08}s" data-cursor="View">
    <span class="pd-more__img"><img src="${m.img}" alt="" loading="lazy" style="object-position:${m.pos}"><span class="cut cut--tl"><span class="tag">${esc(m.tag)}</span></span></span>
    <span class="pd-more__b"><span><b class="h4">${esc(m.name)}</b><small>${m.top} km/h · ${m.range} km · from ${inr(m.from)}</small></span><span class="rbtn"><i data-lucide="arrow-up-right"></i></span></span></a>`).join('');

/* ── reading progress pill ── */
const prog = $('#prog'), secs = $$('main > section[data-label]');
let curSec = '';
function progress() {
  const vh = innerHeight, docH = document.documentElement.scrollHeight - vh, y = scrollY;
  $('#progPct').textContent = Math.round(docH > 0 ? clamp(y / docH) * 100 : 0);
  let s = secs[0]; secs.forEach(x => { if (x.getBoundingClientRect().top < vh * .45) s = x; });
  if (s.dataset.label !== curSec) { curSec = s.dataset.label; $('#progSec').textContent = curSec; }
  const foot = $('.foot'), fr = foot ? foot.getBoundingClientRect().top : 1e9;
  prog.classList.toggle('on', y > vh * .7 && fr > vh - 40);
}

/* ── hero zoom + final CTA (as our-story) ── */
const hero = $('#shero'), fin = $('#final');
function tick() {
  const vh = innerHeight, r = hero.getBoundingClientRect();
  if (!reduce && r.bottom > 0) hero.style.setProperty('--sy', clamp(-r.top / vh).toFixed(3));
  const f = fin.getBoundingClientRect();
  if (f.top < vh && f.bottom > 0) { const p = reduce || innerWidth <= 800 ? 1 : clamp(-f.top / (fin.offsetHeight - vh) * 1.4); fin.style.setProperty('--p', p.toFixed(3)); fin.classList.toggle('on', p > .35 || innerWidth <= 800); }
  progress();
}
addEventListener('scroll', () => requestAnimationFrame(tick), { passive: true }); addEventListener('resize', tick);

/* ── boot ── */
renderVariants(); setPack(pk); go(0, false); tick();
Site.reveal(); Site.icons();
})();
