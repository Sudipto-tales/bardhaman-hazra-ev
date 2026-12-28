/* ev-details?model=<slug> — scooter detail page, built from the live catalogue.
   Reads HZ.MODELS (data.js, replaced by the server's #catalog-data — AppServiceProvider::mapToCatalog()).
   M.bro (server only) = published brochures → hero download buttons; the html/website prototype has none.
   Only published catalogue facts are shown: range, charging, battery options, load, warranty, brakes,
   suspension, wheels, dimensions, features, colours. There are no prices, top speeds or kWh figures,
   so the riding-mode gauge and the running-cost calculator are removed. Price = one ex-showroom
   "from" price per model (M.price, dealer list), else "Price on request".
   (html/website/scripts/pages/ev-details.js keeps the design prototype built on HZ.MODEL_DETAIL.)
   Motion: hero reveal + scroll zoom, count-up figures, colour crossfade, drag slider, reading progress. */
(() => {
const { $, $$, clamp, reduce } = Site;
const EASE = 'cubic-bezier(.16,1,.3,1)';
const slug = t => String(t || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const asset = f => $('#heroImg').getAttribute('src').replace(/[^/]+$/, f);   // same folder as the page's own assets

/* ── model ── */
const q = new URLSearchParams(location.search);
const idx = Math.max(0, HZ.MODELS.findIndex(m => m.id === q.get('model')));
const M = HZ.MODELS[idx], S = M.specs || {};
const imgs = (M.imgs && M.imgs.length ? M.imgs : [M.img]).filter(Boolean);
const CUTS = new Set(M.cuts || []);                                          // server-checked transparent photos (any format)
const isCut = src => CUTS.has(src) || /\.png(\?|$)/i.test(src || '');       // transparent cut-outs: show whole, never crop
const words = M.name.split(' '), first = words[0], rest = words.slice(1).join(' ');
const warrTxt = M.warr != null ? `${M.warr} year${M.warr > 1 ? 's' : ''}` : S['Vehicle Warranty'];
const PACK = { li: { name: 'Lithium-ion', note: 'Lighter pack with a longer service life.', w: /Li[^·]*?(\d[\d+]*\s*yrs?)/i },
               gr: { name: 'Lead-graphene', note: 'Lower upfront cost; a heavier pack.', w: /Graphene[^·]*?(\d[\d+]*\s*yrs?)/i } };
let packs = (M.packs || []).filter(k => PACK[k]); if (!packs.length) packs = ['li'];
let pk = packs[0];
const battW = k => { const m = String(S['Battery Warranty'] || '').match(PACK[k].w); return m ? m[1].replace(/yrs?$/i, 'yr').replace(/(\d)\s*yr/, '$1 yr') : null; };

document.title = `${M.name} | Hazra Electrical Bike`;
$('meta[name=description]').content = `${M.name}${M.cat ? ` (${M.cat})` : ''}: ${[M.range && `up to ${M.range} km range`, M.chg && `${M.chg} charging`, warrTxt && `${warrTxt} warranty`].filter(Boolean).join(', ')}. Battery options, colours and full specifications.`;
$('link[rel=canonical]').href = `https://hazraelectricalbike.com/ev-details.html?model=${M.id}`;
$('meta[property="og:title"]').content = document.title;
if (M.img) $('meta[property="og:image"]').content = M.img;
$$('[data-ride]').forEach(a => a.href = `test-ride.html?model=${M.id}`);
const text = { name: M.name, tag: M.tag || M.cat || 'Electric scooter', line: M.cat && M.tag !== M.cat ? M.cat : '',
  first, last: (rest || M.cat || 'Electric') + '.', groundTxt: '', bootTxt: '' };
$$('[data-m]').forEach(el => { if (text[el.dataset.m] != null) el.textContent = text[el.dataset.m]; });
$('#enqModel').value = M.id;

/* ── sections the catalogue has no figures for ── */
$('#savings')?.remove();                                    // needs kWh per km — not published
$('#modes')?.remove();                                      // needs top speed — not published

/* ── hero ── */
const hero = $('#shero'), heroImg = $('#heroImg');
const fitHero = () => { const w = heroImg.naturalWidth, h = heroImg.naturalHeight;
  hero.classList.toggle('pd-hero--fit', isCut(heroImg.src) || (w && w / h < 1.4)); };
heroImg.addEventListener('load', fitHero);
hero.style.setProperty('--tint', M.color || '#f0532b');
if (imgs[0]) { heroImg.src = imgs[0]; heroImg.style.objectPosition = M.pos; heroImg.alt = M.name; }
$('#finImg').src = imgs[0] || $('#finImg').src; $('#finImg').classList.toggle('pd-fit', isCut(imgs[0]));
$('#heroStats').innerHTML = [[M.range != null && `${M.range}`, 'km claimed range'], [M.chg, 'charging time'], [M.load, 'max load'], [warrTxt, 'vehicle warranty']]
  .filter(([b]) => b).map(([b, s]) => `<div><b>${esc(b)}</b><span>${s}</span></div>`).join('');

/* ── count-up: <b data-count="120"> ── */
function tween(el, to, { dur = 1400, from = 0, fmt = v => Math.round(v).toLocaleString('en-IN') } = {}) {
  if (reduce) { el.textContent = fmt(to); return; }
  cancelAnimationFrame(el._raf); const t0 = performance.now();
  const step = t => { const k = clamp((t - t0) / dur), e = 1 - Math.pow(1 - k, 4); el.textContent = fmt(from + (to - from) * e); if (k < 1) el._raf = requestAnimationFrame(step); };
  el._raf = requestAnimationFrame(step);
}
const cIO = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting) return; tween(e.target, +e.target.dataset.count); cIO.unobserve(e.target); }), { threshold: .5 });

