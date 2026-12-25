/* career.html — headline rotator, flip cards, filters, apply prefill.
   Step 19.5: the server injects the openings from the DB as #career-data; falls back to an empty list. */
(() => {
  const { $, $$, esc, reduce } = Site;
  const JOBS = (() => { try { return JSON.parse(document.getElementById('career-data')?.textContent || 'null')?.jobs || []; } catch (e) { return []; } })();
  const DC = { Sales: 'var(--flame)', Service: 'var(--blue)', Engineering: 'var(--violet)', Manufacturing: 'var(--magenta)', Marketing: 'var(--orange)', Support: '#16a34a' };
  const depts = [...new Set(JOBS.map(j => j.d))], cities = new Set(JOBS.map(j => j.loc.split(' ')[0]));

  /* counters */
  const K = { roles: JOBS.length, teams: depts.length, cities: cities.size };
  const io = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting) return; io.unobserve(e.target);
    const b = e.target, n = K[b.dataset.k], t0 = performance.now();
    const step = t => { const p = Math.min((t - t0) / 1200, 1); b.textContent = Math.round(n * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(step); };
    reduce ? b.textContent = n : requestAnimationFrame(step); }), { threshold: .6 });
  $$('[data-k]').forEach(b => io.observe(b));

  /* rotating word — last item duplicates the first for a seamless loop */
  const rot = $('#crRot');
  if (rot && !reduce) { const n = rot.children.length - 1; let i = 0;
    setInterval(() => { i++; rot.classList.remove('snap'); rot.style.setProperty('--w', i);
      if (i === n) setTimeout(() => { rot.classList.add('snap'); i = 0; rot.style.setProperty('--w', 0); }, 950); }, 2400); }

  /* flip cards: tap/keyboard toggles (hover handles desktop) */
  $$('.cr-flip').forEach(b => b.addEventListener('click', () => { b.classList.toggle('on'); b.setAttribute('aria-pressed', b.classList.contains('on')); }));

  /* job board */
  let dept = 'All', q = '';
  const box = $('#crJobs'), chips = $('#crDept');
  chips.innerHTML = ['All', ...depts].map(d => `<button class="chip${d === 'All' ? ' on' : ''}" type="button" aria-pressed="${d === 'All'}" data-d="${d}">${d} <em style="font-style:normal;opacity:.55;font-size:.85em">${d === 'All' ? JOBS.length : JOBS.filter(j => j.d === d).length}</em></button>`).join('');
  const render = () => {
    const s = q.toLowerCase(), rows = JOBS.filter(j => (dept === 'All' || j.d === dept) && (!s || `${j.t} ${j.d} ${j.loc}`.toLowerCase().includes(s)));
    box.innerHTML = rows.length ? rows.map((j, i) => `<article class="cr-job" style="--i:${i};--c:${DC[j.d]}">
      <button class="cr-job__h" type="button" aria-expanded="false" aria-controls="jb-${j.id}"><h3><small>${esc(j.d)}</small>${esc(j.t)}</h3>
        <span><i data-lucide="map-pin"></i>${esc(j.loc)}</span><span><i data-lucide="clock"></i>${esc(j.type)}</span><span><i data-lucide="briefcase"></i>${esc(j.exp)}</span><i data-lucide="plus"></i></button>
      <div class="cr-job__b" id="jb-${j.id}" role="region"><div><div class="cr-job__g">
        <div><h4>The role</h4><p>${esc(j.sum)}</p><a class="btn btn--flame" href="#apply" data-apply="${j.id}">Apply for this role <i data-lucide="arrow-right"></i></a></div>
        <div><h4>You will</h4><ul class="ticks">${j.do.map(x => `<li>${esc(x)}</li>`).join('')}</ul></div>
        <div><h4>You have</h4><ul class="ticks">${j.need.map(x => `<li>${esc(x)}</li>`).join('')}</ul></div>
      </div>${j.html ? `<div class="prose cr-job__more">${j.html}</div>` : ''}</div></div></article>`).join('') : '<p class="cr-none">No roles match — try another team, or send a general application below.</p>';
    Site.icons();
  };
  chips.addEventListener('click', e => { const b = e.target.closest('[data-d]'); if (!b) return; dept = b.dataset.d;
    $$('.chip', chips).forEach(c => { c.classList.toggle('on', c === b); c.setAttribute('aria-pressed', c === b); }); render(); });
  let t; $('#crQ').addEventListener('input', e => { clearTimeout(t); t = setTimeout(() => { q = e.target.value.trim(); render(); }, 160); });
  box.addEventListener('click', e => {
    const h = e.target.closest('.cr-job__h');
    if (h) { const a = h.parentElement, o = !a.classList.contains('open'); a.classList.toggle('open', o); h.setAttribute('aria-expanded', o); }
    const ap = e.target.closest('[data-apply]'); if (ap) pick(ap.dataset.apply);
  });
  render();

  /* position select + "applying for" card */
  const pos = $('#crPos');
  pos.insertAdjacentHTML('beforeend', depts.map(d => `<optgroup label="${d}">${JOBS.filter(j => j.d === d).map(j => `<option value="${j.id}">${esc(j.t)} — ${esc(j.loc)}</option>`).join('')}</optgroup>`).join('') + '<option value="general">General application</option>');
  const card = $('#crPicked');
  const show = () => { const j = JOBS.find(x => x.id === pos.value); card.hidden = !j;
    if (j) { $('#crPickedT').textContent = j.t; $('#crPickedM').textContent = `${j.d} · ${j.loc} · ${j.exp}`; card.style.animation = 'none'; void card.offsetWidth; card.style.animation = ''; } };
  const pick = id => { pos.value = id; pos.dispatchEvent(new Event('change', { bubbles: true })); };
  pos.addEventListener('change', show);

  Site.faq($('#faqList'), [
    ['Do you charge any fee to apply?', 'Never. Hazra does not charge for applications, interviews, training or joining. If anyone asks for money in our name, please report it to info@hazraev.com.'],
    ['How long until I hear back?', 'We reply to every application. Shortlisted candidates usually get a call within a week.'],
    ['Can I apply for more than one role?', 'Yes — send one application per role. If you are unsure, choose “General application” and tell us what interests you.'],
    ['Do you hire freshers?', 'Yes. Sales, support and the Graduate Engineer Trainee programme are open to freshers.'],
    ['What file format should my CV be?', 'PDF or Word, up to 2 MB.']
  ]);
})();
