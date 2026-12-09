/* contact.html — department prefill (?dept=), location switcher for the Google Maps iframe, quick-help FAQ. */
(() => {
const { $, $$, esc } = Site;
const d = new URLSearchParams(location.search).get('dept'); if (d && $(`#dept option[value="${d}"]`)) $('#dept').value = d;
const LOC = {
  hq: { tag: 'Head office', title: 'Map: Hazra head office, Bardhaman', q: 'Ghordourchati More, Below LIC Division Office, Bardhaman, West Bengal 713103', dir: 'https://maps.app.goo.gl/c5sXVm5k3UXsruF26', id: 'hq' },
  ghz: { tag: 'Flagship showroom', title: 'Map: Hazra flagship showroom, Ghaziabad', q: '28.6731,77.3533', dir: 'https://www.google.com/maps/dir/?api=1&destination=28.6731,77.3533', id: 'ghz' }
};
function setLoc(k) {
  const L = LOC[k], s = HZ.SHOWROOMS.find(x => x.id === L.id);
  $('#mapFrame').src = `https://www.google.com/maps?q=${encodeURIComponent(L.q)}&z=16&output=embed`; $('#mapFrame').title = L.title;
  $('#mapTag').lastChild.textContent = L.tag; $('#mapDir').href = $('#locDir').href = L.dir;
  $('#locAddr').textContent = s.address;
  $('#locHours').innerHTML = s.schedule ? `<table class="tbl" style="font-size:var(--fs-body-s)"><tbody><tr><td>Monday – Saturday</td><td data-l="Hours">${s.schedule[1].join(' – ')}</td></tr><tr><td>Sunday</td><td data-l="Hours">${s.schedule[0].join(' – ')}</td></tr></tbody></table>`
    : `<p style="font-size:var(--fs-body-s)">Please call <a href="tel:+919829016542" style="color:var(--flame)">+91 98290 16542</a> to confirm opening hours.</p>`;
  $$('#locTabs .chip').forEach(c => { const on = c.dataset.loc === k; c.classList.toggle('on', on); c.setAttribute('aria-selected', on); });
}
$('#locTabs').addEventListener('click', e => { const b = e.target.closest('[data-loc]'); if (b) setLoc(b.dataset.loc); });
setLoc('hq');
Site.faq($('#faqList'), [
  ['I want to book a test ride.', 'Use the <a href="test-ride.html" style="color:var(--flame)">test ride booking</a> — pick a showroom, model and time in about two minutes.'],
  ['My scooter needs repair.', 'Raise a <a href="service-support.html#request" style="color:var(--flame)">service request</a> or find the nearest centre by PIN code.'],
  ['How do I register my warranty?', 'Online on the day of purchase: <a href="warranty-registration.html" style="color:var(--flame)">warranty registration</a>.'],
  ['I want to open a dealership.', 'Start with <a href="become-a-dealer.html" style="color:var(--flame)">Become a dealer</a> to see requirements and apply.']
]);
})();
