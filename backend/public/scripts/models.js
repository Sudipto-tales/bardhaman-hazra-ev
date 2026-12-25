/* models.html — hero turntable dial, plain-language search, filters,
   FLIP-animated grid, hover video and drag-to-rotate 360° turntable. */
(() => {
const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
const reduce = matchMedia('(prefers-reduced-motion:reduce)').matches;
const fine = matchMedia('(hover:hover) and (pointer:fine)').matches;
const clamp = (v, a = 0, b = 1) => Math.min(Math.max(v, a), b);
const root = document.documentElement;
const inr = n => '₹' + Math.round(n).toLocaleString('en-IN');
const kfmt = n => n >= 100000 ? '₹' + (n / 100000).toFixed(n % 100000 ? 2 : 0) + 'L' : '₹' + Math.round(n / 1000) + 'k';
const emi = p => inr(Math.round(p * 1.1 / 24 / 10) * 10);

/* ───────── DATA (prototype content — confirm before launch) ─────────
   Each model has one or two battery variants: gr = graphene, li = lithium-ion.
   vid:    base path of the hover video, served as .webm and .mp4.
           Every model points at the same reel for now; vt = start second.
   frames: optional real 360° image sequence, e.g. 36 files
           ['assets/products/matic-s1/360/01.webp', …]. Without it the
           card falls back to a turntable effect on the cutout image. */
const V = { gr: { lbl: 'Graphene', chg: '6–8h' }, li: { lbl: 'Lithium-ion', chg: '4–5h' } };
const DEMO = [
 { id:'matic-s1', n:'Matic S1', c:'#7b2ff7', tag:'Bestseller', cats:['City commute','Family'], r:4.8, rv:212, spd:55, img:'scutie_light', pos:'62% 70%',
   sw:[['#7b2ff7','violet purple'],['#12a5e0','blue'],['#f0532b','red']], vid:'assets/1', vt:0,
   v:{ gr:{p:61062,km:110,kwh:2.2,pack:'60V 36Ah'}, li:{p:72679,km:120,kwh:2.6,pack:'60V 42Ah'} } },
 { id:'matic-pro', n:'Matic Pro', c:'#3a1a6b', tag:'Top range', cats:['Long range','Family'], r:4.9, rv:388, spd:65, img:'dark_scutie', pos:'62% 70%',
   sw:[['#3a1a6b','indigo black dark'],['#f7941d','orange'],['#a41fbf','magenta pink purple']], vid:'assets/1', vt:4,
   v:{ li:{p:79400,km:200,kwh:3.2,pack:'72V 45Ah'} } },
 { id:'matic-zip', n:'Matic Zip', c:'#f0532b', tag:'New', cats:['College','City commute'], r:4.6, rv:119, spd:25, img:'scutie_light', pos:'40% 75%',
   sw:[['#f0532b','red'],['#efeaf8','white pearl'],['#15110e','black']], vid:'assets/1', vt:8,
   v:{ li:{p:38500,km:85,kwh:2.0,pack:'60V 34Ah'} } },
 { id:'matic-eco', n:'Matic Eco', c:'#f0532b', tag:'Value', cats:['City commute','Budget'], r:4.7, rv:156, spd:50, img:'scutie_light', pos:'85% 60%',
   sw:[['#f0532b','red'],['#efeaf8','white pearl'],['#12a5e0','blue']], vid:'assets/1', vt:12,
   v:{ gr:{p:54900,km:100,kwh:2.1,pack:'60V 35Ah'}, li:{p:66300,km:110,kwh:2.4,pack:'60V 40Ah'} } },
 { id:'matic-mini', n:'Matic Mini', c:'#12a5e0', tag:'Under ₹40k', cats:['College','Budget'], r:4.4, rv:73, spd:25, img:'dark_scutie', pos:'30% 70%',
   sw:[['#12a5e0','blue'],['#f7941d','orange'],['#efeaf8','white pearl']], vid:'assets/1', vt:16,
   v:{ gr:{p:36900,km:70,kwh:1.7,pack:'48V 36Ah'}, li:{p:41500,km:80,kwh:1.9,pack:'48V 40Ah'} } },
 { id:'matic-city', n:'Matic City', c:'#a41fbf', tag:'Commuter', cats:['City commute'], r:4.6, rv:94, spd:45, img:'dark_scutie', pos:'85% 60%',
   sw:[['#a41fbf','magenta pink purple'],['#3a1a6b','indigo dark'],['#7b2ff7','violet purple']], vid:'assets/1', vt:20,
   v:{ gr:{p:49750,km:90,kwh:2.0,pack:'60V 32Ah'}, li:{p:58900,km:95,kwh:2.2,pack:'60V 36Ah'} } },
 { id:'matic-go', n:'Matic Go', c:'#f7941d', tag:'Lowest price', cats:['Budget','College'], r:4.3, rv:58, spd:25, img:'scutie_light', pos:'55% 80%',
   sw:[['#f7941d','orange yellow'],['#15110e','black'],['#12a5e0','blue']], vid:'assets/1', vt:24,
   v:{ gr:{p:34990,km:65,kwh:1.6,pack:'48V 32Ah'}, li:{p:39900,km:95,kwh:2.3,pack:'60V 38Ah'} } },
 { id:'matic-lite', n:'Matic Lite', c:'#f7941d', tag:'No licence', cats:['College'], r:4.5, rv:61, spd:25, img:'scutie_light', pos:'45% 80%',
   sw:[['#f7941d','orange'],['#efeaf8','white pearl'],['#f0532b','red']], vid:'assets/1', vt:28,
   v:{ gr:{p:42400,km:80,kwh:1.9,pack:'48V 40Ah'}, li:{p:51100,km:85,kwh:2.1,pack:'60V 35Ah'} } },
 { id:'matic-cargo', n:'Matic Cargo', c:'#15110e', tag:'Workhorse', cats:['Delivery','Long range'], r:4.5, rv:40, spd:50, img:'dark_scutie', pos:'50% 60%',
   sw:[['#15110e','black'],['#efeaf8','white'],['#f7941d','orange']], vid:'assets/1', vt:32,
   v:{ li:{p:84500,km:130,kwh:3.0,pack:'72V 42Ah'} } },
 { id:'matic-x', n:'Matic X', c:'#12a5e0', tag:'Flagship', cats:['High speed','Long range'], r:5.0, rv:28, spd:70, img:'storm', pos:'50% 50%',
   sw:[['#efeaf8','white pearl'],['#3a1a6b','indigo dark'],['#12a5e0','blue']], vid:'assets/1', vt:36,
   v:{ li:{p:104900,km:180,kwh:3.0,pack:'72V 42Ah'} } },
];
// Live catalogue injected by the page (AppServiceProvider → site.models). Falls back to the
// demo set when empty so the page never breaks. Missing fields (price/speed/rating/kWh/video)
// are simply absent on a model and the UI hides them for that card.
let MODELS;
try {
  const injected = JSON.parse(document.getElementById('models-data')?.textContent || '[]');
  MODELS = Array.isArray(injected) && injected.length ? injected : DEMO;
} catch (e) { MODELS = DEMO; }
const LIVE = MODELS !== DEMO;   // DB catalogue → product photos are shown whole (no-crop rule), see models.blade.php
const CATS = [...new Set(MODELS.flatMap(m => m.cats || []))];
MODELS.forEach((m, i) => {
  m.i = i;
  m.v = m.v || {};
  if (m.img && !/[/.]/.test(m.img)) m.img = 'assets/' + m.img + '.webp';   // demo basenames → asset path; DB sends full URLs
  const prices = Object.values(m.v).map(v => v.p).filter(p => p != null);
  m.from = prices.length ? Math.min(...prices) : null;
  m.kw = [m.n, m.tag, ...(m.cats || [])].filter(Boolean).join(' ').toLowerCase();
  m.colors = (m.sw || []).map(s => s[1]).join(' ');
  // Selected colour: the swatch whose photo is the card photo (else none until the visitor picks one).
  m.ci = (m.sw || []).findIndex(s => s[2] && s[2] === m.img);
});
const slug = t => String(t || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const detailUrl = m => `ev-details.html?model=${m.id}` + (m.ci >= 0 && m.sw[m.ci][1] ? `&c=${slug(m.sw[m.ci][1])}` : '');
const PERSONAS = [
  { t:'College run', d:'Licence-free, light, and kind to pocket money.', q:'no licence for college under 45k', ic:'graduation-cap', c:'#7b2ff7' },
  { t:'Daily office', d:'Ninety-plus km so you charge twice a week, not daily.', q:'city commute 90 km under 70k', ic:'briefcase', c:'#f0532b' },
  { t:'Family rides', d:'Pillion-ready comfort with range to spare on weekends.', q:'family long range lithium', ic:'users', c:'#12a5e0' },
  { t:'Delivery & work', d:'Biggest packs and the longest day on one charge.', q:'delivery best battery', ic:'package', c:'#f7941d' },
];
const EXAMPLES = ['under 40000 best battery scooter', 'no licence for college under 45k', 'fastest with 150 km range', 'family scooter lithium under 80k', 'cheapest graphene', 'top rated 4.8+'];

/* ───────── SEARCH PARSER — plain words → filters ───────── */
const DEF = { max:null, min:null, range:0, bat:'', spd:'', spdMin:0, rate:0, cat:'', bestBat:false, names:[], colors:[], words:[], sort:null };
let S = { ...DEF };
const UNIT = '(k|thousand|lakhs?|lacs?|l)?\\b';
const NOTKM = '(?!\\s*(?:km|kms|kmph|kph|km\\/h|kmh|kwh|kw|hours?|hrs?|h\\b|★|stars?|\\+))';
const num = (n, u) => { n = parseFloat(n); u = (u || '').toLowerCase();
  if (/^(k|thousand)/.test(u)) n *= 1000; else if (/^(l|lakh|lac)/.test(u)) n *= 100000; else if (n < 1000) n *= 1000; return Math.round(n); };
const STOP = new Set('scooter scooters scuter scooty scoty ev evs electric bike bikes ebike moped the a an for with and or best good top great me my i want need show find which model models price budget rs of in is that has have get buy one under below me please some'.split(' '));

function parse(raw) {
  const s = { ...DEF, names:[], colors:[], words:[] };
  let q = ' ' + raw.toLowerCase().replace(/(\d),(?=\d)/g, '$1').replace(/₹|\brs\.?|\binr\b|\brupees?\b/g, ' ') + ' ';
  const take = (re, fn) => { q = q.replace(re, (...a) => { fn(...a); return ' '; }); };
  // budget: "40k-60k", "between 40000 and 60000"
  take(new RegExp('(?:between\\s+)?(\\d+(?:\\.\\d+)?)\\s*' + UNIT + '\\s*(?:-|–|to|and)\\s*(\\d+(?:\\.\\d+)?)\\s*' + UNIT + NOTKM, 'g'),
    (m, a, ua, b, ub) => { s.min = num(a, ua || ub); s.max = num(b, ub || ua); });
  // "under 40000", "below 40k", "within 1 lakh"
  take(new RegExp('(?:under|below|less than|within|up ?to|max(?:imum)?|budget(?: of| is)?|cheaper than|not more than|<)\\s*(\\d+(?:\\.\\d+)?)\\s*' + UNIT + NOTKM, 'g'),
    (m, n, u) => { s.max = num(n, u); });
  // "above 60k", "over 50000"
  take(new RegExp('(?:above|over|more than|at least|min(?:imum)?|starting|>)\\s*(\\d+(?:\\.\\d+)?)\\s*' + UNIT + NOTKM, 'g'),
    (m, n, u) => { s.min = num(n, u); });
  // speed numbers: "60 kmph", "50 km/h"
  take(/(\d{2,3})\s*\+?\s*(?:kmph|kph|km\/h|kmh|km per hour)\b\+?/g, (m, n) => { s.spdMin = +n; });
  // range numbers: "100 km", "150+ km range", "range of 120"
  take(/(\d{2,3})\s*\+?\s*(?:km|kms|kilomet(?:er|re)s?)\b(?!\s*\/\s*h)\+?(?:\s*(?:range|mileage))?/g, (m, n) => { s.range = +n; });
  take(/\b(?:range|mileage)\s*(?:of|above|over)?\s*(\d{2,3})\b/g, (m, n) => { s.range = +n; });
  // rating: "4.5+", "4 stars"
  take(/(\d(?:\.\d)?)\s*(?:\+|★|stars?|rating)(?:\s*(?:rated|rating))?/g, (m, n) => { if (+n <= 5) s.rate = +n; });
  // bare amount: "40000", "45k", "1 lakh"
  take(/(?:^|\s)(\d+(?:\.\d+)?)\s*(k|thousand|lakhs?|lacs?)\b|(?:^|\s)(\d{4,6})(?=\s)/g, (m, a, u, b) => { if (s.max == null) s.max = num(a || b, u); });

  take(/\b(?:no|without)[\s-]*(?:a\s+)?(?:driving\s+)?licen[cs]e\b|\blicen[cs]e[\s-]*free\b|\blow[\s-]*speed\b/g, () => { s.spd = 'low'; });
  take(/\b(?:students?|college|school|teen(?:ager)?s?|campus)\b/g, () => { s.cat = 'College'; });
  take(/\b(?:fastest|quickest)\b/g, () => { s.sort = 'speed'; });
  take(/\b(?:fast|high[\s-]*speed|speedy|sporty|sport|highway|powerful|quick)\b/g, () => { s.spdMin = Math.max(s.spdMin, 55); });
  take(/\b(?:lithium(?:[\s-]*ion)?|li[\s-]?ion|lion)\b/g, () => { s.bat = 'li'; });
  take(/\bgraphene\b/g, () => { s.bat = 'gr'; });
  take(/\b(?:best|good|great|big|bigger|biggest|large|larger|long|longer|strong|top|powerful|max(?:imum)?|more)\s+(?:battery|batteries|batt|backup|battery\s+life)\b|\bbattery\s+(?:life|backup)\b/g, () => { s.bestBat = true; });
  take(/\blongest\s+(?:range|mileage)\b|\bmost\s+(?:range|mileage)\b/g, () => { s.sort = 'range'; s.range = Math.max(s.range, 100); });
  take(/\b(?:long|best|more|high|good|great|max(?:imum)?)\s+(?:range|mileage)\b/g, () => { s.range = Math.max(s.range, 100); });
  take(/\b(?:cheapest|cheap|affordable|lowest\s+price|low\s+price|economical|low[\s-]*cost)\b/g, () => { s.sort = s.sort || 'price-asc'; });
  take(/\b(?:premium|luxury|expensive|flagship|top[\s-]*end)\b/g, () => { s.sort = s.sort || 'price-desc'; });
  take(/\b(?:top|best|highest|most)[\s-]*rated\b|\bpopular\b|\bbest[\s-]*sell(?:er|ing)\b|\b(?:by\s+)?ratings?\b/g, () => { s.sort = 'rating'; });
  take(/\b(?:family|families|kids|pillion|wife|parents)\b/g, () => { s.cat = 'Family'; });
  take(/\b(?:delivery|deliveries|cargo|business|commercial|load|logistics|work)\b/g, () => { s.cat = 'Delivery'; });
  take(/\b(?:city|commute|commuting|office|daily|everyday|town)\b/g, () => { if (!s.cat) s.cat = 'City commute'; });
  take(/\bbudget\b/g, () => { s.cat = s.cat || 'Budget'; });
  take(/\b(red|blue|black|white|violet|purple|orange|yellow|pink|magenta|indigo|pearl|dark)\b/g, (m, c) => { s.colors.push(c); });
  take(/\bmatic[\s-]*(s1|pro|zip|eco|mini|city|go|lite|cargo|x)\b|\b(s1|pro|zip|eco|mini|lite|cargo)\b/g, (m, a, b) => { s.names.push('matic-' + (a || b)); });
  // leftovers count only if they actually describe some model
  q.split(/[^a-z0-9]+/).filter(w => w.length > 2 && !STOP.has(w)).forEach(w => {
    if (MODELS.some(m => m.kw.includes(w))) s.words.push(w); });
  return s;
}
const isActive = st => st.max != null || st.min != null || st.range || st.bat || st.spd || st.spdMin || st.rate || st.cat || st.bestBat || st.names.length || st.colors.length || st.words.length;
const effSort = () => S.sort || (isActive(S) || qEl.value.trim() ? 'rating' : 'featured');

/* ───────── MATCHING ───────── */
const manual = {};   // battery picked by hand on a card
function variantsFor(m) {
  return Object.keys(m.v).filter(k => { const vv = m.v[k];
    return (!S.bat || k === S.bat) && (S.max == null || vv.p == null || vv.p <= S.max) && (S.min == null || vv.p == null || vv.p >= S.min) && vv.km >= (S.range || 0); });
}
function pick(m, ks) {
  if (manual[m.id] && ks.includes(manual[m.id])) return manual[m.id];
  const by = f => ks.slice().sort((a, b) => f(m.v[b]) - f(m.v[a]))[0];
  const sort = effSort();
  if (S.bestBat || sort === 'battery') return by(v => v.kwh || 0);
  if (sort === 'range') return by(v => v.km);
  if (sort === 'price-desc') return by(v => v.p || 0);
  return by(v => -(v.p || 0));
}
function modelOk(m) {
  if (S.spd === 'low' && (m.spd == null || m.spd > 25)) return false;
  if (S.spd === 'mid' && (m.spd == null || m.spd < 45 || m.spd > 55)) return false;
  if (S.spd === 'high' && (m.spd == null || m.spd < 60)) return false;
  if (S.spdMin && (m.spd == null || m.spd < S.spdMin)) return false;
  if (S.rate && (m.r == null || m.r < S.rate)) return false;
  if (S.cat && !(m.cats || []).includes(S.cat)) return false;
  if (S.names.length && !S.names.includes(m.id)) return false;
  if (S.colors.length && !S.colors.some(c => m.colors.includes(c))) return false;
  if (S.words.length && !S.words.every(w => m.kw.includes(w))) return false;
  return true;
}
function compute() {
  const out = [];
  MODELS.forEach(m => { if (!modelOk(m)) return; const ks = variantsFor(m); if (!ks.length) return; out.push({ m, k: pick(m, ks), ks }); });
  const sort = effSort(), V_ = r => r.m.v[r.k];
  const tie = (a, b) => S.bestBat ? (V_(b).kwh || 0) - (V_(a).kwh || 0) : ((b.m.rv || 0) - (a.m.rv || 0));
  const f = {
    featured: (a, b) => a.m.i - b.m.i,
    rating: (a, b) => ((b.m.r || 0) - (a.m.r || 0)) || tie(a, b),
    'price-asc': (a, b) => (V_(a).p ?? Infinity) - (V_(b).p ?? Infinity),
    'price-desc': (a, b) => (V_(b).p ?? -Infinity) - (V_(a).p ?? -Infinity),
    range: (a, b) => V_(b).km - V_(a).km || (b.m.r || 0) - (a.m.r || 0),
    battery: (a, b) => (V_(b).kwh || 0) - (V_(a).kwh || 0) || (b.m.r || 0) - (a.m.r || 0),
    speed: (a, b) => (b.m.spd || 0) - (a.m.spd || 0) || (b.m.r || 0) - (a.m.r || 0),
  }[sort];
  return out.sort(f);
}

/* ───────── INTENT CHIPS ───────── */
const SORTLBL = { featured:'Featured order', rating:'Rated high → low', 'price-asc':'Price low → high', 'price-desc':'Price high → low', range:'Longest range first', battery:'Biggest battery first', speed:'Fastest first' };
const SPDLBL = { low:'No licence · ≤25 km/h', mid:'45–55 km/h', high:'60+ km/h' };
function chips() {
  const c = [];
  if (S.max != null && S.min != null) c.push(['price', 'indian-rupee', `${inr(S.min)} – ${inr(S.max)}`]);
  else if (S.max != null) c.push(['price', 'indian-rupee', `Under ${inr(S.max)}`]);
  else if (S.min != null) c.push(['price', 'indian-rupee', `Above ${inr(S.min)}`]);
  if (S.bestBat) c.push(['bestBat', 'battery-full', 'Best battery']);
  if (S.bat) c.push(['bat', 'battery-charging', V[S.bat].lbl]);
  if (S.range) c.push(['range', 'route', `${S.range}+ km range`]);
  if (S.spd) c.push(['spd', 'gauge', SPDLBL[S.spd]]);
  if (S.spdMin) c.push(['spdMin', 'gauge', `${S.spdMin}+ km/h`]);
  if (S.rate) c.push(['rate', 'star', `${S.rate}★ and up`]);
  if (S.cat) c.push(['cat', 'tag', S.cat]);
  S.names.forEach(n => c.push(['names:' + n, 'bike', MODELS.find(m => m.id === n).n]));
  S.colors.forEach(n => c.push(['colors:' + n, 'palette', n[0].toUpperCase() + n.slice(1)]));
  S.words.forEach(n => c.push(['words:' + n, 'text-search', '“' + n + '”']));
  return c;
}
function clearKey(k) {
  const [key, val] = k.split(':');
  if (key === 'price') { S.max = S.min = null; }
  else if (val) S[key] = S[key].filter(x => x !== val);
  else S[key] = DEF[key];
}

/* ───────── CARDS ───────── */
const grid = $('#grid'), emptyEl = $('#empty'), qEl = $('#q');
const cardOf = {};
function cardHTML(m) {
  const bats = ['gr', 'li'].map(k => `<button type="button" data-k="${k}" ${m.v[k] ? '' : 'disabled'}>${V[k].lbl}</button>`).join('');
  const poster = m.img || 'assets/storm.png';
  const hasVid = !!m.vid;
  const sw = m.sw || [], cur = sw[m.ci];
  return `
  <div class="mc__media" data-cursor="${fine && hasVid ? 'PLAY' : ''}">
    <img class="mc__poster" src="${poster}" style="object-position:${m.pos || '50% 50%'}" alt="${m.n} electric scooter" loading="lazy">
    ${hasVid ? '<video class="mc__vid" muted loop playsinline preload="none" aria-hidden="true" tabindex="-1"></video><div class="mc__load"></div>' : ''}
    <div class="spin" role="slider" aria-label="360° view of ${m.n}. Drag or use arrow keys to rotate." aria-valuemin="0" aria-valuemax="359" aria-valuenow="0" tabindex="-1" data-cursor="DRAG">
      <div class="spin__plate"></div><div class="spin__shadow"></div>
      <div class="spin__obj"><img src="${m.frames ? m.frames[0] : poster}" alt="" draggable="false"></div>
      <span class="spin__deg"><svg viewBox="0 0 32 32"><circle cx="16" cy="16" r="14"/><circle cx="16" cy="16" r="14"/></svg><b>000°</b></span>
      <span class="spin__tip"><i data-lucide="move-horizontal"></i>Drag to rotate</span>
    </div>
    <div class="mc__tags">${m.tag ? `<span class="tag tag--flame">${m.tag}</span>` : ''}${(m.cats && m.cats[0]) ? `<span class="tag">${m.cats[0]}</span>` : ''}</div>
    ${hasVid ? `<span class="mc__hint"><i data-lucide="play"></i>${fine ? 'Hover to play' : 'Tap to play'}</span><div class="mc__prog"><i></i></div>` : ''}
    <div class="cut cut--tr mc__rank" style="display:none"><b>#1</b></div>
    <div class="cut cut--br mc__360"><button type="button" aria-pressed="false" aria-label="360° view of ${m.n}"><i data-lucide="rotate-3d"></i>360°</button></div>
  </div>
  <div class="mc__head">
    <div><h3>${m.n}</h3><p>${(m.cats || []).join(' · ')}</p></div>
    ${m.r != null ? `<span class="rate"><i data-lucide="star"></i>${m.r.toFixed(1)} <small>(${m.rv || 0})</small></span>` : ''}
  </div>
  <p class="mc__why"><i data-lucide="sparkles"></i><span></span></p>
  <div class="mc__bat"><div class="seg">${bats}<i></i></div></div>
  <div class="mc__specs">
    <div data-s="km"></div>${m.spd != null ? `<div data-s="spd">${m.spd}<small>km/h top</small></div>` : ''}<div data-s="chg"></div><div data-s="kwh"></div>
  </div>
  <div class="mc__bar" title="Range against the 200 km lineup best"><i></i></div>
  <div class="mc__foot">
    <p class="mc__price"></p>
    ${sw.length ? `<div class="sw-wrap"><span class="sw__name" aria-live="polite">${cur ? cur[1] : `${sw.length} colour${sw.length > 1 ? 's' : ''}`}</span>
    <div class="sw" role="radiogroup" aria-label="${m.n} colours">${sw.map((s, i) => `<button type="button" role="radio" data-i="${i}" style="--sc:${s[0]}" class="${i === m.ci ? 'on' : ''}" aria-checked="${i === m.ci}" title="${s[1] || ''}" aria-label="${(s[1] || '').split(' ')[0]} colour"></button>`).join('')}</div></div>` : ''}
  </div>
  <div class="mc__acts">
    <a class="btn btn--ink" href="index.html#ride"><span>Book test ride</span></a>
    <a class="rbtn" href="${detailUrl(m)}" aria-label="${m.n} full specifications"><i data-lucide="arrow-up-right"></i></a>
  </div>`;
}
function segMove(seg) {
  const b = seg.querySelector('button.on'), i = seg.querySelector('i');
  if (!b) return; i.style.width = b.offsetWidth + 'px'; i.style.transform = `translateX(${b.offsetLeft - 4}px)`;
}
function updateCard(r, rank, sort, active) {
  const { m, k, ks } = r, el = cardOf[m.id], v = m.v[k];
  const price = el.querySelector('.mc__price');
  const html = v.p != null
    ? `${inr(v.p)}<small>${V[k].lbl} · ex-showroom · EMI ${emi(v.p)}/mo</small>`
    : `Price on request<small>${V[k].lbl} · contact a dealer</small>`;
  if (price.dataset.k !== k + v.p) {
    if (price.dataset.k && !reduce) { price.classList.add('swap'); setTimeout(() => { price.innerHTML = html; price.classList.remove('swap'); }, 220); }
    else price.innerHTML = html;
    price.dataset.k = k + v.p;
  }
  el.querySelector('[data-s=km]').innerHTML = `${v.km}<small>km range</small>`;
  el.querySelector('[data-s=chg]').innerHTML = `${V[k].chg}<small>charge</small>`;
  const kw = el.querySelector('[data-s=kwh]');
  if (v.kwh != null) { kw.hidden = false; kw.innerHTML = `${v.kwh.toFixed(1)}<small>kWh pack</small>`; kw.classList.toggle('hi', S.bestBat || sort === 'battery'); }
  else { kw.hidden = true; kw.innerHTML = ''; }
  el.querySelector('[data-s=km]').classList.toggle('hi', !!S.range || sort === 'range');
  el.querySelector('[data-s=spd]')?.classList.toggle('hi', !!(S.spd || S.spdMin) || sort === 'speed');
  el.querySelector('.mc__bar i').style.setProperty('--w', v.km / 2 + '%');
  el.querySelectorAll('.mc__bat button').forEach(b => { b.classList.toggle('on', b.dataset.k === k); b.disabled = !m.v[b.dataset.k] || !ks.includes(b.dataset.k); });
  segMove(el.querySelector('.mc__bat .seg'));
  // rank notch
  const rk = el.querySelector('.mc__rank');
  rk.style.display = sort === 'featured' ? 'none' : '';
  rk.querySelector('b').textContent = '#' + (rank + 1);
  rk.querySelector('b').classList.toggle('gold', rank === 0);
  // why it matches
  const why = el.querySelector('.mc__why'), parts = [];
  if (active) {
    if ((S.max != null || S.min != null) && v.p != null) parts.push(`${inr(v.p)} fits your budget`);
    if ((S.bestBat || sort === 'battery') && v.kwh != null) parts.push(`${v.kwh.toFixed(1)} kWh ${V[k].lbl.toLowerCase()} (${v.pack})`);
    else if (S.bat) parts.push(`${V[k].lbl}${v.pack ? ' · ' + v.pack : ''}`);
    if (S.range || sort === 'range') parts.push(`${v.km} km range`);
    if ((S.spd || S.spdMin || sort === 'speed') && m.spd != null) parts.push(m.spd <= 25 ? `${m.spd} km/h, no licence needed` : `${m.spd} km/h top speed`);
    if (S.cat) parts.push(S.cat.toLowerCase());
    if ((sort === 'rating' || S.rate) && m.r != null) parts.push(`${m.r.toFixed(1)}★ from ${m.rv || 0} riders`);
  }
  why.classList.toggle('on', parts.length > 0);
  why.querySelector('span').textContent = parts.join(' · ');
}

MODELS.forEach(m => {
  const el = document.createElement('article');
  el.className = 'mc'; el.id = 'm-' + m.id; el.style.setProperty('--c', m.c); el.dataset.id = m.id;
  el.innerHTML = cardHTML(m);
  grid.insertBefore(el, emptyEl);
  cardOf[m.id] = el;
});

/* ───────── RENDER (FLIP) ───────── */
let first = true;
const countEl = $('#count');
function render() {
  const res = compute(), sort = effSort(), active = isActive(S) || !!S.sort;
  const before = new Map();
  if (!first && !reduce) Object.values(cardOf).forEach(el => { if (!el.hidden) before.set(el, el.getBoundingClientRect()); });
  const vis = new Set(res.map(r => cardOf[r.m.id]));
  Object.values(cardOf).forEach(el => { if (!vis.has(el)) { el.hidden = true; stopVideo(el); spinOff(el); } });
  res.forEach((r, i) => { const el = cardOf[r.m.id]; grid.insertBefore(el, emptyEl); el.hidden = false; updateCard(r, i, sort, active); });
  if (!first && !reduce) res.forEach((r, i) => {
    const el = cardOf[r.m.id], a = before.get(el), b = el.getBoundingClientRect();
    if (a) { const dx = a.left - b.left, dy = a.top - b.top;
      if (dx || dy) el.animate([{ transform: `translate(${dx}px,${dy}px)` }, { transform: 'none' }], { duration: 700, easing: 'cubic-bezier(.2,.8,.2,1)' }); }
    else el.animate([{ opacity: 0, transform: 'translateY(40px) scale(.94)' }, { opacity: 1, transform: 'none' }], { duration: 650, delay: i * 55, easing: 'cubic-bezier(.2,.8,.2,1)', fill: 'backwards' });
  });
  first = false;
  // count, sort note, select, empty
  if (countEl.textContent !== String(res.length)) { countEl.textContent = res.length; countEl.classList.remove('bump'); void countEl.offsetWidth; countEl.classList.add('bump'); }
  $('#sortNote').textContent = SORTLBL[sort];
  $('#sort').value = sort;
  $('#fShow').textContent = `Show ${res.length} scooter${res.length === 1 ? '' : 's'}`;
  emptyEl.classList.toggle('on', !res.length);
  const cs = chips();
  if (!res.length) {
    $('#emptyIdeas').innerHTML = cs.map(([k, , t]) => `<button type="button" data-drop="${k}">Drop “${t}”</button>`).join('') +
      `<button type="button" data-reset>Show all scooters</button>`;
  }
  // intent row
  const it = $('#intent');
  if (cs.length || S.sort) {
    it.innerHTML = `<span class="intent__lbl"><b>✓</b> ${qEl.value.trim() ? 'Understood' : 'Filtering'}</span>` +
      cs.map(([k, ic, t], i) => `<span class="ichip" style="--i:${i}"><i data-lucide="${ic}"></i>${t}<button type="button" data-drop="${k}" aria-label="Remove ${t}"><i data-lucide="x"></i></button></span>`).join('') +
      `<span class="ichip ichip--sort" style="--i:${cs.length}"><i data-lucide="arrow-down-wide-narrow"></i>${SORTLBL[sort]}</span>`;
  } else {
    it.innerHTML = `<span class="intent__lbl">Try</span><div class="ideas">${EXAMPLES.slice(0, 4).map(e => `<button type="button" data-q="${e}">${e}</button>`).join('')}</div>`;
  }
  const n = cs.length; const badge = $('#fCountBadge'); badge.textContent = n; badge.classList.toggle('on', n > 0);
  syncPanel();
  lucide.createIcons();
  // keep the URL shareable
  try { const u = new URL(location); qEl.value.trim() ? u.searchParams.set('q', qEl.value.trim()) : u.searchParams.delete('q'); history.replaceState(null, '', u); } catch (e) {}
}

/* ───────── SEARCH INPUT ───────── */
let tmr;
function runQuery() { S = parse(qEl.value); Object.keys(manual).forEach(k => delete manual[k]); render(); }
qEl.addEventListener('input', () => { clearTimeout(tmr); tmr = setTimeout(runQuery, 220); });
qEl.addEventListener('keydown', e => { if (e.key === 'Enter') { clearTimeout(tmr); runQuery(); toGrid(); qEl.blur(); } if (e.key === 'Escape') { setQ(''); } });
qEl.addEventListener('focus', () => $('#finder').classList.add('focus'));
qEl.addEventListener('blur', () => $('#finder').classList.remove('focus'));
$('#qClear').onclick = () => { setQ(''); qEl.focus(); };
function setQ(v) { qEl.value = v; runQuery(); }
function toGrid() {
  const y = $('#lineup').getBoundingClientRect().top + scrollY + 40;
  if (scrollY > y) return;   // already past the top of the grid
  lenis ? lenis.scrollTo(y) : scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
}
document.addEventListener('click', e => {
  const q = e.target.closest('[data-q]'); if (q) { setQ(q.dataset.q); toGrid(); return; }
  const d = e.target.closest('[data-drop]'); if (d) { clearKey(d.dataset.drop); render(); return; }
  if (e.target.closest('[data-reset]')) { S = { ...DEF, names:[], colors:[], words:[] }; qEl.value = ''; render(); }
});
$('#sort').onchange = e => { S.sort = e.target.value === 'featured' && !isActive(S) && !qEl.value.trim() ? null : e.target.value; render(); };

/* typewriter placeholder */
const ph = $('#ph');
(function type() {
  if (reduce) { ph.innerHTML = `Try “<b>${EXAMPLES[0]}</b>”`; return; }
  let e = 0, c = 0, del = false;
  (function step() {
    const t = EXAMPLES[e];
    ph.innerHTML = `Try “<b>${t.slice(0, c)}</b><i></i>”`;
    if (!del && c < t.length) { c++; setTimeout(step, 45 + Math.random() * 40); }
    else if (!del) { del = true; setTimeout(step, 1800); }
    else if (c > 0) { c--; setTimeout(step, 18); }
    else { del = false; e = (e + 1) % EXAMPLES.length; setTimeout(step, 300); }
  })();
})();

/* ───────── FILTER PANEL ───────── */
const fBtn = $('#fBtn'), fp = $('#fpanel');
const setPanel = o => { fp.classList.toggle('open', o); fBtn.setAttribute('aria-expanded', o); };
fBtn.onclick = () => setPanel(!fp.classList.contains('open'));
$('#fApply').onclick = () => { setPanel(false); toGrid(); };
$('#fReset').onclick = () => { S = { ...DEF, names:[], colors:[], words:[] }; qEl.value = ''; render(); };
document.addEventListener('keydown', e => { if (e.key === 'Escape' && fp.classList.contains('open')) { setPanel(false); fBtn.focus(); } });
$('#optCat').innerHTML = `<button type="button" data-v="">All</button>` + CATS.map(c => `<button type="button" data-v="${c}">${c}</button>`).join('');
$$('.opts').forEach(g => g.addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  const key = g.dataset.key, v = b.dataset.v;
  S[key] = key === 'rate' ? +v || 0 : v;
  render();
}));
const pMin = $('#pMin'), pMax = $('#pMax'), rMin = $('#rMin');
const PLO = +pMin.min, PHI = +pMax.max;
function onPrice(e) {
  let lo = +pMin.value, hi = +pMax.value;
  if (lo > hi - 2000) { if (e && e.target === pMin) lo = hi - 2000; else hi = lo + 2000; pMin.value = lo; pMax.value = hi; }
  S.min = lo > PLO ? lo : null; S.max = hi < PHI ? hi : null; render();
}
pMin.oninput = pMax.oninput = onPrice;
rMin.oninput = () => { S.range = +rMin.value; render(); };
function syncPanel() {
  $$('.opts').forEach(g => { const key = g.dataset.key, cur = String(S[key] || '');
    g.querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.v === cur)); });
  const lo = S.min ?? PLO, hi = S.max ?? PHI;
  pMin.value = clamp(lo, PLO, PHI); pMax.value = clamp(hi, PLO, PHI);
  const a = (pMin.value - PLO) / (PHI - PLO) * 100, b = (pMax.value - PLO) / (PHI - PLO) * 100;
  $('#rngFill').style.cssText = `left:${a}%;right:${100 - b}%`;
  $('#oBudget').textContent = S.min == null && S.max == null ? 'Any' : `${kfmt(lo)} – ${S.max == null ? 'any' : kfmt(hi)}`;
  rMin.value = S.range || 0;
  $('#rngFill2').style.right = (100 - (S.range || 0) / 2) + '%';
  $('#oRange').textContent = S.range ? S.range + '+ km' : 'Any';
}

