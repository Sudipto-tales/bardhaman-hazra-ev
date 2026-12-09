/* contest.html — contest data, status tabs, live countdown, entry select, confetti on success.
   Status is computed from dates (IST). Swap CONTESTS for GET /api/contests when the backend exists. */
(() => {
  const { $, $$, esc, reduce } = Site;
  const CONTESTS = [
    { id: 'winter-reels', title: 'Winter Reels Challenge', start: '2026-12-01', end: '2027-01-15', icon: 'film', tag: '#HazraWinterRide', prize: 'A new Hazra electric scooter', blurb: 'Best reel of your winter ride — fog, festive lights or the morning commute.', featured: true },
    { id: 'city-stories', title: 'My City on Electric', start: '2026-11-20', end: '2026-12-31', icon: 'building-2', tag: '#ElectricCity', prize: 'Accessories kit + 1 year service', blurb: 'Show us your city’s best ride route in one photo carousel.' },
    { id: 'green-commute', title: 'Green Commute 21', start: '2027-01-20', end: '2027-02-15', icon: 'leaf', tag: '#GreenCommute21', prize: 'Vouchers for the top 10 commuters', blurb: 'Ride to work for 21 days and share your savings story.' },
    { id: 'holi-ride', title: 'Colours Ride Photo Contest', start: '2027-03-01', end: '2027-03-20', icon: 'palette', tag: '#HazraColours', prize: 'Smart helmet + merch', blurb: 'One photo, all the colours — you and your Hazra.' },
    { id: 'festive-lights', title: 'Festival of Lights Ride', start: '2026-10-15', end: '2026-11-10', icon: 'sparkles', tag: '#HazraDiwali', prize: 'Winners announced', blurb: 'Thousands of glowing night rides. Thank you, riders!' },
    { id: 'monsoon-ready', title: 'Monsoon Ready Reels', start: '2026-07-01', end: '2026-08-15', icon: 'cloud-rain', tag: '#MonsoonReady', prize: 'Winners announced', blurb: 'Safe monsoon riding tips from our community.' }
  ];
  const ist = (d, end) => new Date(`${d}T${end ? '23:59:59' : '00:00:00'}+05:30`);
  const now = Date.now();
  CONTESTS.forEach(c => { c.s = ist(c.start); c.e = ist(c.end, true); c.st = now < c.s ? 'soon' : now > c.e ? 'past' : 'live'; });
  const fmt = d => Site.fmtDate(d, { day: 'numeric', month: 'short', year: 'numeric' });
  const days = c => Math.ceil(((c.st === 'soon' ? c.s : c.e) - now) / 864e5);

  /* tabs + cards */
  const list = $('#ctList');
  $$('[data-n]').forEach(e => e.textContent = CONTESTS.filter(c => c.st === e.dataset.n).length);
  const render = st => {
    const rows = CONTESTS.filter(c => c.st === st);
    list.innerHTML = rows.length ? rows.map((c, i) => `<article class="card card--hov ct-card" style="--i:${i};--c:${st === 'past' ? 'var(--ink-2)' : ['var(--flame)', 'var(--violet)', 'var(--blue)', 'var(--magenta)'][i % 4]}">
      <div class="ct-card__top"><span class="card__ico"><i data-lucide="${c.icon}"></i></span><span class="tag ${st === 'live' ? 'tag--flame' : st === 'soon' ? 'tag--ink' : ''}">${st === 'live' ? `${days(c)} days left` : st === 'soon' ? `Opens in ${days(c)} days` : 'Closed'}</span></div>
      <h3>${esc(c.title)}</h3><p>${esc(c.blurb)}</p>
      <div class="ct-card__meta"><span><i data-lucide="calendar"></i>${fmt(c.s)} – ${fmt(c.e)}</span><span><i data-lucide="hash"></i>${esc(c.tag.slice(1))}</span></div>
      <div class="ct-card__prize"><i data-lucide="${st === 'past' ? 'award' : 'gift'}"></i>${esc(c.prize)}</div>
      ${st === 'live' ? `<a href="#enter" data-pick="${c.id}">Enter this contest <i data-lucide="arrow-right"></i></a>` : st === 'soon' ? `<a href="#" data-remind="${c.id}">Remind me on WhatsApp <i data-lucide="bell"></i></a>` : ''}
    </article>`).join('') : '<p class="ct-empty">Nothing here right now — check the other tabs.</p>';
    Site.icons();
  };
  $$('#ctTabs .chip').forEach(b => b.addEventListener('click', () => {
    $$('#ctTabs .chip').forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b); }); render(b.dataset.st); }));
  const first = ['live', 'soon', 'past'].find(s => CONTESTS.some(c => c.st === s));
  $(`#ctTabs [data-st="${first}"]`).click();
  list.addEventListener('click', e => {
    const p = e.target.closest('[data-pick]'), r = e.target.closest('[data-remind]');
    if (p) { const s = $('#ctSel'); s.value = p.dataset.pick; s.dispatchEvent(new Event('change', { bubbles: true })); }
    if (r) { e.preventDefault(); const c = CONTESTS.find(x => x.id === r.dataset.remind);
      open(`https://wa.me/919829016542?text=${encodeURIComponent(`Hi Hazra, please remind me when "${c.title}" opens.`)}`, '_blank', 'noopener'); }
  });

  /* entry select: open contests only */
  $('#ctSel').insertAdjacentHTML('beforeend', CONTESTS.filter(c => c.st === 'live').map(c => `<option value="${c.id}">${esc(c.title)} · closes ${fmt(c.e)}</option>`).join(''));

  /* featured countdown */
  const F = CONTESTS.find(c => c.featured), units = { d: 864e5, h: 36e5, m: 6e4, s: 1e3 }, cells = $$('#ctClock [data-u]');
  $('#ctFeatDates').textContent = `${fmt(F.s)} – ${fmt(F.e)}`;
  const tick = () => { let left = (F.st === 'soon' ? F.s : F.e) - Date.now();
    if (F.st === 'past' || left <= 0) { $('#ctFeatState').textContent = 'Closed · winners soon'; left = 0; }
    else if (F.st === 'soon') $('#ctFeatState').textContent = 'Opens soon';
    cells.forEach(b => { const u = b.dataset.u, v = Math.floor(left / units[u]); left -= v * units[u];
      const t = String(v).padStart(2, '0'); if (b.textContent !== t) { b.textContent = t; if (!reduce) { b.classList.remove('flip'); void b.offsetWidth; b.classList.add('flip'); } } }); };
  tick(); setInterval(tick, 1000);

  /* confetti on a successful entry */
  const cv = $('#ctConfetti');
  const confetti = () => { if (reduce) return; const x = cv.getContext('2d'), dpr = devicePixelRatio || 1;
    cv.width = innerWidth * dpr; cv.height = innerHeight * dpr; x.scale(dpr, dpr);
    const C = ['#7b2ff7', '#a41fbf', '#f0532b', '#f7941d', '#12a5e0', '#fbbc04'];
    const P = Array.from({ length: 160 }, () => ({ x: innerWidth / 2, y: innerHeight * .55, vx: (Math.random() - .5) * 16, vy: -Math.random() * 16 - 6,
      s: Math.random() * 8 + 4, r: Math.random() * 6, vr: (Math.random() - .5) * .3, c: C[Math.random() * C.length | 0] }));
    let f = 0; const step = () => { x.clearRect(0, 0, innerWidth, innerHeight);
      P.forEach(p => { p.vy += .45; p.vx *= .99; p.x += p.vx; p.y += p.vy; p.r += p.vr;
        x.save(); x.translate(p.x, p.y); x.rotate(p.r); x.fillStyle = p.c; x.fillRect(-p.s / 2, -p.s / 4, p.s, p.s / 2); x.restore(); });
      if (++f < 180) requestAnimationFrame(step); else x.clearRect(0, 0, innerWidth, innerHeight); };
    step(); };
  $('#ctForm').onDone = () => setTimeout(confetti, 250);

  Site.faq($('#faqList'), [
    ['Who can participate?', 'Any Indian resident aged 18 or above. You do not need to own a Hazra to enter most contests — check each contest card.'],
    ['How are winners chosen?', 'A Hazra jury scores entries on creativity, storytelling and safe riding. Likes and views are not the deciding factor.'],
    ['When are winners announced?', 'Within 15 days of a contest closing, on our Instagram and YouTube. Winners are also contacted by phone — we never ask for payment to release a prize.'],
    ['Can I submit more than one entry?', 'One entry per person per contest. If you submit twice, we review the latest one.'],
    ['What disqualifies an entry?', 'Riding without a helmet, stunts, unsafe or illegal riding, copied content, or a post that is deleted or made private before results.'],
    ['Can Hazra use my reel?', 'By entering you allow Hazra to repost your entry on its channels with credit to you. We will ask before using it in paid advertising.']
  ]);
})();
