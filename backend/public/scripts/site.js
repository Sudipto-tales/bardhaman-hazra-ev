/* site.js — shared behaviour for pages built on styles/site.css.
   Chrome: Lenis smooth scroll, progress bar, cursor, footer wordmark (the navbar itself lives in chrome.js).
   Motion: [data-anim] reveals, [data-lines] headline reveal, [data-par] parallax, [data-fill] outline fill,
   .tline progress, [data-words] statement reveal, .wbars duration bars, .hgal horizontal gallery.
   UI: FAQ accordion, toast, and the form engine (form[data-form]). Everything respects reduced motion. */
(() => {
const $ = (s, c = document) => c.querySelector(s), $$ = (s, c = document) => [...c.querySelectorAll(s)];
const reduce = matchMedia('(prefers-reduced-motion:reduce)').matches;
const fine = matchMedia('(hover:hover) and (pointer:fine)').matches;
const clamp = (v, a = 0, b = 1) => Math.min(Math.max(v, a), b);
const root = document.documentElement;
const Site = window.Site = { $, $$, reduce, clamp };

/* ── icons (re-run after dynamic renders via Site.icons()) ── */
Site.icons = () => { if (window.lucide) lucide.createIcons(); };

/* ── smooth scroll ── */
let lenis = null;
if (!reduce && typeof Lenis !== 'undefined') { lenis = window.lenis = new Lenis({ lerp: .1, smoothWheel: true }); (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(performance.now()); }
Site.scrollTo = (t, off = -90) => { const el = typeof t === 'string' ? $(t) : t; if (!el) return;
  lenis ? lenis.scrollTo(el, { offset: off }) : scrollTo({ top: el.getBoundingClientRect().top + scrollY + off, behavior: reduce ? 'auto' : 'smooth' }); };
document.addEventListener('click', e => { const a = e.target.closest('a[href^="#"]'); if (!a || a.getAttribute('href').length < 2) return;
  const t = document.getElementById(a.getAttribute('href').slice(1)); if (!t) return; e.preventDefault(); Site.scrollTo(t);
  history.replaceState(null, '', a.getAttribute('href')); });
if (location.hash) addEventListener('load', () => { const t = document.getElementById(location.hash.slice(1)); if (t) setTimeout(() => Site.scrollTo(t), 60); });

/* ── footer wordmark ── */
const mark = $('#mark'); if (mark) mark.innerHTML = [...mark.textContent].map(c => `<span>${c}</span>`).join('');

/* ── reveals ── */
/* clip / iris / rise targets start with zero visible area, so the observer would never see them:
   watch their parent instead and reveal every such child when it scrolls in (same as the homepage). */
const proxy = new Map(), direct = new Set();
const io = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting) return;
  [...(proxy.get(e.target) || []), ...(direct.has(e.target) ? [e.target] : [])].forEach(t => t.classList.add('in'));
  proxy.delete(e.target); direct.delete(e.target); io.unobserve(e.target); }),
  { threshold: .12, rootMargin: '0px 0px -6% 0px' });
const watch = el => {
  if (!/clip|iris|rise/.test(el.dataset.anim || '')) { direct.add(el); return io.observe(el); }
  const p = el.parentElement; proxy.set(p, [...(proxy.get(p) || []), el]); io.observe(p);
};
Site.reveal = (c = document) => $$('[data-anim]:not(.in),[data-lines]:not(.in),.wbars:not(.in)', c).forEach(el => reduce ? el.classList.add('in') : watch(el));
Site.reveal();

/* ── statement word reveal: <p class="stmt" data-words>…</p>, *word* = italic serif ── */
$$('[data-words]').forEach(el => { el.innerHTML = el.textContent.trim().split(/\s+/).map(w => w.startsWith('*') ? `<span class="w it">${w.replace(/\*/g, '')}</span>` : `<span class="w">${w}</span>`).join(' '); });
const wordEls = $$('[data-words]');

/* ── FAQ accordion (markup: .faq__item > button.faq__q + .faq__a > div > p) ── */
document.addEventListener('click', e => { const b = e.target.closest('.faq__q'); if (!b) return;
  const list = b.closest('[data-faq]') || document, open = b.getAttribute('aria-expanded') === 'true';
  $$('.faq__q', list).forEach(x => x.setAttribute('aria-expanded', 'false')); b.setAttribute('aria-expanded', String(!open)); });