/* ───────── CARD INTERACTIONS ───────── */
grid.addEventListener('click', e => {
  const card = e.target.closest('.mc'); if (!card) return;
  const m = MODELS.find(x => x.id === card.dataset.id);
  const bat = e.target.closest('.mc__bat button');
  if (bat && !bat.disabled) { manual[m.id] = bat.dataset.k; render(); return; }
  const sw = e.target.closest('.sw button');
  if (sw) { pickColour(card, m, +sw.dataset.i); return; }
  if (e.target.closest('.mc__360 button')) { card.classList.contains('spin-on') ? spinOff(card) : spinOn(card, m); return; }
  if (e.target.closest('.spin')) return;
  if (e.target.closest('.mc__media')) {
    if (fine || !m.vid) location.href = detailUrl(m);
    else card.classList.contains('vid-on') || card.classList.contains('vid-wait') ? stopVideo(card) : playVideo(card, m);
  }
});

/* colour swatches: swap the card photo (and the 360° object) to that colour's own photo */
function pickColour(card, m, i) {
  const s = m.sw && m.sw[i]; if (!s) return;
  m.ci = i;
  card.querySelectorAll('.sw button').forEach((b, k) => { b.classList.toggle('on', k === i); b.setAttribute('aria-checked', k === i); });
  card.style.setProperty('--c', s[0]);
  const name = card.querySelector('.sw__name'); if (name) name.textContent = s[1] || '';
  card.querySelector('.rbtn').href = detailUrl(m);
  const src = s[2]; if (!src) return;                         // no photo for this colour → accent only
  const poster = card.querySelector('.mc__poster'), obj = card.querySelector('.spin__obj img');
  if (poster.getAttribute('src') === src) return;
  const show = () => {
    poster.alt = `${m.n} in ${s[1] || 'this colour'}`;
    if (!m.frames && obj) obj.src = src;
    if (reduce) { poster.src = src; return; }
    poster.classList.add('mc__poster--out');
    setTimeout(() => { poster.src = src; poster.classList.remove('mc__poster--out'); }, 180);
  };
  const im = new Image(); im.onload = im.onerror = show; im.src = src;
}
// warm the colour photos on first hover/focus so a pick has no flash
grid.addEventListener('pointerover', e => { const c = e.target.closest('.mc'); if (!c || c.dataset.warm) return; c.dataset.warm = 1;
  const m = MODELS.find(x => x.id === c.dataset.id); (m.sw || []).forEach(s => { if (s[2]) { const i = new Image(); i.src = s[2]; } }); });
