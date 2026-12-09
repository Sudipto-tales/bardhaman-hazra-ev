/* extended-warranty.html — plan picker (from HZ.WARRANTY.plans), prefill from plan buttons, FAQ. */
(() => {
const { $, $$ } = Site, P = HZ.WARRANTY.plans, inr = n => '₹' + n.toLocaleString('en-IN');
const q = new URLSearchParams(location.search).get('plan');
$('#planOpts').innerHTML = P.map((p, i) => `<label class="ocard"><input type="radio" name="plan" value="${p.id}" required ${(q ? q === p.id : i === 0) ? 'checked' : ''}>
  <span class="ocard__b"><span class="mono">${p.name}</span><b style="font:400 var(--fs-d-s)/1 var(--display)">${inr(p.price)}</b><span class="muted" style="font-size:var(--fs-sm)">+${p.years} year${p.years > 1 ? 's' : ''} · chassis, motor, controller</span></span></label>`).join('');
$$('[data-plan]').forEach(a => a.addEventListener('click', () => { const r = $(`#planOpts input[value="${a.dataset.plan}"]`); if (r) r.checked = true; }));
$('#ewForm').onDone = (r, fd) => { const p = P.find(x => x.id === fd.get('plan'));
  $('#ewDoneMsg').textContent = `${p.name} plan (+${p.years} yr, ${inr(p.price)}) requested. We'll verify your vehicle and send a secure payment link by SMS and email. Your plan activates once payment is confirmed.`; };
Site.faq($('#faqList'), [
  ['Is extended warranty the same as the free extended year?', 'No. The free extended year (up to 1 year) comes with free registration on the purchase day. The paid extended warranty is an optional add-on on top of that.'],
  ['Which parts does paid extended warranty cover?', 'Chassis, motor and controller only. Batteries, chargers and tyres are covered by their standard warranty.'],
  ['When can I buy it?', 'Within 3 months of activating your free warranty. Later applications are not accepted.'],
  ['How do I pay?', 'After we verify your vehicle, we send a secure payment link by SMS and email. Cover activates once payment is confirmed.'],
  ['Can I transfer extended warranty if I sell the scooter?', 'Please contact support with both owners\' details — transfers are handled as per the prevailing policy.']
]);
})();