/* ── highlights (all from the spec sheet) ── */
const brakes = S.Brakes || '';
const HL = [
  ['route', 'Claimed range', M.range != null ? `Up to ${M.range} km` : S.Range, 'Published figure. Real range depends on the battery, load and how you ride.'],
  ['plug-zap', 'Charging', M.chg, 'Time for a full charge of the battery.'],
  ['battery-charging', 'Battery options', packs.map(k => PACK[k].name).join(' · ') + (M.volt ? ` (${M.volt})` : ''), 'Choose the pack that suits your budget and daily distance.'],
  ['disc', /dual disc/i.test(brakes) ? 'Dual disc brakes' : /disc/i.test(brakes) ? 'Front disc brake' : 'Brakes', brakes.replace(/\s+with\s+/i, ' + '), /regenerative/i.test(brakes) ? 'Regenerative braking puts a little charge back at every stop.' : 'Front and rear braking set-up.'],
  ['weight', 'Max load', M.load, 'Rider, pillion and luggage together.'],
  ['badge-check', 'Vehicle warranty', warrTxt, S['Vehicle Warranty'] && /\(/.test(S['Vehicle Warranty']) ? S['Vehicle Warranty'].replace(/^[^(]*\(|\)$/g, '').replace(/^./, c => c.toUpperCase()) + '.' : 'Register on the day of purchase to activate it.']
].filter(([, , v]) => v);
$('#hl').innerHTML = HL.map(([ic, h, v, p], i) => `<article class="pd-hl__it" data-anim="up" style="--d:${i * .06}s"><span class="pd-hl__n">0${i + 1}</span>
  <span class="card__ico"><i data-lucide="${ic}"></i></span><h3>${esc(h)}</h3><b>${esc(v)}</b><p>${esc(p)}</p></article>`).join('');
if (HL.length !== 6) $('#highlights h2').innerHTML = `The <span class="it">highlights.</span>`;

/* ── colours: real per-colour photos → swatch picker; otherwise the published colour names ── */
const stage = $('#colStage'), cImgs = $$('.pd-col__img', stage), sw = $('#colSw');
const names = String(S['Available colours'] || '').split(',').map(s => s.trim()).filter(Boolean);
$('#col .ph')?.remove();
if (M.sw && M.sw.length > 1) {
  let cIdx = 0, front = 0;
  $('#colTot').textContent = String(M.sw.length).padStart(2, '0');
  sw.innerHTML = M.sw.map(([hex, name], i) => `<button type="button" role="radio" aria-checked="${i === 0}" aria-label="${esc(name)}" style="--sw:${hex}" data-i="${i}"><span></span></button>`).join('');
  // The picked colour drives the whole page: hero + finale photos follow it (fades in once loaded).
  const swapMain = (src, alt) => {
    if (!src) return;
    const fin = $('#finImg'), im = new Image();
    im.onload = im.onerror = () => {
      const put = () => { heroImg.src = src; heroImg.alt = alt; fin.src = src; fin.alt = alt; fin.classList.toggle('pd-fit', isCut(src)); heroImg.style.opacity = ''; };
      if (reduce) return put();
      heroImg.style.transition = 'opacity .25s ease'; heroImg.style.opacity = '0'; setTimeout(put, 250);
    };
    im.src = src;
  };
  const setColour = (i, init) => {
    cIdx = (i + M.sw.length) % M.sw.length; const [hex, name, img] = M.sw[cIdx];
    stage.style.setProperty('--tint', hex);
    $('#colName').textContent = name; $('#colIdx').textContent = String(cIdx + 1).padStart(2, '0');
    $$('button', sw).forEach((b, k) => b.setAttribute('aria-checked', k === cIdx));
    const next = cImgs[init ? 0 : 1 - front];
    next.src = img || M.img; next.alt = `${M.name} in ${name}`; next.classList.add('pd-fit');
    if (!init) { cImgs[front].classList.remove('on'); next.classList.add('on'); front = 1 - front; swapMain(img, next.alt);
      history.replaceState(null, '', `?model=${M.id}&c=${slug(name)}`); }
  };
  sw.addEventListener('click', e => { const b = e.target.closest('button'); if (b) setColour(+b.dataset.i); });
  sw.addEventListener('keydown', e => { const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key]; if (!d) return;
    e.preventDefault(); setColour(cIdx + d); $$('button', sw)[cIdx].focus(); });
  let sx = null;
  stage.addEventListener('pointerdown', e => { sx = e.clientX; });
  addEventListener('pointerup', e => { if (sx == null) return; const dx = e.clientX - sx; sx = null; if (Math.abs(dx) > 40) setColour(cIdx + (dx < 0 ? 1 : -1)); });
  // ?c=<colour> (from a Scooters-page card) opens the page in that colour
  const want = M.sw.findIndex(([, name]) => slug(name) === slug(q.get('c')));
  setColour(Math.max(0, want), true);
  if (want >= 0) swapMain(M.sw[want][2], `${M.name} in ${M.sw[want][1]}`);
} else if (names.length && imgs[0]) {
  stage.style.setProperty('--tint', M.color || '#f0532b'); stage.removeAttribute('data-cursor');
  cImgs[0].src = imgs[0]; cImgs[0].alt = M.name; cImgs[0].classList.add('pd-fit');
  stage.querySelector('.cut')?.remove();
  $('#colName').textContent = `${names.length} colour${names.length > 1 ? 's' : ''}`;
  sw.removeAttribute('role'); sw.classList.add('pd-col__chips');
  sw.innerHTML = names.map(n => `<span>${esc(n)}</span>`).join('');
  $('#col .muted').textContent = 'Photo shows one finish. See every colour at the showroom.';
} else $('#colours')?.remove();

/* ── design chapters: one per spec group the model publishes ── */
const dims = [S.Dimensions && `${S.Dimensions} (L × W × H)`, S['Seat height'] && `seat ${S['Seat height']}`, S['Ground clearance'] && `ground clearance ${S['Ground clearance']}`,
  S['Kerb weight'] && `kerb weight ${S['Kerb weight']}`, S.Boot && `${S.Boot} under the seat`].filter(Boolean);
const CH = [
  (S.Suspension || S.Wheels) && ['Suspension & wheels', 'Made for real roads', [S.Suspension, S.Wheels && `${S.Wheels} wheels`].filter(Boolean).join('. ') + '.'],
  brakes && ['Brakes', 'Stops you can trust', brakes.replace(/^./, c => c.toUpperCase()) + '.'],
  dims.length && ['Size', 'Sized for every day', dims.join(' · ').replace(/^./, c => c.toUpperCase()) + '.'],
  S['Key Features'] && ['Features', 'Everyday tech', S['Key Features'] + '.']
].filter(Boolean);
const chItems = $$('.chap__it'), chMedia = $$('.chap__media img');
chItems.forEach((el, i) => {
  const c = CH[i]; if (!c) { el.remove(); chMedia[i]?.remove(); return; }
  el.innerHTML = `<span class="chap__yr">0${i + 1}</span><span class="mono">${esc(c[0])}</span><h3>${esc(c[1])}</h3><p>${esc(c[2])}</p>`;
  const src = imgs[i % imgs.length];
  if (chMedia[i] && src) { chMedia[i].src = src; chMedia[i].removeAttribute('style'); chMedia[i].classList.toggle('pd-fit', isCut(src)); }
});
$('#design .lead').textContent = `What the ${M.name} is built with, from the published spec sheet.`;
if (!CH.length) $('#design')?.remove();
const its = $$('.chap__it'), chImgs = $$('.chap__media img');
const chIO = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting) return; const i = its.indexOf(e.target);
  its.forEach((x, k) => x.classList.toggle('on', k === i)); chImgs.forEach((x, k) => x.classList.toggle('on', k === i)); }), { rootMargin: '-45% 0px -45% 0px' });