if (LIVE) grid.classList.add('grid--live');

/* hover video: loads on first hover, one plays at a time */
let playing = null;
function playVideo(card, m) {
  if (!m.vid || card.classList.contains('spin-on')) return;
  if (playing && playing !== card) stopVideo(playing);
  playing = card;
  const v = card.querySelector('.mc__vid');
  if (!v.dataset.ready) {
    v.innerHTML = `<source src="${m.vid}.webm" type="video/webm"><source src="${m.vid}.mp4" type="video/mp4">`;
    v.poster = m.img || 'assets/storm.png';
    v.addEventListener('loadedmetadata', () => { try { v.currentTime = Math.min(m.vt || 0, Math.max(v.duration - 1, 0)); } catch (e) {} }, { once: true });
    v.addEventListener('playing', () => { if (playing === card) { card.classList.remove('vid-wait'); card.classList.add('vid-on'); } });
    v.addEventListener('timeupdate', () => card.style.setProperty('--vp', v.duration ? (v.currentTime / v.duration).toFixed(3) : 0));
    v.dataset.ready = 1; v.preload = 'auto'; v.load();
  }
  card.classList.add('vid-wait');
  const p = v.play(); if (p && p.catch) p.catch(() => card.classList.remove('vid-wait'));
}
function stopVideo(card) {
  const v = card.querySelector('.mc__vid');
  card.classList.remove('vid-on', 'vid-wait');
  if (v && !v.paused) v.pause();
  if (playing === card) playing = null;
}
if (fine) {
  let hov;
  grid.addEventListener('pointerover', e => {
    const media = e.target.closest('.mc__media'); if (!media || media.contains(e.relatedTarget)) return;
    const card = media.closest('.mc'), m = MODELS.find(x => x.id === card.dataset.id);
    clearTimeout(hov); hov = setTimeout(() => playVideo(card, m), 120);
  });
  grid.addEventListener('pointerout', e => {
    const media = e.target.closest('.mc__media'); if (!media || media.contains(e.relatedTarget)) return;
    clearTimeout(hov); stopVideo(media.closest('.mc'));
  });
}