Site.faq = (el, items) => { el.setAttribute('data-faq', ''); el.innerHTML = items.map(([q, a], i) =>
  `<div class="faq__item" data-anim="up" style="--d:${Math.min(i, 6) * .05}s"><button class="faq__q" type="button" aria-expanded="${i === 0}"><span>${q}</span><i aria-hidden="true"></i></button><div class="faq__a" role="region"><div><p>${a}</p></div></div></div>`).join(''); Site.reveal(el); };

/* ── toast ── */
let toastEl;
Site.toast = msg => { if (!toastEl) { toastEl = document.createElement('div'); toastEl.className = 'toast'; toastEl.setAttribute('role', 'status'); document.body.appendChild(toastEl); }
  toastEl.textContent = msg; toastEl.classList.add('on'); clearTimeout(toastEl._t); toastEl._t = setTimeout(() => toastEl.classList.remove('on'), 3200); };

/* ── cursor ── */
const cur = $('#cur'), ring = $('#curRing');
if (fine && !reduce && cur && ring) {
  let mx = -100, my = -100, rx = mx, ry = my;
  addEventListener('mousemove', e => { mx = e.clientX; my = e.clientY; cur.style.transform = `translate(${mx - 4}px,${my - 4}px)`; });
  document.addEventListener('mouseover', e => { const c = e.target.closest('[data-cursor]'), a = e.target.closest('a,button,input,select,textarea,label');
    const label = c && c.dataset.cursor; ring.classList.toggle('big', !!label); ring.textContent = label || ''; ring.classList.toggle('hov', !label && !!a); });
  (function loop() { rx += (mx - rx) * .16; ry += (my - ry) * .16; ring.style.transform = `translate(${rx}px,${ry}px) translate(-50%,-50%)`; requestAnimationFrame(loop); })();
} else { cur && cur.remove(); ring && ring.remove(); }

/* ── scroll-driven: progress bar, parallax, outline fill, timelines, words, h-gallery ── */
const sbar = $('#sbar'), fills = $$('[data-fill]'), tlines = $$('.tline'), hgals = $$('.hgal');
let ticking = false;
function frame() {
  ticking = false;
  const y = scrollY, vh = innerHeight, docH = root.scrollHeight - vh;
  if (sbar) sbar.style.setProperty('--sp', docH > 0 ? y / docH : 0);
  if (reduce) return;
  $$('[data-par]').forEach(el => { const r = el.parentElement.getBoundingClientRect(); if (r.bottom < 0 || r.top > vh) return;
    const p = (r.top + r.height / 2 - vh / 2) / vh; el.style.transform = `translate3d(0,${(-p * (parseFloat(el.dataset.par) || 8)).toFixed(2)}%,0)`; });
  fills.forEach(el => { const r = el.getBoundingClientRect(); el.style.setProperty('--f', clamp((vh - r.top) / (vh * .7)) * 100 + '%'); });
  tlines.forEach(t => { const r = t.getBoundingClientRect(), p = clamp((vh * .62 - r.top) / r.height); t.style.setProperty('--p', p.toFixed(3));
    $$(':scope > li', t).forEach(li => li.classList.toggle('on', li.getBoundingClientRect().top < vh * .62)); });
  wordEls.forEach(el => { const r = el.getBoundingClientRect(), ws = el.querySelectorAll('.w'), p = clamp((vh * .85 - r.top) / (r.height + vh * .35));
    const n = Math.round(p * ws.length); ws.forEach((w, i) => w.classList.toggle('on', i < n)); });
  hgals.forEach(g => { if (innerWidth <= 800) return; const r = g.getBoundingClientRect(), tr = g.querySelector('.hgal__track');
    const p = clamp(-r.top / (g.offsetHeight - vh)), max = tr.scrollWidth - innerWidth; tr.style.setProperty('--hx', (-p * Math.max(max, 0)).toFixed(1) + 'px'); });
}
const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(frame); } };
addEventListener('scroll', onScroll, { passive: true }); addEventListener('resize', onScroll); frame();
if (reduce) { wordEls.forEach(el => el.querySelectorAll('.w').forEach(w => w.classList.add('on'))); tlines.forEach(t => { t.style.setProperty('--p', 1); $$(':scope > li', t).forEach(li => li.classList.add('on')); }); }

