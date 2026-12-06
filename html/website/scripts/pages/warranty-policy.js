/* warranty-policy.html — TOC, FAQ and the "Check your warranty" lookup.
   Backend: POST /api/warranty/lookup { by:'vin'|'reg', id, mobile, otp } → response documented in API-INTEGRATION.md.
   No backend → an integration notice is shown; nothing is invented.
   Design review only: add ?preview=active|expired|pending|not_registered|not_found to the URL to see each
   result layout filled with clearly labelled SAMPLE data. */
(() => {
const { $, esc } = Site;
Site.toc($('#policy'), $('#toc'));
Site.faq($('#faqList'), [
  ['Do I have to register to get warranty?', 'Yes. Warranty activation requires registration on the day of purchase. <a href="warranty-registration.html" style="color:var(--flame)">Register here</a>.'],
  ['What is the difference between free extended and paid extended warranty?', 'The free extended year (up to 1 year on chassis, motor and controller) comes with purchase-day registration. Paid extended warranty is an optional 1- or 2-year add-on for the same parts.'],
  ['Is the battery covered for 3 years?', 'Lithium batteries have 3 years of standard warranty. Graphene batteries have 1 year.'],
  ['Does warranty move to a new owner?', 'Contact support with both owners\' details; transfers are handled as per the prevailing policy.'],
  ['My warranty check says "not found".', 'Check the chassis / registration number and use the mobile number given at registration. If it still fails, call +91 98290 16542.']
]);

/* ── search-by toggle ── */
const idIn = $('#idIn'), idLbl = $('#idLbl');
document.querySelectorAll('input[name="by"]').forEach(r => r.addEventListener('change', () => {
  const reg = r.value === 'reg' && r.checked; if (!r.checked) return;
  idIn.dataset.v = reg ? 'regno' : 'vin'; idLbl.innerHTML = (reg ? 'Registration number' : 'Chassis / VIN number') + ' <em>*</em>';
  idIn.placeholder = reg ? 'e.g. WB 02 AB 1234' : 'As on the frame / invoice'; idIn.value = ''; Site.check(idIn); idIn.closest('.fld').classList.remove('bad'); }));

/* ── result rendering (from API response only) ── */
const out = $('#checkOut');
const BADGE = { active: ['ok', 'Active'], expired: ['exp', 'Expired'], pending: ['pend', 'Pending verification'], not_registered: ['none', 'Not registered'], not_found: ['none', 'Record not found'], none: ['none', 'None'], eligible: ['info', 'Eligible to buy'] };
const badge = s => { const b = BADGE[s] || ['none', esc(s)]; return `<span class="badge badge--${b[0]}">${b[1]}</span>`; };
const d = v => v ? Site.fmtDate(v) : '—';
const left = end => { if (!end) return '—'; const n = Math.ceil((new Date(end) - Date.now()) / 864e5); if (n <= 0) return 'Ended';
  const y = Math.floor(n / 365), m = Math.floor((n % 365) / 30); return [y && `${y} yr`, m && `${m} mo`].filter(Boolean).join(' ') || `${n} days`; };
const NEXT = {
  not_registered: ['This scooter has no warranty registration on record.', '<a class="btn btn--flame" href="warranty-registration.html">Register now <i data-lucide="arrow-right"></i></a>'],
  pending: ['Your registration is being verified. This usually takes 1–2 working days.', '<a class="btn btn--line" href="contact.html">Contact support</a>'],
  expired: ['Warranty on this scooter has ended. Paid service is still available at any authorised centre.', '<a class="btn btn--ink" href="service-support.html#request">Book a service <i data-lucide="arrow-right"></i></a>'],
  not_found: ['We couldn\'t find a scooter with these details. Check the number and the registered mobile.', '<a class="btn btn--line" href="tel:+919829016542">Call +91 98290 16542</a>'],
  active: ['', '<a class="btn btn--line" href="service-support.html#request">Raise a service request</a>']
};
function render(r, sample) {
  const s = r.status, v = r.vehicle || {}, ext = r.extended || {};
  const head = sample ? '<div class="note note--dev" style="margin-bottom:14px"><i data-lucide="flask-conical"></i><span>DESIGN PREVIEW — sample data, not a real vehicle.</span></div>' : '';
  if (s === 'not_found' || s === 'not_registered') {
    out.innerHTML = head + `<div class="fcard" style="display:grid;gap:14px;justify-items:start">${badge(s)}<h3 class="h4">${s === 'not_found' ? 'Record not found' : 'Not registered'}</h3><p class="muted">${NEXT[s][0]}</p>${NEXT[s][1]}</div>`;
    return Site.icons();
  }
  const ext_ = ext.status === 'active' ? `${badge('active')} <span class="muted" style="font-size:var(--fs-sm)">${esc(ext.plan || '')} · until ${d(ext.ends)}</span>`
    : ext.status === 'eligible' ? `${badge('eligible')} <a href="extended-warranty.html" style="color:var(--flame);font-weight:600">Buy before ${d(ext.window_ends)}</a>` : badge(ext.status || 'none');
  out.innerHTML = head + `<div class="fcard">
    <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;margin-bottom:20px">
      <div><div class="mono">Warranty status</div><h3 class="h3" style="margin-top:8px">${esc(v.model || 'Your scooter')}</h3></div>${badge(s)}</div>
    <div class="g2" style="gap:30px">
      <dl class="dl"><dt>Chassis / VIN</dt><dd>${esc(v.vin || '—')}</dd><dt>Registration no.</dt><dd>${esc(v.reg_no || '—')}</dd><dt>Dealer</dt><dd>${esc(v.dealer || '—')}</dd>
        <dt>Purchase date</dt><dd>${d(r.purchase_date)}</dd><dt>Warranty start</dt><dd>${d(r.warranty_start)}</dd><dt>Warranty expiry</dt><dd>${d(r.warranty_end)}</dd><dt>Extended warranty</dt><dd>${ext_}</dd></dl>
      <div class="tblw"><table class="tbl"><thead><tr><th scope="col">Component</th><th scope="col">Status</th><th scope="col">Until</th><th scope="col">Remaining</th></tr></thead><tbody>
        ${(r.components || []).map(c => `<tr><td data-l="Component">${esc(c.name)}</td><td data-l="Status">${badge(c.status)}</td><td data-l="Until">${d(c.ends)}</td><td data-l="Remaining">${c.status === 'active' ? left(c.ends) : '—'}</td></tr>`).join('')}
      </tbody></table></div>
    </div>
    ${NEXT[s] && NEXT[s][0] ? `<div class="note note--info" style="margin-top:20px"><i data-lucide="info"></i><div><b>Next step</b>${NEXT[s][0]}</div></div>` : ''}
    <div class="factions" style="margin-top:18px">${(NEXT[s] || NEXT.active)[1]}</div></div>`;
  Site.icons();
}

const form = $('#checkForm');
form.addEventListener('submit', async e => {
  e.preventDefault(); if (form.dataset.busy) return;
  Site.alert(form, ''); if (!Site.validate(form) || !Site.otpOk(form)) return;
  const btn = form.querySelector('[type=submit]'); form.dataset.busy = '1'; Site.busy(btn, true); out.innerHTML = '';
  try {
    const fd = new FormData(form), r = await Hazra.send('/api/warranty/lookup', { by: fd.get('by'), id: String(fd.get('id')).toUpperCase().replace(/\s+/g, ''), mobile: fd.get('mobile'), otp: fd.get('otp') });
    if (r.prototype) {
      out.innerHTML = `<div class="fcard" style="display:grid;gap:12px">${badge('pending').replace('Pending verification', 'Not connected')}<h3 class="h4">Warranty lookup isn't connected yet</h3>
        <p class="muted">This page is ready to show live warranty records, but the lookup service has not been connected. No warranty information is shown until it is — nothing here is made up.</p>
        ${Site.protoNote('POST /api/warranty/lookup')}<p class="muted" style="font-size:var(--fs-sm)">Need your status now? Call <a href="tel:+919829016542" style="color:var(--flame)">+91 98290 16542</a>.</p></div>`;
      Site.icons();
    } else render(r.data);
    Site.scrollTo(out, -120);
  } catch (err) {
    if (err.status === 404) render({ status: 'not_found' });
    else Site.alert(form, err.status === 429 ? ' Too many attempts — please wait a minute.' : ' Please try again in a moment.');
  } finally { delete form.dataset.busy; Site.busy(btn, false); }
});

/* ── design preview (?preview=status) ── */
const pv = new URLSearchParams(location.search).get('preview');
if (pv) {
  const y = n => new Date(Date.now() + n * 365 * 864e5).toISOString().slice(0, 10), base = { vehicle: { model: 'Matic S1 (sample)', vin: 'SAMPLE0000000001', reg_no: 'WB 00 XX 0000', dealer: 'Sample dealer' } };
  const S = {
    active: { ...base, status: 'active', purchase_date: y(-.5), warranty_start: y(-.5), warranty_end: y(.5), extended: { status: 'eligible', window_ends: y(.1) },
      components: [{ name: 'Motor', status: 'active', ends: y(1.5) }, { name: 'Controller', status: 'active', ends: y(1.5) }, { name: 'Chassis', status: 'active', ends: y(1.5) }, { name: 'Lithium battery', status: 'active', ends: y(2.5) }, { name: 'Charger', status: 'active', ends: y(.5) }] },
    expired: { ...base, status: 'expired', purchase_date: y(-4), warranty_start: y(-4), warranty_end: y(-2), extended: { status: 'none' },
      components: [{ name: 'Motor', status: 'expired', ends: y(-2) }, { name: 'Lithium battery', status: 'expired', ends: y(-1) }] },
    pending: { ...base, status: 'pending', purchase_date: y(0), warranty_start: null, warranty_end: null, extended: { status: 'none' }, components: [{ name: 'All components', status: 'pending', ends: null }] },
    not_registered: { status: 'not_registered' }, not_found: { status: 'not_found' }
  };
  if (S[pv]) { render(S[pv], true); out.insertAdjacentHTML('beforeend', `<p class="mono" style="margin-top:12px">Preview: ${Object.keys(S).map(k => `<a href="?preview=${k}#check" style="color:var(--flame);margin-right:10px">${k}</a>`).join('')}</p>`); }
}
})();