/* 360° turntable: drag with inertia, idle auto-spin, arrow keys.
   With m.frames it scrubs a real image sequence; otherwise it fakes the
   turn on the cutout (width follows cos θ, back half is mirrored). */
const spins = new Map();
function spinOn(card, m) {
  stopVideo(card);
  card.classList.add('spin-on');
  card.querySelector('.mc__360 button').setAttribute('aria-pressed', 'true');
  const el = card.querySelector('.spin'), img = el.querySelector('.spin__obj img'), deg = el.querySelector('.spin__deg b');
  el.tabIndex = 0;
  const st = { a: 0, v: reduce ? 0 : 1.1, drag: false, idle: 0, raf: 0, m };
  if (m.frames) m.frames.forEach(src => { const i = new Image(); i.src = src; });
  const apply = () => {
    const a = ((st.a % 360) + 360) % 360, r = a * Math.PI / 180;
    if (m.frames) img.src = m.frames[Math.round(a / 360 * m.frames.length) % m.frames.length];
    else { const c = Math.cos(r), sx = Math.sign(c || 1) * Math.max(Math.abs(c), .2);
      img.style.transform = `scaleX(${sx.toFixed(3)}) translateY(${(-Math.abs(Math.sin(r)) * 4).toFixed(1)}px)`;
      img.style.filter = `brightness(${(.78 + .22 * Math.abs(c)).toFixed(2)}) drop-shadow(0 18px 16px rgba(0,0,0,.3))`; }
    el.style.setProperty('--a', a + 'deg');
    el.style.setProperty('--dp', (a / 360).toFixed(3));
    deg.textContent = String(Math.round(a)).padStart(3, '0') + '°';
    el.setAttribute('aria-valuenow', Math.round(a));
  };
  const loop = () => {
    if (!st.drag) {
      if (performance.now() - st.idle > 2200 && !reduce) st.v += (0.6 - st.v) * .02;   // drift back to idle spin
      else st.v *= .95;                                                                 // inertia
      st.a += st.v;
    }
    apply(); st.raf = requestAnimationFrame(loop);
  };
  let lx = 0, lt = 0;
  st.down = e => { st.drag = true; lx = e.clientX; lt = performance.now(); el.setPointerCapture(e.pointerId); el.classList.add('used'); };
  st.move = e => { if (!st.drag) return; const dx = e.clientX - lx, now = performance.now();
    st.a -= dx * .7; st.v = -dx * .7 / Math.max(now - lt, 8) * 16; lx = e.clientX; lt = now; };
  st.up = () => { if (!st.drag) return; st.drag = false; st.idle = performance.now(); };
  st.key = e => { if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { e.preventDefault(); st.a += e.key === 'ArrowLeft' ? 15 : -15; st.v = 0; st.idle = performance.now(); el.classList.add('used'); }
    if (e.key === 'Escape') { spinOff(card); card.querySelector('.mc__360 button').focus(); } };
  el.addEventListener('pointerdown', st.down); el.addEventListener('pointermove', st.move);
  el.addEventListener('pointerup', st.up); el.addEventListener('pointercancel', st.up); el.addEventListener('keydown', st.key);
  spins.set(card, st); apply(); loop();
}
function spinOff(card) {
  const st = spins.get(card); if (!st) return;
  cancelAnimationFrame(st.raf);
  const el = card.querySelector('.spin');
  el.removeEventListener('pointerdown', st.down); el.removeEventListener('pointermove', st.move);
  el.removeEventListener('pointerup', st.up); el.removeEventListener('pointercancel', st.up); el.removeEventListener('keydown', st.key);
  el.tabIndex = -1; el.classList.remove('used');
  card.classList.remove('spin-on');
  card.querySelector('.mc__360 button').setAttribute('aria-pressed', 'false');
  spins.delete(card);
}
// pause spinning turntables that scroll out of view
const spinIO = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting && spins.has(e.target)) spinOff(e.target); }));
Object.values(cardOf).forEach(c => spinIO.observe(c));