its.forEach(x => chIO.observe(x));

/* ── performance figures ── */
const grade = parseInt(S.Gradeability, 10), load = parseInt(M.load, 10);
const KP = [[M.range, 'km claimed range'], [load, 'kg max load'], [grade, '° gradeability'], [M.warr, `year${M.warr > 1 ? 's' : ''} vehicle warranty`]].filter(([b]) => b > 0);
$('#perfKpis').innerHTML = KP.map(([b, s], i) => `<div data-anim="up" style="--d:${i * .08}s"><b data-count="${b}">0</b><span>${s}</span></div>`).join('');
$$('#perfKpis [data-count]').forEach(el => cIO.observe(el));
$('#performance .lead').textContent = [S.Motor && `${S.Motor} motor.`, S['Ride modes'] && `Ride modes: ${S['Ride modes']}.`].filter(Boolean).join(' ') || `The ${M.name}'s published figures.`;
if (!KP.length) $('#performance')?.remove();

/* ── battery ── */
const battImg = $('#battery .story-img img');
if (battImg) { battImg.src = asset(pk === 'gr' && packs.length === 1 ? 'batt-lead.webp' : 'batt-li.webp'); battImg.alt = 'Battery pack'; battImg.removeAttribute('style'); battImg.classList.add('pd-fit'); }
$('#battery .lead').textContent = packs.length > 1
  ? `Choose lithium-ion or lead-graphene${M.volt ? ` (${M.volt})` : ''}. ${M.chg ? `Both charge fully in ${M.chg}.` : ''}`
  : `${PACK[pk].name}${M.volt ? ` (${M.volt})` : ''}.${M.chg ? ` Charges fully in ${M.chg}.` : ''}`;
