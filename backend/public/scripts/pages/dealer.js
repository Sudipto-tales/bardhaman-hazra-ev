/* become-a-dealer.html — tilt cards, scroll road, format pre-select, form progress, FAQ. */
(() => {
  const { $, $$, reduce, clamp } = Site;
  $$('[data-hz-models]').forEach(b => b.textContent = (window.HZ && HZ.MODELS ? HZ.MODELS.length : 0) || '—');

  /* marquee: duplicate the row once so the -50% loop is seamless */
  const row = $('.dl-band__row'); if (row && !reduce) row.innerHTML += row.innerHTML.replace(/<b>/g, '<b aria-hidden="true">').replace('<span>', '<span aria-hidden="true">');

  /* 3D tilt + light that follows the pointer */
  if (!reduce && matchMedia('(hover:hover) and (pointer:fine)').matches) $$('[data-tilt]').forEach(c => {
    c.addEventListener('pointermove', e => { const r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      c.style.setProperty('--ry', (x - .5) * 10 + 'deg'); c.style.setProperty('--rx', (.5 - y) * 8 + 'deg');
      c.style.setProperty('--mx', x * 100 + '%'); c.style.setProperty('--my', y * 100 + '%'); });
    c.addEventListener('pointerleave', () => { c.style.setProperty('--rx', '0deg'); c.style.setProperty('--ry', '0deg'); });
  });

  /* road: progress follows the section through the viewport */
  const road = $('#road'), stops = $$('#road .road__stops li');
  const tick = () => { if (!road) return; const r = road.getBoundingClientRect(), vh = innerHeight;
    const p = reduce ? 1 : clamp((vh * .78 - r.top) / (r.height + vh * .2));
    road.style.setProperty('--p', p.toFixed(3));
    stops.forEach((li, i) => li.classList.toggle('on', p >= i / stops.length + .02 || p >= .99)); };
  addEventListener('scroll', tick, { passive: true }); addEventListener('resize', tick); tick();

  /* states */
  const ST = ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Andaman and Nicobar Islands','Chandigarh','Dadra and Nagar Haveli and Daman and Diu','Delhi','Jammu and Kashmir','Ladakh','Lakshadweep','Puducherry'];
  $('#dlState').insertAdjacentHTML('beforeend', ST.map(s => `<option>${s}</option>`).join(''));

  /* "Apply for this" pre-selects the format */
  $$('[data-fmt]').forEach(a => a.addEventListener('click', () => { const s = $('#dlFormat'); s.value = a.dataset.fmt; s.dispatchEvent(new Event('change', { bubbles: true })); }));

  /* completion bar */
  const form = $('#dealerForm'), bar = $('#dlProg');
  const prog = () => { const req = $$('[required]', form), names = [...new Set(req.map(e => e.name))];
    const done = names.filter(n => { const els = req.filter(e => e.name === n); return els.some(e => e.type === 'radio' || e.type === 'checkbox' ? e.checked : e.value.trim()); }).length;
    bar.style.width = (done / names.length * 100) + '%'; };
  form.addEventListener('input', prog); form.addEventListener('change', prog);

  Site.faq($('#faqList'), [
    ['Do I need prior automobile experience?', 'It helps, but it is not required. We look for commitment, a good location and local market knowledge — product and sales training is provided.'],
    ['How much investment is needed?', 'It depends on the format and city. A sub-dealer starts lower than a full showroom. We share a clear breakdown — stock, branding, tools — on the discovery call.'],
    ['Is there a fee to apply?', 'No. Sending an enquiry and the discovery call are free. Any commercial terms are shared in writing before an agreement.'],
    ['How long does it take to open?', 'Typically a few weeks from agreement, depending on site readiness, branding and the first stock delivery.'],
    ['Will I get an exclusive territory?', 'Dealer showrooms get a defined territory. Sub-dealers are mapped to a main dealer so the network grows without overlap.'],
    ['Who handles warranty and service?', 'Showrooms and service points handle service with our parts and technical support. Sub-dealers route service through their main dealer.']
  ]);
})();