/* ───────── HERO ───────── */
const stage = $('#stage'), disc = $('#disc'), wash = $('#wash');
const ticks = $('#ticks');
ticks.innerHTML = Array.from({ length: 41 }, (_, i) => {
  const th = (135 + i * 270 / 40) * Math.PI / 180, lg = i % 10 === 0, r1 = lg ? 208 : 214, r2 = 222;
  const p = (r, f) => (250 + Math.cos(th) * r).toFixed(1) + (f ? '' : ''), q = r => (250 + Math.sin(th) * r).toFixed(1);
  let s = `<line class="tk${lg ? ' lg' : ''}" x1="${p(r1)}" y1="${q(r1)}" x2="${p(r2)}" y2="${q(r2)}"/>`;
  if (lg) s += `<text x="${p(256)}" y="${(+q(256) + 4).toFixed(1)}">${i * 5}</text>`;
  return s;
}).join('');
$('#orbTxt').textContent = MODELS.map(m => m.n).join('  ✦  ') + '  ✦  ';
const FROMS = MODELS.map(m => m.from).filter(x => x != null);
const MINFROM = FROMS.length ? Math.min(...FROMS) : null;
$('#tick').innerHTML = (() => {
  const it = [['shield-check', 'No-licence models'], ['route', 'Up to <em>200 km</em> range'], ['plug-zap', 'Charges from a wall socket'], ['badge-check', 'Up to <em>5-yr</em> warranty'],
    ['store', '400+ dealers'], ['battery-charging', 'Lithium-ion <em>or</em> graphene'], ['indian-rupee', MINFROM != null ? 'From ' + inr(MINFROM) : 'Price on request']];
  const s = it.map(([ic, t]) => `<span><i data-lucide="${ic}"></i>${t}</span>`).join('');
  return s + s;
})();
$('#fCount').textContent = MODELS.length;
$('#fFrom').textContent = MINFROM != null ? kfmt(MINFROM) : 'On request';