function batSpecs() {
  $('#batSpecs').innerHTML = [['Chemistry', PACK[pk].name], ['Voltage', M.volt], ['Claimed range', M.range != null && `Up to ${M.range} km`], ['Charging time', M.chg], ['Battery warranty', battW(pk)]]
    .filter(([, v]) => v).map(([k, v]) => `<div><dt>${k}</dt><dd>${esc(v)}</dd></div>`).join('');
}
$('#packToggle').innerHTML = packs.map(k => `<button type="button" role="radio" data-k="${k}">${PACK[k].name}</button>`).join('');
$('#packToggle').addEventListener('click', e => { const b = e.target.closest('button'); if (b) setPack(b.dataset.k); });
if (packs.length < 2) $('#packToggle').classList.add('one');

/* ── lifestyle gallery: the model's own extra photos first, then brand shots ── */
const extra = [...imgs.slice(1), ...['dynamo-lima-cream.webp', 'dynamo-hero-night.webp', 'dynamo-storm.webp'].map(asset)];
$$('#gallery .hgal__item img').forEach(img => {
  if (!/scutie|storm\.webp/.test(img.getAttribute('src'))) return;      // keep the showroom photos
  const src = extra.shift(); if (!src) return;
  img.src = src; img.removeAttribute('style'); img.alt = `${M.name} electric scooter`; img.classList.toggle('pd-fit', isCut(src));
});

