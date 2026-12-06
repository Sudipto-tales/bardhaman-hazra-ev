/* warranty-registration.html — conditional battery fields, dealer "other", purchase-day notice, success summary. */
(() => {
const { $, $$, esc } = Site;
const batt = $('#battType'), volt = $('#voltFld'), extras = $$('.batt');
batt.addEventListener('change', () => { const v = batt.value; volt.hidden = v !== 'graphene'; extras.forEach(x => x.hidden = !(v === 'lithium' || v === 'graphene')); });
const dealer = $('#dealerSel'), other = $('#dealerOther');
dealer.appendChild(dealer.querySelector('option[value="other"]'));     // keep "not listed" last
dealer.addEventListener('change', () => { other.hidden = dealer.value !== 'other'; });
const pd = $('#pDate'), note = $('#dateNote'), today = new Date(Date.now() + 330 * 60000).toISOString().slice(0, 10); // IST date
pd.max = today;
pd.addEventListener('change', () => { note.hidden = !pd.value || pd.value === today || pd.value > today;
  note.innerHTML = `<div class="note note--info"><i data-lucide="info"></i><div><b>Not registering on the purchase day?</b>Standard warranty is reviewed by our team; the free extended year needs same-day registration. You can still submit.</div></div>`; Site.icons(); });
const form = $('#regForm');
form.onDone = (r, fd) => {
  const m = HZ.MODELS.find(x => x.id === fd.get('model'));
  const rows = [['Reference', r.data && r.data.reference ? esc(r.data.reference) : 'Issued after verification'], ['Name', esc(fd.get('name'))], ['Model', esc(m ? m.name : 'Other')],
    ['Chassis / VIN', esc(String(fd.get('vin')).toUpperCase())], ['Purchase date', Site.fmtDate(fd.get('purchase_date'))], ['Status', '<span class="badge badge--pend">Pending verification</span>']];
  $('#regSummary').innerHTML = rows.map(([k, v]) => `<dt>${k}</dt><dd>${v}</dd>`).join('');
};
Site.faq($('#faqList'), [
  ['Is warranty registration free?', 'Yes. Registration is free. Only the optional <a href="extended-warranty.html" style="color:var(--flame)">extended warranty</a> plans are paid.'],
  ['Why must I register on the purchase day?', 'Company policy requires registration on the day of purchase to activate warranty and unlock the free extended year.'],
  ['My invoice file is too large.', 'Take a clear photo at a lower resolution or save it as a compressed PDF under 500 KB. Your dealer can also register for you.'],
  ['I did not get the OTP.', 'Check the number, wait a minute and tap Resend. If it still does not arrive, call +91 98290 16542.'],
  ['Can my dealer register for me?', 'Yes — your dealer can complete the registration at delivery using the same details.']
]);
})();
