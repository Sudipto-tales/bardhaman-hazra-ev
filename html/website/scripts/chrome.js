/* chrome.js — behaviour for the shared nav/footer partials (partials/*.html).
   Loaded on every page, before the page's own script:
   · the navbar: theme switch, burger menu, Service / Company dropdowns, sliding highlight,
     hide-the-current-page link, solid / hide-on-scroll (no page script touches the nav)
   · footer newsletter form
   · window.Hazra.send() — the one place forms talk to the backend.
     Set window.HAZRA_API_BASE = 'https://api.example.com' (before this file) to go live.
     Without it the site runs in PROTOTYPE mode: requests are not sent and the UI says so. */
(() => {
  const Hazra = window.Hazra = window.Hazra || {};
  Hazra.base = window.HAZRA_API_BASE || '';
  Hazra.live = !!Hazra.base;
  /* POST body (FormData or plain object) to base + path. Resolves { ok, data, prototype }. Throws on HTTP error. */
  Hazra.send = async (path, body, { method = 'POST' } = {}) => {
    if (!Hazra.live) { await new Promise(r => setTimeout(r, 700)); return { ok: true, prototype: true, data: null }; }
    const isFD = body instanceof FormData;
    const r = await fetch(Hazra.base + path, {
      method, headers: { Accept: 'application/json', ...(isFD || !body ? {} : { 'Content-Type': 'application/json' }) },
      body: method === 'GET' ? undefined : (isFD ? body : JSON.stringify(body || {}))
    });
    const data = await r.json().catch(() => ({}));
    if (!r.ok) { const e = new Error(data.message || `Request failed (${r.status})`); e.status = r.status; e.data = data; throw e; }
    return { ok: true, prototype: false, data };
  };
  Hazra.get = async path => {
    if (!Hazra.live) return { ok: false, prototype: true, data: null };
    const r = await fetch(Hazra.base + path, { headers: { Accept: 'application/json' } });
    const data = await r.json().catch(() => ({}));
    if (!r.ok) { const e = new Error(data.message || `Request failed (${r.status})`); e.status = r.status; e.data = data; throw e; }
    return { ok: true, prototype: false, data };
  };

  /* ══ NAVBAR — the only place the nav is driven (styles: styles/components/nav.css) ══ */
  const root = document.documentElement;
  const nav = document.getElementById('nav'), links = document.getElementById('links'), burger = document.getElementById('burger');
  const desk = matchMedia('(min-width:1201px)'), hover = matchMedia('(hover:hover)');

  /* ── theme switch ── */
  const tgl = document.getElementById('theme');
  if (tgl) {
    const dark = () => (root.dataset.theme || (matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light')) === 'dark';
    const sync = () => tgl.setAttribute('aria-checked', dark()); sync();
    tgl.addEventListener('click', () => { const t = dark() ? 'light' : 'dark'; root.dataset.theme = t; sync(); try { localStorage.setItem('theme', t); } catch (e) {} });
  }

  /* ── dropdowns: hover + click on desktop, accordion in the mobile menu, full keyboard support ── */
  const groups = [...document.querySelectorAll('.ndd')];
  const set = (g, o) => { g.classList.toggle('open', o); g.querySelector('.ndd__btn').setAttribute('aria-expanded', o); };
  groups.forEach(g => {
    const b = g.querySelector('.ndd__btn'), items = () => [...g.querySelectorAll('.ndd__menu a:not([hidden])')];
    let t;
    b.addEventListener('click', e => { e.stopPropagation(); const o = !g.classList.contains('open');
      if (desk.matches) groups.forEach(x => x !== g && set(x, false)); set(g, o); });
    g.addEventListener('mouseenter', () => { if (desk.matches && hover.matches) { clearTimeout(t); groups.forEach(x => set(x, x === g)); } });
    g.addEventListener('mouseleave', () => { if (desk.matches && hover.matches) t = setTimeout(() => set(g, false), 200); });
    g.addEventListener('focusout', e => { if (desk.matches && !g.contains(e.relatedTarget)) set(g, false); });
    g.addEventListener('keydown', e => {
      const l = items(), i = l.indexOf(document.activeElement);
      if (e.key === 'Escape' && g.classList.contains('open')) { set(g, false); b.focus(); e.stopPropagation(); }
      else if (e.key === 'ArrowDown') { e.preventDefault(); set(g, true); (l[i + 1] || l[0]).focus(); }
      else if (e.key === 'ArrowUp' && i > -1) { e.preventDefault(); (l[i - 1] || b).focus(); }
    });
  });
  document.addEventListener('click', e => { if (desk.matches && !e.target.closest('.ndd')) groups.forEach(g => set(g, false)); });

  /* ── current page: its own link is hidden (tools/stamp-chrome.py stamps `hidden`; this re-checks).
       A sub-page (ev-details → Scooters, blog-single → Blog) marks its parent link with a dot instead. ── */
  const here = (location.pathname.split('/').pop() || 'index.html').toLowerCase();
  const alias = { 'news-single.html': 'news.html', 'blog-single.html': 'blog.html', 'warranty-free.html': 'warranty-registration.html',
    'warranty-paid.html': 'extended-warranty.html', 'nja-7.html': 'models.html', 'ev-details.html': 'models.html', 'products.html': 'models.html' };
  const parent = alias[here];
  if (nav) nav.querySelectorAll('#links a, .nav__end a').forEach(a => {
    const h = (a.getAttribute('href') || '').toLowerCase();
    if (h.includes('#')) return;
    if (h === here) { a.hidden = true; a.setAttribute('aria-hidden', 'true'); return; }
    if (h === parent && !a.classList.contains('links__more') && !a.closest('.nav__end')) { a.classList.add('on'); a.setAttribute('aria-current', 'page'); }
  });
  groups.forEach(g => { if (g.querySelector('.ndd__menu a[hidden], .ndd__menu a.on')) g.classList.add('on'); });
  const syncGroups = () => groups.forEach(g => set(g, !desk.matches && g.classList.contains('on')));
  syncGroups();

  if (nav && links && burger) {
    /* ── mobile menu ── */
    links.setAttribute('data-lenis-prevent', '');
    const setMenu = o => { links.classList.toggle('open', o); nav.classList.toggle('menu', o); root.classList.toggle('menu-open', o);
      burger.setAttribute('aria-expanded', o); burger.setAttribute('aria-label', o ? 'Close menu' : 'Menu'); if (o) nav.classList.remove('hide'); };
    burger.addEventListener('click', e => { e.stopPropagation(); setMenu(!links.classList.contains('open')); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && links.classList.contains('open')) { setMenu(false); burger.focus(); } });
    document.addEventListener('click', e => { if (links.classList.contains('open') && !e.target.closest('#nav')) setMenu(false); });
    links.addEventListener('click', e => { if (e.target.closest('a')) setMenu(false); });
    desk.addEventListener('change', () => { setMenu(false); syncGroups(); place(); });

    /* ── sliding highlight: follows the pointer / focus, rests on the parent link or the section in view ── */
    const tops = [...links.querySelectorAll(':scope > a:not(.links__more), :scope > .ndd > .ndd__btn')];
    let section = null;
    const restEl = () => section || links.querySelector(':scope > a.on') || links.querySelector(':scope > .ndd.on > .ndd__btn');
    const xOf = a => { let x = 0; for (let el = a; el && el !== links; el = el.offsetParent) x += el.offsetLeft; return x; };
    const moveBlob = a => {
      if (!desk.matches || (a && (a.hidden || !a.offsetWidth))) a = null;
      tops.forEach(l => l.classList.toggle('lit', l === a));
      if (!a) { links.classList.remove('has-blob'); return; }
      links.style.setProperty('--bx', xOf(a) + 'px'); links.style.setProperty('--bw', a.offsetWidth + 'px'); links.classList.add('has-blob');
    };
    /* first placement jumps into position, later moves spring */
    const blob = document.getElementById('linksBlob');
    const place = () => { if (blob) { blob.style.transition = 'none'; moveBlob(restEl()); blob.offsetWidth; blob.style.transition = ''; } };
    tops.forEach(a => { a.addEventListener('mouseenter', () => moveBlob(a)); a.addEventListener('focus', () => moveBlob(a)); });
    links.addEventListener('mouseleave', () => moveBlob(restEl()));
    links.addEventListener('focusout', e => { if (!links.contains(e.relatedTarget)) moveBlob(restEl()); });
    place(); addEventListener('load', place); addEventListener('resize', place);

    /* ── picking a page: the link takes the selected colour first, then the browser goes there
         (where tools/stamp-chrome.py has hidden that link). Modified / new-tab clicks are left alone. ── */
    links.addEventListener('click', e => {
      const a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || a.target === '_blank') return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin || (url.pathname === location.pathname && url.hash)) return;
      e.preventDefault(); e.stopPropagation();
      links.querySelectorAll('.picked').forEach(l => l.classList.remove('picked'));
      a.classList.add('picked');
      const top = a.closest('.ndd') ? a.closest('.ndd').querySelector('.ndd__btn') : (tops.includes(a) ? a : null);
      if (top) { section = top; moveBlob(top); }
      setTimeout(() => { location.href = a.href; }, 220);
    }, true);
    addEventListener('pageshow', e => { if (e.persisted) { links.querySelectorAll('.picked').forEach(l => l.classList.remove('picked')); section = null; place(); } });
    if (document.fonts) document.fonts.ready.then(place);

    /* in-page links (none in the nav today — it links pages only): light up while their section is in view */
    const hashLinks = tops.filter(a => (a.getAttribute('href') || '').startsWith('#'));
    if (hashLinks.length && 'IntersectionObserver' in window) {
      const spy = new IntersectionObserver(es => es.forEach(en => {
        const a = hashLinks.find(l => l.getAttribute('href') === '#' + en.target.id); if (!a) return;
        a.classList.toggle('on', en.isIntersecting);
        if (en.isIntersecting) section = a; else if (section === a) section = null;
        if (!links.matches(':hover')) moveBlob(restEl());
      }), { rootMargin: '-45% 0px -50% 0px' });
      hashLinks.forEach(a => { const t = document.getElementById(a.getAttribute('href').slice(1)); if (t) spy.observe(t); });
    }

    /* ── scroll: glass gets solid after 40px; scrolling down past 400px tucks the bar away, scrolling up brings it back ── */
    let lastY = scrollY, ticking = false;
    const frame = () => {
      ticking = false;
      const y = scrollY, busy = nav.classList.contains('menu') || groups.some(g => g.classList.contains('open'));
      nav.classList.toggle('solid', y > 40);
      if (y <= 400 || busy || y < lastY - 4) nav.classList.remove('hide');
      else if (y > lastY + 4) nav.classList.add('hide');
      lastY = y;
    };
    addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }, { passive: true });
    frame();
  }

  /* ── lead popup: once per browser session, never on pages that are already a form ── */
  const LEAD = 'hz-lead', skip = ['become-a-dealer.html', 'career.html', 'test-ride.html', 'contact.html'];
  let seen = true; try { seen = !!sessionStorage.getItem(LEAD); } catch (e) {}
  if (!seen && !skip.includes(here) && window.HTMLDialogElement && !/[?&]nolead\b/.test(location.search)) {
    const ico = n => `<i data-lucide="${n}"></i>`;
    const d = document.createElement('dialog');
    d.className = 'lead'; d.setAttribute('aria-labelledby', 'leadT'); d.setAttribute('data-lenis-prevent', '');
    d.innerHTML = `<div class="lead__box">
      <button class="lead__x" type="button" aria-label="Close" data-x>${ico('x')}</button>
      <div class="lead__art" aria-hidden="true"><div><div class="lead__k">Team online now</div>
        <div class="lead__t">Ride <em>electric.</em><br>Pay less.</div></div>
        <div class="lead__pic"><img class="light" src="assets/dynamo-hero.webp" alt=""><img class="dark" src="assets/dynamo-hero-night.webp" alt=""></div>
        <ul class="lead__perks"><li>Free test ride</li><li>Easy EMI</li><li>City-wise price</li></ul></div>
      <form class="lead__f" novalidate>
        <h2 id="leadT">Get the best on-road price</h2>
        <p>Tell us where you ride — a Hazra advisor calls you back, usually within a few hours.</p>
        <div class="lead__g">
          <label class="lead__fld"><span>Name</span><input name="name" autocomplete="name" required><em class="lead__err"></em></label>
          <label class="lead__fld"><span>Mobile</span><input name="mobile" type="tel" inputmode="numeric" maxlength="13" autocomplete="tel" required><em class="lead__err"></em></label>
          <label class="lead__fld full"><span>City</span><input name="city" autocomplete="address-level2" required><em class="lead__err"></em></label>
        </div>
        <div class="lead__fld full" role="radiogroup" aria-label="I'm interested in"><span>I'm interested in</span><div class="lead__pills">
          ${[['buy', 'Buying a scooter'], ['test_ride', 'Test ride'], ['dealership', 'Dealership'], ['service', 'Service']].map(([v, t], i) =>
            `<label><input type="radio" name="interest" value="${v}"${i ? '' : ' checked'}><span>${t}</span></label>`).join('')}</div></div>
        <label class="lead__cb"><input type="checkbox" name="consent" required> I agree to be contacted by Hazra about my enquiry.</label>
        <button class="lead__go" type="submit">Request a callback ${ico('arrow-right')}</button>
        <p class="lead__alt">Prefer chat? <a href="https://wa.me/919829016542" target="_blank" rel="noopener">WhatsApp us</a> · <a href="#" data-x>Maybe later</a></p>
      </form></div>`;
    const f = d.querySelector('form'), back = document.activeElement;
    const close = () => { if (!d.open || d.classList.contains('out')) return; d.classList.add('out');
      setTimeout(() => { d.close(); d.remove(); document.documentElement.classList.remove('lead-open'); window.lenis && lenis.start(); back && back.focus && back.focus({ preventScroll: true }); }, 340); };
    d.addEventListener('cancel', e => { e.preventDefault(); close(); });
    d.addEventListener('click', e => { if (e.target === d || e.target.closest('[data-x]')) { e.preventDefault(); close(); } });
    const RX = { name: [/^[\p{L} .'-]{2,60}$/u, 'Enter your name (letters only).'], mobile: [/^[6-9]\d{9}$/, 'Enter a valid 10-digit mobile number.'], city: [/^[\p{L} .'-]{2,60}$/u, 'Enter your city.'] };
    const chk = el => { const r = RX[el.name], v = el.name === 'mobile' ? el.value.replace(/^(\+?91)?[\s-]*/, '').replace(/\D/g, '') : el.value.trim();
      const err = !v ? 'This field is required.' : r && !r[0].test(v) ? r[1] : '';
      const w = el.closest('.lead__fld'); w.classList.toggle('bad', !!err); w.querySelector('.lead__err').textContent = err; el.setAttribute('aria-invalid', !!err); return !err; };
    f.addEventListener('focusout', e => { if (e.target.matches('input:not([type=radio]):not([type=checkbox])') && e.target.value) chk(e.target); });
    f.addEventListener('submit', async e => {
      e.preventDefault(); if (f.dataset.busy) return;
      const bad = [...f.querySelectorAll('.lead__g input')].filter(el => !chk(el)), cb = f.consent;
      cb.closest('.lead__cb').classList.toggle('bad', !cb.checked);
      if (bad.length) return bad[0].focus(); if (!cb.checked) return cb.focus();
      const btn = f.querySelector('.lead__go'); f.dataset.busy = '1'; btn.disabled = true; btn.firstChild.textContent = 'Sending… ';
      const fd = new FormData(f); fd.set('mobile', fd.get('mobile').replace(/\D/g, '').slice(-10)); fd.append('page', here); fd.append('source', 'popup');
      try { const r = await Hazra.send('/api/leads', fd);
        f.innerHTML = `<div class="lead__ok" role="status"><b>${ico('check')}</b><h2 id="leadT">Thanks, ${fd.get('name').split(' ')[0].replace(/[<>&"]/g, '')}!</h2>
          <p>An advisor from ${fd.get('city').replace(/[<>&"]/g, '')} will call you soon. Meanwhile, explore our scooters.</p>
          ${r.prototype ? '<p class="lead__dev">Prototype mode — nothing was sent. Connect POST /api/leads (see API-INTEGRATION.md).</p>' : ''}
          <a class="lead__go" href="models.html">See all scooters ${ico('arrow-right')}</a><a class="lead__alt" href="#" data-x>Close</a></div>`;
        window.lucide && lucide.createIcons();
      } catch (err) { btn.disabled = false; delete f.dataset.busy; btn.firstChild.textContent = 'Try again ';
        f.querySelector('.lead__alt').innerHTML = err.status === 429 ? 'Too many attempts — please wait a minute.' : 'Could not send. Call <a href="tel:+919829016542">+91 98290 16542</a>.'; }
    });
    const open = () => { if (document.querySelector('dialog[open]')) return;
      if (document.documentElement.classList.contains('intro-on')) return setTimeout(open, 1500);
      try { sessionStorage.setItem(LEAD, '1'); } catch (e) {}
      document.body.appendChild(d); window.lucide && lucide.createIcons(); d.showModal(); document.documentElement.classList.add('lead-open'); window.lenis && lenis.stop();
      removeEventListener('scroll', onScroll); clearTimeout(timer); };
    const timer = setTimeout(open, 7000), onScroll = () => { if (scrollY > innerHeight * 1.2) open(); };
    addEventListener('scroll', onScroll, { passive: true });
  }

  /* ── newsletter (footer + any [data-nl] form) ── */
  const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  document.querySelectorAll('form[data-nl]').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault();
    const i = f.querySelector('input[type=email]'), out = f.parentElement.querySelector('output, .msg'), btn = f.querySelector('button');
    if (!EMAIL.test(i.value.trim())) { out.textContent = 'Enter a valid email address.'; i.setAttribute('aria-invalid', 'true'); i.focus(); return; }
    if (f.dataset.busy) return; f.dataset.busy = '1'; btn.disabled = true; i.removeAttribute('aria-invalid'); out.textContent = 'Subscribing…';
    try {
      const r = await Hazra.send('/api/newsletter', { email: i.value.trim(), source: here });
      out.textContent = r.prototype ? 'Thanks! (Prototype — not sent yet: POST /api/newsletter is not connected.)' : 'Thanks — you\'re subscribed.';
      f.reset();
    } catch (err) { out.textContent = err.status === 422 ? 'That email looks invalid.' : 'Could not subscribe right now. Please try again.'; }
    finally { delete f.dataset.busy; btn.disabled = false; }
  }));
})();