/* ══════════ FORM ENGINE ══════════
   <form data-form="/api/endpoint" data-done="#okPanel" novalidate>
     <label class="fld"><span>Name <em>*</em></span><input name="name" required></label>
   Validators: required · type=email · data-v="mobile|pin|vin|regno|past|name" · data-max (KB, file inputs) · accept
   States: loading (button aria-busy), success (form hidden, data-done panel shown), error (alert note), duplicate-submit guard. */
const RX = {
  mobile: [/^[6-9]\d{9}$/, 'Enter a valid 10-digit Indian mobile number.'],
  pin: [/^[1-9]\d{5}$/, 'Enter a valid 6-digit PIN code.'],
  vin: [/^[A-HJ-NPR-Z0-9]{6,17}$/i, 'Use 6–17 letters/numbers as printed on the frame (no I, O or Q).'],
  regno: [/^([A-Z]{2}\s?\d{1,2}\s?[A-Z]{0,3}\s?\d{1,4}|\d{2}\s?BH\s?\d{4}\s?[A-Z]{1,2})$/i, 'Enter a registration number like WB 02 AB 1234.'],
  name: [/^[\p{L} .'-]{2,60}$/u, 'Enter your full name (letters only).'],
  email: [/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/, 'Enter a valid email address.'],
  otp: [/^\d{4,6}$/, 'Enter the code we sent to your mobile.'],
  url: [/^https?:\/\/[^\s.]+\.[^\s]{2,}$/i, 'Paste the full link, starting with https://'],
  handle: [/^@?[A-Za-z0-9._]{2,30}$/, 'Enter a valid handle, like @hazra.rider.']
};
Site.RX = RX;
const fldOf = el => el.closest('.fld') || el.closest('.cb') || el.closest('.opts') || el.parentElement;
function msgEl(f) { let m = f.querySelector('.err-msg'); if (!m) { m = document.createElement('span'); m.className = 'err-msg'; m.setAttribute('aria-live', 'polite'); f.appendChild(m); } return m; }
Site.check = el => {
  if (el.disabled || el.closest('[hidden]')) return '';
  const v = el.type === 'file' ? '' : (el.value || '').trim();
  let err = '';
  if (el.type === 'checkbox') { if (el.required && !el.checked) err = el.dataset.msg || 'Please tick this box to continue.'; }
  else if (el.type === 'radio') { const g = $$(`input[name="${el.name}"]`, el.form); if (el.required && !g.some(r => r.checked)) err = el.dataset.msg || 'Please choose an option.'; }
  else if (el.type === 'file') { const f = el.files[0];
    if (el.required && !f) err = 'Please attach the file.';
    else if (f && el.dataset.max && f.size > +el.dataset.max * 1024) err = `File is too large — max ${+el.dataset.max >= 1024 ? (+el.dataset.max / 1024) + ' MB' : el.dataset.max + ' KB'}.`;
    else if (f && el.accept && !el.accept.split(',').some(a => { a = a.trim().toLowerCase(); return a.startsWith('.') ? f.name.toLowerCase().endsWith(a) : f.type === a || (a.endsWith('/*') && f.type.startsWith(a.slice(0, -1))); })) err = 'That file type is not accepted.'; }
  else if (el.required && !v) err = el.dataset.msg || 'This field is required.';
  else if (v) {
    const k = el.dataset.v || (el.type === 'email' ? 'email' : '');
    if (k === 'past') { if (new Date(v) > new Date()) err = 'Date cannot be in the future.'; }
    else if (RX[k] && !RX[k][0].test(k === 'mobile' ? v.replace(/^(\+?91)?[\s-]*/, '').replace(/\D/g, '') : v)) err = RX[k][1];
    else if (el.minLength > 0 && v.length < el.minLength) err = `Please write at least ${el.minLength} characters.`;
  }
  const f = fldOf(el); f.classList.toggle('bad', !!err); el.setAttribute('aria-invalid', err ? 'true' : 'false');
  const m = msgEl(f); m.textContent = err; if (!m.id) m.id = 'e' + Math.random().toString(36).slice(2, 8);
  el.setAttribute('aria-describedby', m.id);
  return err;
};
Site.validate = scope => { let first = null;
  $$('input,select,textarea', scope).forEach(el => { if (el.type === 'radio' && $$(`input[name="${el.name}"]`, scope)[0] !== el) return; if (Site.check(el) && !first) first = el; });
  if (first) { first.focus({ preventScroll: true }); Site.scrollTo(fldOf(first), -140); } return !first; };
document.addEventListener('blur', e => { const el = e.target; if (el.matches && el.matches('form[data-form] :is(input,select,textarea)') && el.type !== 'radio' && (el.value || el.closest('.bad'))) Site.check(el); }, true);
document.addEventListener('change', e => { const el = e.target;
  if (el.matches && el.matches('form[data-form] :is(input,select,textarea)')) { if (el.closest('.bad') || el.type === 'checkbox' || el.type === 'radio') Site.check(el); }
  if (el.type === 'file') { const box = el.closest('.file'); if (box) { const b = box.querySelector('b'); b.dataset.t = b.dataset.t || b.textContent; b.textContent = el.files[0] ? el.files[0].name : b.dataset.t; } } });

Site.busy = (btn, on) => { if (!btn) return; btn.setAttribute('aria-busy', on ? 'true' : 'false'); btn.disabled = on;
  if (on && !btn.querySelector('.spin')) btn.insertAdjacentHTML('beforeend', '<span class="spin" aria-hidden="true"></span>'); };
Site.alert = (form, msg) => { let n = form.querySelector(':scope > .note--err'); if (!msg) { n && n.remove(); return; }
  if (!n) { n = document.createElement('div'); n.className = 'note note--err'; n.setAttribute('role', 'alert'); form.prepend(n); }
  n.innerHTML = `<i data-lucide="alert-triangle"></i><div><b>We couldn't send this.</b>${msg}</div>`; Site.icons(); };
Site.protoNote = path => `<p class="note note--dev" style="text-align:left"><i data-lucide="plug-zap"></i><span>Prototype mode — nothing was sent. Connect <b style="display:inline">${path}</b> (see API-INTEGRATION.md).</span></p>`;

$$('form[data-form]').forEach(form => form.addEventListener('submit', async e => {
  e.preventDefault();
  if (form.dataset.busy) return;                                  // duplicate-submission guard
  Site.alert(form, '');
  if (!Site.validate(form)) return;
  if (form.onBeforeSend && form.onBeforeSend() === false) return;
  const btn = form.querySelector('[type=submit]'), path = form.dataset.form;
  form.dataset.busy = '1'; Site.busy(btn, true);
  try {
    const fd = new FormData(form); fd.append('page', location.pathname.split('/').pop());
    const r = await Hazra.send(path, fd);
    const done = form.dataset.done && $(form.dataset.done);
    if (form.onDone) form.onDone(r, fd);
    if (done) { form.hidden = true; done.hidden = false;
      const slot = done.querySelector('[data-proto]'); if (slot) slot.innerHTML = r.prototype ? Site.protoNote(path) : '';
      Site.icons(); done.setAttribute('tabindex', '-1'); done.focus({ preventScroll: true }); Site.scrollTo(done, -140); }
    else Site.toast(r.prototype ? 'Prototype: not sent — endpoint not connected.' : 'Sent. Thank you!');
  } catch (err) {
    Site.alert(form, err.status === 422 && err.data && err.data.errors ? ' Please check: ' + Object.keys(err.data.errors).join(', ') + '.'
      : err.status === 429 ? ' Too many attempts — please wait a minute and try again.' : ' Please check your connection and try again, or call +91 98290 16542.');
  } finally { delete form.dataset.busy; Site.busy(btn, false); }
}));
/* "send another" buttons inside done panels */
document.addEventListener('click', e => { const b = e.target.closest('[data-reset]'); if (!b) return;
  const form = $(b.dataset.reset); if (!form) return; form.reset(); form.hidden = false; b.closest('[hidden], .done, [data-done-panel]').hidden = true;
  $$('.bad', form).forEach(x => x.classList.remove('bad')); $$('.file b', form).forEach(x => { if (x.dataset.t) x.textContent = x.dataset.t; }); Site.scrollTo(form, -140); });

/* ── OTP widget: <div data-otp="mobileInputId" data-otp-path="/api/otp"> … ── */
$$('[data-otp]').forEach(w => {
  const mob = document.getElementById(w.dataset.otp), send = $('[data-otp-send]', w), code = $('[data-otp-code]', w), ok = $('.otp-ok', w), note = $('[data-otp-note]', w);
  const path = w.dataset.otpPath || '/api/otp';
  w.verified = false;
  send.addEventListener('click', async () => {
    if (Site.check(mob)) { mob.focus(); return; }
    Site.busy(send, true);
    try {
      const r = await Hazra.send(path + '/send', { mobile: mob.value.trim() });
      if (r.prototype) { note.textContent = 'OTP service is not connected in this prototype — verification will be required once POST ' + path + '/send is live.'; note.hidden = false; }
      else { code.closest('.fld').hidden = false; code.focus(); note.textContent = 'Code sent to ' + mob.value.trim() + '.'; note.hidden = false; send.textContent = 'Resend'; }
    } catch (err) { note.textContent = 'Could not send the code. Please try again.'; note.hidden = false; }
    finally { Site.busy(send, false); }
  });
  const vbtn = $('[data-otp-verify]', w);
  if (vbtn) vbtn.addEventListener('click', async () => {
    if (Site.check(code)) return; Site.busy(vbtn, true);
    try { await Hazra.send(path + '/verify', { mobile: mob.value.trim(), code: code.value.trim() }); w.verified = true; ok.classList.add('on'); code.closest('.fld').hidden = true; note.hidden = true; }
    catch (err) { const f = fldOf(code); f.classList.add('bad'); msgEl(f).textContent = 'That code is not right or has expired.'; }
    finally { Site.busy(vbtn, false); }
  });
  mob.addEventListener('input', () => { w.verified = false; ok.classList.remove('on'); });
});
/* forms with an OTP widget need it verified — only when the backend is live */
Site.otpOk = form => { const w = $('[data-otp]', form); if (!w || !Hazra.live || w.verified) return true;
  const f = fldOf(document.getElementById(w.dataset.otp)); f.classList.add('bad'); msgEl(f).textContent = 'Please verify your mobile number with the OTP.'; Site.scrollTo(f, -140); return false; };
$$('form[data-form]').forEach(f => { if ($('[data-otp]', f)) f.onBeforeSend = () => Site.otpOk(f); });

/* table of contents from h2[id] inside an article; highlights the section in view */
Site.toc = (article, nav) => { const hs = $$('h2[id]', article); if (!hs.length) return false;
  nav.insertAdjacentHTML('beforeend', hs.map(h => `<a href="#${h.id}">${Site.esc(h.textContent.replace(/\s*draft$/i, ''))}</a>`).join(''));
  const links = $$('a', nav), spy = new IntersectionObserver(es => es.forEach(en => { if (!en.isIntersecting) return;
    links.forEach(a => a.classList.toggle('on', a.getAttribute('href') === '#' + en.target.id)); }), { rootMargin: '-20% 0px -70% 0px' });
  hs.forEach(h => spy.observe(h)); return true; };

/* small helpers for page scripts */
Site.esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
Site.fmtDate = (d, o = { day: '2-digit', month: 'short', year: 'numeric' }) => new Date(d).toLocaleDateString('en-IN', { timeZone: 'Asia/Kolkata', ...o });
Site.km = (a, b) => { const R = 6371, t = x => x * Math.PI / 180, dl = t(b.lat - a.lat), dn = t(b.lng - a.lng);
  const h = Math.sin(dl / 2) ** 2 + Math.cos(t(a.lat)) * Math.cos(t(b.lat)) * Math.sin(dn / 2) ** 2; return 2 * R * Math.asin(Math.sqrt(h)); };
/* fill shared selects from data.js: <select data-models> / <select data-centres="service|showroom"> */
if (window.HZ) {
  $$('select[data-models]').forEach(s => s.insertAdjacentHTML('beforeend', HZ.MODELS.map(m => `<option value="${m.id}">${Site.esc(m.name)}</option>`).join('') + '<option value="other">Other / older model</option>'));
  $$('select[data-centres]').forEach(s => { const t = s.dataset.centres; s.insertAdjacentHTML('beforeend', HZ.SHOWROOMS.filter(x => !t || t === 'service' || x.type === t)
    .map(x => `<option value="${x.id}">${Site.esc(x.city + ' — ' + x.name)}</option>`).join('')); });
}
document.addEventListener('DOMContentLoaded', Site.icons); Site.icons();
root.classList.add('ready');
})();
