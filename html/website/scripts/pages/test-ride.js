/* test-ride.html — 6-step booking: PIN → showroom → scooter → date & time → details → confirmation.
   · Showrooms: Locator (HZ.SHOWROOMS, or GET /api/showrooms when live). Only type "showroom" offers test rides.
   · Slots: showroom.schedule when published; otherwise default hourly slots 10:00–18:00, labelled as such.
     Live: GET /api/showrooms/{id}/slots?date=YYYY-MM-DD → { slots:[{time:"10:00", available:true}] }.
   · Progress is kept in sessionStorage (hz-testride) until a booking succeeds. Nothing is booked before
     POST /api/test-rides returns successfully; in prototype mode the confirmation says nothing was sent. */
(() => {
const { $, $$, esc } = Site, form = $('#trForm'), KEY = 'hz-testride';
const panels = $$('.panel'), steps = $$('#stepper li');
let step = 1, maxStep = 1, found = [], geo = null;
const state = () => Object.fromEntries(new FormData(form));
const showroom = id => found.find(s => s.id === id) || HZ.SHOWROOMS.find(s => s.id === id);
const model = id => HZ.MODELS.find(m => m.id === id);
const inr = n => '₹' + n.toLocaleString('en-IN');
const IST = () => new Date(Date.now() + 330 * 60000);                 // wall-clock in India, read with getUTC*
const ymd = d => d.toISOString().slice(0, 10);

/* ── navigation ── */
function go(n, { focus = true } = {}) {
  step = n; maxStep = Math.max(maxStep, n);
  panels.forEach(p => p.classList.toggle('on', +p.dataset.step === n));
  steps.forEach((li, i) => { li.classList.toggle('on', i + 1 === n); li.classList.toggle('done', i + 1 < n);
    const b = li.querySelector('button'); b.disabled = n === 6 || i + 1 > maxStep || i === 5; b.setAttribute('aria-current', i + 1 === n ? 'step' : 'false'); });
  if (focus) { Site.scrollTo('#book', -100); const h = $(`.panel[data-step="${n}"] h2`); if (h) { h.tabIndex = -1; h.focus({ preventScroll: true }); } }
  summary(); save();
}
$('#stepper').addEventListener('click', e => { const b = e.target.closest('[data-go]'); if (b && !b.disabled) go(+b.dataset.go); });
form.addEventListener('click', e => {
  if (e.target.closest('[data-back]')) go(step - 1);
  if (e.target.closest('[data-next]')) { const p = $(`.panel[data-step="${step}"]`); if (Site.validate(p)) { if (step === 3) buildDates(); go(step + 1); } }
});
form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.id === 'trPin') { e.preventDefault(); $('#findBtn').click(); } });

/* ── step 1: PIN / location ── */
const pin = $('#trPin'), st1 = $('#s1status'), none = $('#s1none');
pin.addEventListener('input', () => { pin.value = pin.value.replace(/\D/g, '').slice(0, 6); });
async function search(opts) {
  none.hidden = true; st1.textContent = 'Finding showrooms…';
  try {
    found = await Locator.find({ ...opts, type: 'showroom', limit: 6 });
    if (!found.length) { st1.textContent = '';
      none.innerHTML = `<div class="note note--info"><i data-lucide="map-pin-off"></i><div><b>No test-ride showroom near ${esc(opts.pin || 'you')} yet.</b>
        We're adding showrooms every month. You can still:</div></div>
        <div class="ccard__act" style="margin-top:14px"><a href="#" id="tryGeo"><i data-lucide="locate-fixed"></i>Show nearest anywhere</a><a href="tel:+919829016542"><i data-lucide="phone"></i>Call to arrange a ride</a>
        <a href="https://wa.me/919829016542?text=${encodeURIComponent('Test ride request, PIN ' + (opts.pin || ''))}" target="_blank" rel="noopener"><i data-lucide="message-circle"></i>WhatsApp us</a><a href="dealer-locator.html"><i data-lucide="store"></i>All showrooms</a></div>`;
      none.hidden = false; Site.icons(); return; }
    st1.textContent = '';
    renderShowrooms(opts); go(2);
  } catch (err) { st1.textContent = 'Could not load showrooms. Please try again.'; }
}
$('#findBtn').addEventListener('click', () => { if (Site.check(pin)) return pin.focus(); geo = null; search({ pin: pin.value }); });
async function useGeo(btn) { Site.busy(btn, true); st1.textContent = 'Getting your location…';
  try { geo = await Locator.locate(); await search({ geo, pin: Locator.PIN.test(pin.value) ? pin.value : '' }); }
  catch (err) { st1.textContent = err.message; } finally { Site.busy(btn, false); } }