// Hero turntable shows the featured scooters (Storm/Lima/Neon); if none are flagged, fall back to the full lineup.
const FEAT = MODELS.filter(m => m.f);
const HERO = (FEAT.length ? FEAT : MODELS).slice().sort((a, b) => a.i - b.i);
HERO.forEach(m => { if (m.img) { const im = new Image(); im.src = m.img; } });   // preload hero photos, no flash on switch
let hi = 0, auto;
const best = m => Object.values(m.v).reduce((a, b) => b.km > a.km ? b : a, { km: 0 });
function roll(id, txt) { const el = $(id); el.textContent = txt; if (!reduce) { el.classList.remove('roll'); void el.offsetWidth; el.classList.add('roll'); } }
function setHero(i, ox = 50, oy = 50) {
  hi = (i + HERO.length) % HERO.length;
  const m = HERO[hi], b = best(m);
  const img = $('#bikeImg');                                    // scooter photo from the DB (per featured model)
  if (m.img && img.getAttribute('src') !== m.img) img.src = m.img;
  img.alt = m.n;
  if (reduce) disc.parentElement.style.setProperty('--mc', m.c);
  else {
    wash.style.setProperty('--wc', m.c); wash.style.setProperty('--wx', ox + '%'); wash.style.setProperty('--wy', oy + '%');
    wash.classList.remove('go'); void wash.offsetWidth; wash.classList.add('go');
    clearTimeout(wash.t); wash.t = setTimeout(() => { stage.style.setProperty('--mc', m.c); wash.classList.remove('go'); }, 900);
    img.classList.remove('swap'); void img.offsetWidth; img.classList.add('swap');
  }
  $('#arc').style.strokeDashoffset = 1093 * (1 - b.km / 200);
  $('#needle').style.transform = `rotate(${(b.km / 200 - .5) * 270}deg)`;
  roll('#rRange', b.km); roll('#rSpeed', m.spd != null ? m.spd : '—'); roll('#rPrice', m.from != null ? kfmt(m.from) : 'On request');
  $('#hName').textContent = m.n;
  $('#hIdx').textContent = `${String(hi + 1).padStart(2, '0')} / ${String(HERO.length).padStart(2, '0')} · VIEW ↓`;
}
const startAuto = () => { clearInterval(auto); if (!reduce) auto = setInterval(() => setHero(hi + 1, 85, 30), 4800); };
$('#hNext').onclick = () => { setHero(hi + 1, 90, 50); startAuto(); };
$('#hPrev').onclick = () => { setHero(hi - 1, 10, 50); startAuto(); };
$('#hGo').onclick = e => {
  e.preventDefault();
  const card = cardOf[HERO[hi].id];
  if (card.hidden) { S = { ...DEF, names:[], colors:[], words:[] }; qEl.value = ''; render(); }
  const y = card.getBoundingClientRect().top + scrollY - 200;
  lenis ? lenis.scrollTo(y) : scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
  setTimeout(() => { card.classList.remove('flash'); void card.offsetWidth; card.classList.add('flash'); }, 700);
};
stage.addEventListener('mouseenter', () => clearInterval(auto));
stage.addEventListener('mouseleave', startAuto);
// swipe / drag to switch
let sx = null;
stage.addEventListener('pointerdown', e => { if (e.target.closest('button,a')) return; sx = e.clientX; });
addEventListener('pointerup', e => { if (sx == null) return; const dx = e.clientX - sx; sx = null;
  if (Math.abs(dx) > 50) { setHero(hi + (dx < 0 ? 1 : -1), dx < 0 ? 90 : 10, 50); startAuto(); } });
