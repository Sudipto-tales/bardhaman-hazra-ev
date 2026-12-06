/* service-support.html — service categories, centre finder (PIN / location), FAQ. */
(() => {
const { $, esc } = Site;
const CATS = [
  { v: 'battery', t: 'Battery', i: 'battery-charging', c: 'var(--flame)', s: ['Range dropped suddenly', 'Pack not charging to full', 'Swelling, heat or smell — stop riding and call us'] },
  { v: 'charger', t: 'Charger', i: 'plug-zap', c: 'var(--violet)', s: ['Charger light does not come on', 'Charger gets very hot', 'Damaged cable or plug'] },
  { v: 'motor', t: 'Motor', i: 'cog', c: 'var(--blue)', s: ['Grinding or humming noise', 'Loss of pickup', 'Wheel does not turn freely'] },
  { v: 'controller', t: 'Controller', i: 'cpu', c: 'var(--magenta)', s: ['Error code on the display', 'Scooter powers on but will not move', 'Jerky throttle response'] },
  { v: 'chassis', t: 'Chassis', i: 'frame', c: 'var(--orange)', s: ['Frame crack or bend', 'Loose body panels or rattles', 'Suspension or steering play'] },
  { v: 'other', t: 'Other issues', i: 'circle-help', c: 'var(--ink)', s: ['Brakes, tyres, lights', 'Display, horn or switches', 'Anything else'] }
];
$('#cats').innerHTML = CATS.map((c, i) => `<button type="button" class="card card--hov" data-cat="${c.v}" data-anim="up" style="--d:${i * .06}s;--c:${c.c};text-align:left;display:grid;align-content:start" data-cursor="Book">
  <span class="card__ico"><i data-lucide="${c.i}"></i></span><h3 class="h4" style="font:400 var(--fs-d-xs)/1 var(--display);text-transform:uppercase">${c.t}</h3>
  <ul class="ticks" style="margin:14px 0 18px">${c.s.map(x => `<li>${x}</li>`).join('')}</ul>
  <span class="mono" style="color:var(--flame);display:inline-flex;gap:6px;align-items:center">Request service <i data-lucide="arrow-right"></i></span></button>`).join('');
$('#svcCat').insertAdjacentHTML('beforeend', CATS.map(c => `<option value="${c.v}">${c.t}</option>`).join(''));
$('#cats').addEventListener('click', e => { const b = e.target.closest('[data-cat]'); if (!b) return;
  $('#svcCat').value = b.dataset.cat; Site.check($('#svcCat')); Site.scrollTo('#request'); setTimeout(() => $('#serviceForm [name=name]').focus({ preventScroll: true }), 600); });
Site.reveal($('#cats'));

/* ── centre finder ── */
const list = $('#centreList'), status = $('#pinStatus'), pin = $('#pin');
async function show(opts, label) {
  list.innerHTML = ''; status.textContent = 'Searching…';
  try {
    const r = await Locator.find({ ...opts, type: 'service' });
    if (!r.length) { status.textContent = '';
      list.innerHTML = `<div class="empty" style="grid-column:1/-1"><b>No service centre on our list matches ${esc(label)} yet.</b><br>Call <a href="tel:+919829016542" style="color:var(--flame)">+91 98290 16542</a> and we'll direct you to the nearest authorised point, or <a href="#roadside" style="color:var(--flame)">request roadside help</a>.</div>`; return; }
    status.textContent = `${r.length} centre${r.length > 1 ? 's' : ''} ${opts.geo ? 'nearest to your location' : 'matching PIN ' + label}`;
    list.innerHTML = r.map(s => Locator.card(s)).join('');
    const sel = $('#svcCentre'); if (sel && !sel.value) sel.value = r[0].id;
    Site.icons();
  } catch (err) { status.textContent = 'Could not load centres. Please try again.'; }
}
$('#pinForm').addEventListener('submit', e => { e.preventDefault(); if (Site.check(pin)) return pin.focus(); show({ pin: pin.value.trim() }, pin.value.trim()); });
pin.addEventListener('input', () => { pin.value = pin.value.replace(/\D/g, '').slice(0, 6); });
$('#geoBtn').addEventListener('click', async () => { const b = $('#geoBtn'); Site.busy(b, true); status.textContent = 'Getting your location…';
  try { const g = await Locator.locate(); await show({ geo: g, pin: Locator.PIN.test(pin.value) ? pin.value : '' }, 'your location'); }
  catch (err) { status.textContent = err.message; } finally { Site.busy(b, false); } });

Site.faq($('#faqList'), [
  ['Where can I get my Hazra serviced?', 'At any authorised Hazra showroom or service centre. Use the finder above with your PIN code, or call +91 98290 16542.'],
  ['Is my repair covered by warranty?', 'Manufacturing defects in covered components are repaired free within the warranty period, provided the scooter is registered and has been serviced at authorised centres. See the <a href="warranty-policy.html" style="color:var(--flame)">warranty policy</a> for what is and is not covered.'],
  ['What do I need to bring?', 'The scooter, the purchase invoice and the owner\'s manual / service record. For battery or charger issues, bring the charger too.'],
  ['How long does a service take?', 'Routine checks are usually done the same day. Repairs that need parts take longer — the centre will give you an estimate after inspection.'],
  ['Can I check my warranty status online?', 'Yes — use <a href="warranty-policy.html#check" style="color:var(--flame)">Check your warranty</a> with your chassis or registration number and registered mobile.'],
  ['What if the battery swells, smells or gets very hot?', 'Stop riding and stop charging immediately, move the scooter away from people and anything flammable, and call us.']
]);
})();