$('#geoBtn').addEventListener('click', () => useGeo($('#geoBtn')));
none.addEventListener('click', e => { if (e.target.closest('#tryGeo')) { e.preventDefault(); useGeo($('#geoBtn')); } });

/* ── step 2: showrooms ── */
function renderShowrooms(opts) {
  $('#s2meta').textContent = opts.geo ? 'Sorted by distance' : 'Matched by PIN ' + opts.pin;
  $('#showroomOpts').innerHTML = found.map(s => Locator.card(s, { select: 'showroom' }).replace('<span class="badge badge--ok">Showroom · sales &amp; service</span>', '<span class="badge badge--ok">Test rides available</span>')).join('');
  const cur = state().showroom; if (cur) { const r = $(`#showroomOpts input[value="${cur}"]`); if (r) r.checked = true; }
  Site.icons();
}
$('#showroomOpts').addEventListener('change', () => { $('#slots').innerHTML = ''; summary(); save(); });

/* ── step 3: models (HZ.MODELS: the live catalogue, or the prototype list in html/website) ──
   Facts a model lacks (the catalogue has no price or top speed) are left out of its card. */
const mspec = m => [m.range != null && `<span><b>${m.range}</b>km range*</span>`, m.top != null && `<span><b>${m.top}</b>km/h top</span>`,
  m.chg && `<span><b>${esc(m.chg.replace(/\s*hrs?$/i, ' h'))}</b>charge</span>`, m.warr != null && `<span><b>${m.warr} yr</b>warranty</span>`,
  m.from != null && `<span><b>${inr(m.from)}</b>from</span>`].filter(Boolean).slice(0, 3).join('');
$('#modelOpts').innerHTML = HZ.MODELS.map(m => `<label class="ocard mcard"><input type="radio" name="model" value="${m.id}" required data-msg="Please choose a scooter.">
  <span class="ocard__b"><span class="ocard__img${HZ.LIVE ? ' ocard__img--fit' : ''}" style="--pos:${m.pos}">${m.img ? `<img src="${m.img}" alt="${esc(m.name)}" loading="lazy">` : ''}</span>
  <h4>${esc(m.name)}</h4><span class="mono" style="color:var(--flame)">${esc(m.tag || '')}</span>
  <span class="mspec">${mspec(m)}</span></span></label>`).join('')
  + `<p class="muted" style="grid-column:1/-1;font-size:var(--fs-meta)">*Claimed range of the longest-range battery option. ${HZ.LIVE ? 'Ask the showroom for the on-road price.' : 'Prices are ex-showroom starting prices; confirm at the showroom.'}</p>`;
$('#modelOpts').addEventListener('change', () => { summary(); save(); });