// cursor parallax
const layers = $$('#stage [data-depth]');
let px = 0, py = 0, tx = 0, ty = 0;
if (fine && !reduce) {
  $('.mh').addEventListener('mousemove', e => { px = e.clientX / innerWidth - .5; py = e.clientY / innerHeight - .5; });
  (function par() { tx += (px - tx) * .08; ty += (py - ty) * .08;
    layers.forEach(l => { const d = +l.dataset.depth; l.style.transform = `translate(${(tx * d).toFixed(2)}px,${(ty * d).toFixed(2)}px)`; });
    $('#bike').style.transform = `translate(${(tx * 22).toFixed(2)}px,${(ty * 14).toFixed(2)}px) rotate(${(tx * 3).toFixed(2)}deg)`;
    requestAnimationFrame(par); })();
}
$('#askBtn').onclick = () => { toGrid(); setTimeout(() => qEl.focus({ preventScroll: true }), reduce ? 0 : 700); };

/* personas */
$('#personas').innerHTML = PERSONAS.map((p, i) => `
  <div data-anim="up" style="--d:${i * .08}s"><button class="persona" type="button" data-q="${p.q}" style="--pc:${p.c}" data-cursor="SEARCH">
    <span class="persona__ic"><i data-lucide="${p.ic}"></i></span>
    <span><span class="persona__t">${p.t}</span><span class="persona__d">${p.d}</span></span>
    <code>${p.q}</code>
  </button></div>`).join('');