/* ── spec accordion: the published spec sheet, grouped ── */
const GROUPS = [
  ['Range & battery', 'battery-charging', ['Range', 'Charging', 'Battery', 'Battery Warranty', 'Motor', 'Gradeability', 'Ride modes']],
  ['Chassis & brakes', 'disc', ['Brakes', 'Suspension', 'Wheels']],
  ['Dimensions & weight', 'ruler', ['Dimensions', 'Seat height', 'Ground clearance', 'Kerb weight', 'Boot', 'Max Load']],
  ['Features', 'cpu', ['Headlamp', 'Display', 'Key Features', 'Available colours']],
  ['Warranty', 'badge-check', ['Vehicle Warranty']]
];
const used = new Set(GROUPS.flatMap(g => g[2]));
const other = Object.keys(S).filter(k => !used.has(k));
const specGroups = [...GROUPS, ['More', 'list', other]].map(([h, ic, keys]) => [h, ic, keys.filter(k => S[k]).map(k => [k === 'Max Load' ? 'Max load' : k, S[k]])]).filter(g => g[2].length);
const spec = $('#spec');
spec.innerHTML = specGroups.map(([h, ic, rows], i) => `<div class="pd-spec__g"><button class="pd-spec__q" type="button" aria-expanded="${i === 0}" aria-controls="sp${i}" id="spq${i}">
  <span class="pd-spec__ic"><i data-lucide="${ic}"></i></span><span>${h}</span><small>${rows.length} item${rows.length > 1 ? 's' : ''}</small><i class="pd-spec__x" aria-hidden="true"></i></button>
  <div class="pd-spec__a" id="sp${i}" role="region" aria-labelledby="spq${i}"><div><dl>${rows.map(([k, v]) => `<div><dt>${esc(k)}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl></div></div></div>`).join('');
const allOpen = () => $$('.pd-spec__q', spec).every(b => b.getAttribute('aria-expanded') === 'true');
const syncAll = () => { $('#specAll span').textContent = allOpen() ? 'Collapse all' : 'Expand all'; };
spec.addEventListener('click', e => { const b = e.target.closest('.pd-spec__q'); if (!b) return; b.setAttribute('aria-expanded', b.getAttribute('aria-expanded') !== 'true'); syncAll(); });
$('#specAll').onclick = () => { const o = !allOpen(); $$('.pd-spec__q', spec).forEach(b => b.setAttribute('aria-expanded', o)); syncAll(); };
$('#specLink').onclick = async () => {
  const url = `${location.origin}${location.pathname}?model=${M.id}#specs`;
  try { await navigator.clipboard.writeText(url); Site.toast('Spec link copied.'); } catch (e) { Site.toast(url); }
};
syncAll();
$('#specs p.mono').textContent = 'Figures as published by Dynamo. Real-world range depends on the battery option, load, riding style and conditions.';

/* ── care: real warranty ── */
$('#careWarranty').textContent = [warrTxt && `${warrTxt} vehicle warranty${S['Vehicle Warranty'] && /\(/.test(S['Vehicle Warranty']) ? ' (' + S['Vehicle Warranty'].replace(/^[^(]*\(|\)$/g, '') + ')' : ''}.`,
  S['Battery Warranty'] && `Battery: ${S['Battery Warranty']}.`, 'Register on the day of purchase to activate it.'].filter(Boolean).join(' ');

/* ── battery choice + summary (one "from" price per model, not per battery) ── */
const priceTxt = M.price ? 'From ₹' + Number(M.price).toLocaleString('en-IN') : 'Price on request';
$('#price .lead').textContent = M.price
  ? 'Ex-showroom starting price. The final price depends on the battery, your city, insurance and registration. Ask the showroom for a written on-road quote.'
  : 'Prices depend on the battery, your city and current offers. Ask the showroom for a written on-road quote.';