/* ── step 4: date + slots ── */
const DEFAULT = ['10:00', '18:00'];
function hoursFor(s, dow) { if (s && s.schedule) return s.schedule[dow] || null; return DEFAULT; }
function buildDates() {
  const s = showroom(state().showroom), now = IST(), wrap = $('#dates'), keep = state().date;
  const days = Array.from({ length: 14 }, (_, i) => { const d = new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate() + i)); return d; });
  wrap.innerHTML = days.map((d, i) => { const h = hoursFor(s, d.getUTCDay()), v = ymd(d);
    const closedToday = i === 0 && h && (now.getUTCHours() + 2 >= +h[1].slice(0, 2));   // too late today
    const off = !h || closedToday;
    return `<label><input type="radio" name="date" value="${v}" required data-msg="Please choose a date." ${off ? 'disabled' : ''}${keep === v && !off ? ' checked' : ''}>
      <span>${d.toLocaleDateString('en-IN', { weekday: 'short', timeZone: 'UTC' })}<b>${d.getUTCDate()}</b>${d.toLocaleDateString('en-IN', { month: 'short', timeZone: 'UTC' })}</span></label>`; }).join('');
  const note = $('#slotNote');
  note.hidden = false;
  note.innerHTML = s && s.schedule ? `<i data-lucide="info"></i><span>Times follow ${esc(s.name)}'s opening hours (${esc(s.hours)}). Greyed-out days are closed or fully booked.</span>`
    : `<i data-lucide="info"></i><span>${esc(s ? s.name : 'This showroom')} hasn't published live availability yet, so these are standard slots. The showroom will call to confirm your exact time.</span>`;
  Site.icons(); buildSlots();
}
async function buildSlots() {
  const v = state().date, s = showroom(state().showroom), box = $('#slots');
  if (!v) { box.innerHTML = '<p class="muted" style="grid-column:1/-1">Choose a date to see times.</p>'; return; }
  const d = new Date(v + 'T00:00:00Z'), h = hoursFor(s, d.getUTCDay()), now = IST(), today = v === ymd(now);
  if (!h) { box.innerHTML = '<p class="muted" style="grid-column:1/-1">The showroom is closed on this day — please pick another date.</p>'; return; }
  let times = []; for (let t = +h[0].slice(0, 2); t < +h[1].slice(0, 2); t++) times.push(String(t).padStart(2, '0') + ':00');
  let avail = Object.fromEntries(times.map(t => [t, !(today && +t.slice(0, 2) <= now.getUTCHours() + 1)]));
  if (Hazra.live && s) { box.innerHTML = '<p class="muted">Checking availability…</p>';
    try { const r = await Hazra.get(`/api/showrooms/${encodeURIComponent(s.id)}/slots?date=${v}`); times = r.data.slots.map(x => x.time); avail = Object.fromEntries(r.data.slots.map(x => [x.time, x.available])); }
    catch (e) { /* fall back to standard slots */ } }
  const keep = state().time;
  box.innerHTML = times.map(t => `<label><input type="radio" name="time" value="${t}" required data-msg="Please choose a time." ${avail[t] ? '' : 'disabled'}${keep === t && avail[t] ? ' checked' : ''}><span>${t}</span></label>`).join('')
    || '<p class="muted" style="grid-column:1/-1">No slots left on this day — please pick another date.</p>';
}
$('#dates').addEventListener('change', () => { buildSlots(); summary(); save(); });
$('#slots').addEventListener('change', () => { summary(); save(); });

/* ── summary ── */
function summary() {
  const f = state(), s = showroom(f.showroom), m = model(f.model);
  const row = (k, v) => `<dt>${k}</dt><dd class="${v ? '' : 'empty'}">${v || '—'}</dd>`;
  $('#sum').innerHTML = row('PIN', esc(f.pin)) + row('Showroom', s && esc(s.name)) + row('Scooter', m && esc(m.name))
    + row('Date', f.date && Site.fmtDate(f.date + 'T12:00:00Z', { weekday: 'short', day: 'numeric', month: 'short' })) + row('Time', esc(f.time));
}
$('#sumTgl').addEventListener('click', () => $('.tr__sum').classList.toggle('open'));

/* ── save / restore progress (sessionStorage) ── */
function save() { try { sessionStorage.setItem(KEY, JSON.stringify({ f: state(), step, maxStep, found, geo })); } catch (e) {} }
form.addEventListener('input', () => { if (step >= 5) save(); });
async function restore() {
  let d; try { d = JSON.parse(sessionStorage.getItem(KEY)); } catch (e) {}
  const q = new URLSearchParams(location.search);
  if (q.get('model') && model(q.get('model'))) { const r = $(`#modelOpts input[value="${q.get('model')}"]`); r.checked = true; }
  if (!d || !d.f) { go(1, { focus: false }); return; }
  found = d.found || []; geo = d.geo;
  const set = (n, v) => { const els = form.elements[n]; if (!els || v == null) return; if (els instanceof RadioNodeList) { [...els].forEach(r => r.checked = r.value === v); } else if (els.type === 'checkbox') els.checked = !!v; else if (els.type === 'radio') els.checked = els.value === v; else els.value = v; };
  set('pin', d.f.pin);
  if (found.length) renderShowrooms({ pin: d.f.pin, geo });
  ['showroom', 'model', 'name', 'mobile', 'email', 'city', 'pin2', 'contact_via', 'message'].forEach(n => set(n, d.f[n]));
  if (d.f.showroom) { buildDates(); set('date', d.f.date); await buildSlots(); set('time', d.f.time); }
  maxStep = Math.min(d.maxStep || 1, 5); go(Math.min(d.step || 1, 5), { focus: false });
  if (step > 1) Site.toast('We kept your progress — carry on where you left off.');
}