$$('.persona').forEach(p => {
  p.addEventListener('pointermove', e => { const r = p.getBoundingClientRect(); p.style.setProperty('--mx', (e.clientX - r.left) / r.width * 100 + '%'); p.style.setProperty('--my', (e.clientY - r.top) / r.height * 100 + '%'); }); });

/* ───────── SHARED CHROME (same behaviour as index.html) ───────── */
let lenis = null;
if (!reduce && typeof Lenis !== 'undefined') { lenis = new Lenis({ lerp: .1, smoothWheel: true }); (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(performance.now()); }
document.addEventListener('click', e => { const a = e.target.closest('a[href^="#"]'); if (!a || a.getAttribute('href').length < 2 || a.id === 'hGo') return;
  const t = document.querySelector(a.getAttribute('href')); if (!t) return; e.preventDefault();
  lenis ? lenis.scrollTo(t, { offset: -10 }) : t.scrollIntoView({ behavior: 'smooth' }); });

const mark = $('#mark'); if (mark) mark.innerHTML = [...mark.textContent].map(c => `<span>${c}</span>`).join('');

/* reveal: [data-anim] + cards */
const io = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting) return; e.target.classList.add('in'); io.unobserve(e.target); }), { threshold: .12, rootMargin: '0px 0px -6% 0px' });
$$('[data-anim]').forEach(el => io.observe(el));
Object.values(cardOf).forEach((c, i) => { c.style.setProperty('--d', (i % 3) * .09 + 's'); io.observe(c); });

/* cursor */
if (fine && !reduce) {
  const cur = $('#cur'), ring = $('#curRing'); let mx = -100, my = -100, rx = mx, ry = my;
  addEventListener('mousemove', e => { mx = e.clientX; my = e.clientY; cur.style.transform = `translate(${mx - 4}px,${my - 4}px)`; });
  document.addEventListener('mouseover', e => { const c = e.target.closest('[data-cursor]'), a = e.target.closest('a,button,input,select');
    const label = c && c.dataset.cursor && !(c.closest('.mc') && c.closest('.mc').classList.contains('spin-on') && c.classList.contains('mc__media')) ? c.dataset.cursor : '';
    const onBtn = a && c && c.contains(a) && a !== c;
    ring.classList.toggle('big', !!label && !onBtn); ring.textContent = label && !onBtn ? label : ''; ring.classList.toggle('hov', (!label || onBtn) && !!a); });
  (function loop() { rx += (mx - rx) * .16; ry += (my - ry) * .16; ring.style.transform = `translate(${rx}px,${ry}px) translate(-50%,-50%)`; requestAnimationFrame(loop); })();
}

/* scroll: progress bar, nav hide/solid, ghost word drift */
const ghost = $('#ghost');
function onScroll() {
  const y = scrollY, docH = document.documentElement.scrollHeight - innerHeight;
  $('#sbar').style.setProperty('--sp', docH > 0 ? y / docH : 0);
  if (y < innerHeight * 1.2) ghost.style.setProperty('--gx', (-y * .5) + 'px');
}
addEventListener('scroll', onScroll, { passive: true });
addEventListener('resize', () => $$('.mc__bat .seg').forEach(segMove));

/* ───────── BOOT ───────── */
const q0 = new URLSearchParams(location.search).get('q');
if (q0) { qEl.value = q0; S = parse(q0); }
render();
setHero(0);
startAuto();
lucide.createIcons();
onScroll();
requestAnimationFrame(() => root.classList.add('ready'));
addEventListener('load', () => { $$('.mc__bat .seg').forEach(segMove); });
document.addEventListener('visibilitychange', () => document.hidden ? clearInterval(auto) : startAuto());

/* exposed for quick checks in the console / tests */
window.HazraModels = { parse, compute: () => compute().map(r => ({ id: r.m.id, k: r.k, price: r.m.v[r.k].p, rating: r.m.r })), setQuery: setQ };
})();