$('#sumEmi')?.closest('p')?.remove();
function renderVariants() {
  $('#varList').innerHTML = packs.map(k => `<label class="pd-var__it"><input type="radio" name="pack" value="${k}" ${k === pk ? 'checked' : ''}>
    <span class="pd-var__card"><span class="pd-var__top"><b>${PACK[k].name}</b>${M.volt ? `<span class="tag">${esc(M.volt)}</span>` : ''}</span>
    <span class="pd-var__px">${priceTxt}</span>
    <span class="pd-var__facts">${[M.range != null && `<span><b>${M.range}</b> km range</span>`, M.chg && `<span><b>${esc(M.chg)}</b> charge</span>`, battW(k) && `<span><b>${esc(battW(k))}</b> battery warranty</span>`].filter(Boolean).join('')}</span>
    <span class="pd-var__note">${PACK[k].note}</span></span></label>`).join('');
  $('#enqVar').innerHTML = packs.map(k => `<option value="${k}" ${k === pk ? 'selected' : ''}>${PACK[k].name}${M.volt ? ' · ' + esc(M.volt) : ''}</option>`).join('') + '<option value="">Not sure yet</option>';
}
$('#varList').addEventListener('change', e => setPack(e.target.value));
function summary() {
  $('#sumName').textContent = `${M.name} · ${PACK[pk].name}`;
  $('#sumSub').textContent = [M.volt, M.cat].filter(Boolean).join(' · ');
  $('#sumPrice').textContent = priceTxt;
  $('#sumTicks').innerHTML = [M.range != null && `Up to ${M.range} km claimed range`, M.chg && `${M.chg} full charge`, warrTxt && `${warrTxt} vehicle warranty`, battW(pk) && `${battW(pk)} battery warranty`, 'Registration help at the showroom']
    .filter(Boolean).slice(0, 4).map(t => `<li>${esc(t)}</li>`).join('');
}
function setPack(k) {
  if (!packs.includes(k)) return; pk = k;
  $$('#packToggle button').forEach(b => b.setAttribute('aria-checked', b.dataset.k === k));
  $$('#varList input').forEach(i => i.checked = i.value === k);
  if ($('#enqVar').querySelector(`option[value="${k}"]`)) $('#enqVar').value = k;
  batSpecs(); summary();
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

/* ── more models: the neighbours in catalogue order ── */
$('#moreList').innerHTML = HZ.MODELS.map((m, i) => [m, Math.abs(i - idx)]).filter(([m]) => m.id !== M.id).sort((a, b) => a[1] - b[1]).slice(0, 3)
  .map(([m], i) => `<a class="pd-more" href="ev-details.html?model=${m.id}" data-anim="up" style="--d:${i * .08}s" data-cursor="View">
    <span class="pd-more__img">${m.img ? `<img class="pd-fit" src="${m.img}" alt="" loading="lazy">` : ''}<span class="cut cut--tl"><span class="tag">${esc(m.tag || m.cat || '')}</span></span></span>
    <span class="pd-more__b"><span><b class="h4">${esc(m.name)}</b><small>${[m.range != null && `${m.range} km`, m.chg, m.warr != null && `${m.warr} yr warranty`].filter(Boolean).map(esc).join(' · ')}</small></span><span class="rbtn"><i data-lucide="arrow-up-right"></i></span></span></a>`).join('');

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
const fin = $('#final');
function tick() {
  const vh = innerHeight, r = hero.getBoundingClientRect();
  if (!reduce && r.bottom > 0) hero.style.setProperty('--sy', clamp(-r.top / vh).toFixed(3));
  const f = fin.getBoundingClientRect();
  if (f.top < vh && f.bottom > 0) { const p = reduce || innerWidth <= 800 ? 1 : clamp(-f.top / (fin.offsetHeight - vh) * 1.4); fin.style.setProperty('--p', p.toFixed(3)); fin.classList.toggle('on', p > .35 || innerWidth <= 800); }
  progress();
}
addEventListener('scroll', () => requestAnimationFrame(tick), { passive: true }); addEventListener('resize', tick);

/* ── brochures (18h, server data only): one button per published PDF next to the hero CTAs ── */
if (Array.isArray(M.bro) && M.bro.length) {
  $('.pd-hero__cta')?.insertAdjacentHTML('beforeend', M.bro.map(([t, u]) =>
    `<a class="btn pd-btn--glass" href="${esc(u)}" target="_blank" rel="noopener" title="${esc(t)}"><i data-lucide="file-down"></i> ${M.bro.length > 1 ? esc(t) : 'Download brochure'}</a>`).join(''));
}

/* ── boot ── */
renderVariants(); setPack(pk); go(0, false); tick();
Site.reveal(); Site.icons();
})();