/* ── submit (step 5 → 6) ── */
form.addEventListener('submit', async e => {
  e.preventDefault(); if (form.dataset.busy) return;
  Site.alert(form, '');
  for (let n = 1; n <= 5; n++) { const p = $(`.panel[data-step="${n}"]`); if (n < 5 && !Site.validate(p)) { go(n); Site.validate(p); return; } }
  if (!Site.validate($('.panel[data-step="5"]'))) return;
  const btn = $('#confirmBtn'); form.dataset.busy = '1'; Site.busy(btn, true);
  const f = state(), s = showroom(f.showroom), m = model(f.model);
  try {
    const r = await Hazra.send('/api/test-rides', { showroom_id: f.showroom, model_id: f.model, date: f.date, time: f.time, name: f.name, mobile: f.mobile, email: f.email,
      city: f.city, pin: f.pin2, contact_via: f.contact_via, message: f.message, consent: !!f.consent, search_pin: f.pin });
    const ref = r.data && r.data.reference, status = r.prototype ? ['none', 'Not sent — prototype'] : r.data && r.data.status === 'confirmed' ? ['ok', 'Confirmed'] : ['pend', 'Requested — showroom will confirm'];
    $('#doneMsg').textContent = r.prototype ? 'This is how your confirmation will look. In this prototype the booking was not sent to a showroom.'
      : `We've sent the details to ${s.name}. They'll ${f.contact_via === 'email' ? 'email' : f.contact_via === 'whatsapp' ? 'WhatsApp' : 'call'} you to confirm.`;
    $('#trDone [data-proto]').innerHTML = r.prototype ? Site.protoNote('POST /api/test-rides') : '';
    const when = Site.fmtDate(f.date + 'T12:00:00Z', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    $('#doneList').innerHTML = [['Booking reference', ref ? `<b style="font:400 22px var(--display)">${esc(ref)}</b>` : 'Issued once the booking is received'], ['Status', `<span class="badge badge--${status[0]}">${status[1]}</span>`],
      ['Name', esc(f.name)], ['Mobile', esc(f.mobile)], ['Email', esc(f.email)], ['Scooter', esc(m.name)], ['Showroom', `${esc(s.name)}<br><span class="muted" style="font-weight:400">${esc(s.address)}</span>`],
      ['Date &amp; time', `${when}, ${esc(f.time)} IST`], ['Showroom contact', `<a href="${Locator.tel(s.phone)}" style="color:var(--flame)">${esc(s.phone)}</a>`]]
      .map(([k, v]) => `<dt>${k}</dt><dd>${v}</dd>`).join('');
    $('#doneDir').href = Locator.dir(s);
    $('#icsBtn').onclick = () => ics(f, s, m, ref);
    go(6); maxStep = 6; form.reset();
    try { sessionStorage.removeItem(KEY); } catch (err) {}
    Site.icons(); $('#trDone').focus({ preventScroll: true });
  } catch (err) {
    Site.alert(form, err.status === 409 ? ' That time slot was just taken — please pick another time.' : err.status === 422 ? ' Please check your details and try again.' : ' Please check your connection and try again, or call +91 98290 16542.');
    if (err.status === 409) { go(4); buildSlots(); }
  } finally { delete form.dataset.busy; Site.busy(btn, false); }
});
function ics(f, s, m, ref) {
  const [h] = f.time.split(':'), start = f.date.replace(/-/g, '') + 'T' + h + '0000', end = f.date.replace(/-/g, '') + 'T' + String(+h + 1).padStart(2, '0') + '0000';
  const t = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Hazra Electrical Bike//Test ride//EN', 'BEGIN:VEVENT', `UID:${ref || Date.now()}@hazraelectricalbike.com`,
    `DTSTAMP:${new Date().toISOString().replace(/[-:]/g, '').slice(0, 15)}Z`, `DTSTART;TZID=Asia/Kolkata:${start}`, `DTEND;TZID=Asia/Kolkata:${end}`,
    `SUMMARY:Hazra test ride — ${m.name}`, `LOCATION:${s.name}, ${s.address}`.replace(/,/g, '\\,'), `DESCRIPTION:Showroom phone ${s.phone}`, 'END:VEVENT', 'END:VCALENDAR'].join('\r\n');
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([t], { type: 'text/calendar' })); a.download = 'hazra-test-ride.ics'; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}
$('#againBtn').addEventListener('click', () => { found = []; geo = null; maxStep = 1; $('#showroomOpts').innerHTML = ''; $('#dates').innerHTML = ''; $('#slots').innerHTML = ''; go(1); });
restore();
})();
