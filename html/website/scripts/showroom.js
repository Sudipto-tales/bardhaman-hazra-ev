/* showroom.html — scroll-scrubbed walkthrough hero (GSAP ScrollTrigger drives
   video.currentTime), area gallery + lightbox, opening hours, lazy map,
   closing CTA. Shared chrome (Lenis, nav, theme, cursor) behaves as on index.html. */
(() => {
const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
const root = document.documentElement;
const reduce = matchMedia('(prefers-reduced-motion:reduce)').matches;
const fine = matchMedia('(hover:hover) and (pointer:fine)').matches;
const conn = navigator.connection || {};
const saveData = !!conn.saveData || /(^|-)2g$/.test(conn.effectiveType || '');
const lowMem = (navigator.deviceMemory || 8) <= 2;
const hasGsap = !!(window.gsap && window.ScrollTrigger);
if (hasGsap) gsap.registerPlugin(ScrollTrigger);

/* ───────── SHARED CHROME (same behaviour as index.html) ───────── */
let lenis = null;
if (!reduce && typeof Lenis !== 'undefined') {
  lenis = new Lenis({ lerp: .1, smoothWheel: true });
  if (hasGsap) { lenis.on('scroll', ScrollTrigger.update); gsap.ticker.add(t => lenis.raf(t * 1000)); gsap.ticker.lagSmoothing(0); }
  else (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(performance.now());
}
const scrollToEl = t => lenis ? lenis.scrollTo(t, { offset: -10 }) : t.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' });
document.addEventListener('click', e => { const a = e.target.closest('a[href^="#"]'); if (!a || a.getAttribute('href').length < 2) return;
  const t = document.querySelector(a.getAttribute('href')); if (!t) return; e.preventDefault(); scrollToEl(t); });

const mark = $('#mark'); if (mark) mark.innerHTML = [...mark.textContent].map(c => `<span>${c}</span>`).join('');

/* reveal: [data-anim] verbs + clip-path image reveals */
const io = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting) return; e.target.classList.add('in'); io.unobserve(e.target); }), { threshold: .12, rootMargin: '0px 0px -6% 0px' });
$$('[data-anim],[data-reveal]').forEach(el => io.observe(el));

/* cursor */
if (fine && !reduce) {
  const cur = $('#cur'), ring = $('#curRing'); let mx = -100, my = -100, rx = mx, ry = my;
  addEventListener('mousemove', e => { mx = e.clientX; my = e.clientY; cur.style.transform = `translate(${mx - 4}px,${my - 4}px)`; });
  document.addEventListener('mouseover', e => { const c = e.target.closest('[data-cursor]'), a = e.target.closest('a,button,input,select');
    const label = c ? c.dataset.cursor : '';
    ring.classList.toggle('big', !!label); ring.textContent = label; ring.classList.toggle('hov', !label && !!a); });
  (function loop() { rx += (mx - rx) * .16; ry += (my - ry) * .16; ring.style.transform = `translate(${rx}px,${ry}px) translate(-50%,-50%)`; requestAnimationFrame(loop); })();
}

/* scroll: progress bar, nav hide/solid */
function onScroll() {
  const y = scrollY, docH = root.scrollHeight - innerHeight;
  $('#sbar').style.setProperty('--sp', docH > 0 ? y / docH : 0);
}
addEventListener('scroll', onScroll, { passive: true });

/* ══════════════════════════════════════════════════════════
   HERO — scroll-scrubbed walkthrough
   · ScrollTrigger maps the hero's scroll progress (0→1) to a target time.
   · One rAF loop eases the shown time toward the target and only issues a
     seek when the previous one has finished (no seek pile-ups), then stops
     itself once settled — nothing runs while the page is idle.
   · The page starts on the poster + metadata-only video, then pulls the whole
     file into memory (blob) and swaps it in on a hidden <video> once it can
     show the current frame, so seeks never wait on the network.
   · Lite mode (reduced motion, data saver, ≤2 GB RAM, no GSAP, video error):
     a one-screen hero with the poster, no scrubbing.
   ══════════════════════════════════════════════════════════ */
const Hero = (() => {
  const sec = $('#top'), stick = sec.querySelector('.sh__stick'), frame = $('#shFrame'), tcEl = $('#shTc');
  const rail = $$('#shRail i'), chaps = $$('.sh__chap');
  const narrow = matchMedia('(max-width:900px)').matches || matchMedia('(pointer:coarse)').matches;
  const src = narrow || saveData ? sec.dataset.srcSm : sec.dataset.src;
  let vid = $('#shVid'), duration = 0, target = 0, shown = 0, raf = 0, progress = 0, lite = false, blobUrl = null, mm = null, aborter = null;

  const fmt = t => { t = Math.max(0, t); return String(Math.floor(t / 60)).padStart(2, '0') + ':' + String(Math.floor(t % 60)).padStart(2, '0'); };

  function tick() {
    raf = 0;
    if (!duration || lite) return;
    shown += (target - shown) * (reduce ? 1 : .22);
    if (Math.abs(target - shown) < .004) shown = target;
    const t = Math.min(shown, duration - .04);
    // a seek is only issued once the last one has landed, and only if the frame would change (24 fps)
    if (!vid.seeking && Math.abs(vid.currentTime - t) > 1 / 48) vid.currentTime = t;
    tcEl.textContent = fmt(t);
    if (shown !== target || vid.seeking) raf = requestAnimationFrame(tick);
  }
  const request = () => { if (!raf) raf = requestAnimationFrame(tick); };

  function setProgress(p) {
    progress = p; target = p * duration; request();
    const seg = 1 / rail.length;
    rail.forEach((el, i) => el.style.setProperty('--f', Math.min(Math.max((p - i * seg) / seg, 0), 1)));
    // only the chapter currently on screen is exposed to assistive tech
    const active = p < .18 ? 0 : p < .51 ? 1 : p < .77 ? 2 : 3;
    chaps.forEach((c, i) => c.setAttribute('aria-hidden', i !== active));
  }

  /* video loading */
  function onError() { if (lite) return; if (sec.dataset.srcFallback && !vid.src.endsWith(sec.dataset.srcFallback)) { vid.src = sec.dataset.srcFallback; vid.load(); } else goLite('video-error'); }
  function onMeta() {
    duration = vid.duration || 0;
    if (lite) { sec.classList.add('is-ready'); return; }
    // iOS Safari only paints seeked frames after the element has played once
    const p = vid.play(); if (p && p.then) p.then(() => { vid.pause(); request(); }).catch(() => {});
    vid.addEventListener('seeked', request);
    vid.addEventListener('loadeddata', () => sec.classList.add('is-ready'), { once: true });
    if (vid.readyState >= 2) sec.classList.add('is-ready');
    target = progress * duration; request();
    prefetch(vid.currentSrc || vid.src);
  }
  function attach(v) {
    v.addEventListener('error', onError);
    v.addEventListener('loadedmetadata', onMeta, { once: true });
  }

  async function prefetch(url) {
    if (saveData || location.protocol === 'file:' || !window.fetch || !window.ReadableStream) { vid.preload = 'auto'; sec.classList.add('is-loaded'); return; }
    try {
      aborter = new AbortController();
      const res = await fetch(url, { signal: aborter.signal });
      if (!res.ok || !res.body) throw new Error(res.status);
      const total = +res.headers.get('content-length') || 0, reader = res.body.getReader(), parts = []; let got = 0;
      for (;;) { const { done, value } = await reader.read(); if (done) break; parts.push(value); got += value.length; if (total) sec.style.setProperty('--lp', got / total); }
      blobUrl = URL.createObjectURL(new Blob(parts, { type: 'video/mp4' }));
      swapTo(blobUrl);
    } catch (e) { if (e.name !== 'AbortError') { vid.preload = 'auto'; sec.classList.add('is-loaded'); } }
  }
  // swap in the in-memory copy without a black flash: prepare a twin, seek it, then replace
  function swapTo(url) {
    const twin = vid.cloneNode(false); twin.removeAttribute('id'); twin.preload = 'auto'; twin.src = url;
    twin.addEventListener('loadeddata', () => {
      twin.addEventListener('seeked', () => {
        if (lite) return;
        twin.id = 'shVid'; vid.removeEventListener('seeked', request); vid.removeEventListener('error', onError);
        vid.replaceWith(twin); vid.removeAttribute('src'); vid.load(); vid = twin;
        vid.addEventListener('seeked', request);
        sec.classList.add('is-loaded'); request();
      }, { once: true });
      twin.currentTime = Math.min(shown, (twin.duration || duration) - .04) || 0.001;
    }, { once: true });
    twin.load();
  }

  /* scroll choreography — gsap.matchMedia reverts everything on breakpoint change */
  function build() {
    mm = gsap.matchMedia();
    // gsap.matchMedia only runs the callback when a condition matches, so `all` keeps phones in
    mm.add({ all: '(min-width:0px)', desk: '(min-width:761px) and (pointer:fine)' }, ctx => {
      const { desk } = ctx.conditions;
      ScrollTrigger.create({ trigger: sec, start: 'top top', end: 'bottom bottom', onUpdate: s => setProgress(s.progress), onRefresh: s => setProgress(s.progress),
        onToggle: s => { if (s.isActive) request(); } });

      const tl = gsap.timeline({ defaults: { ease: 'none' }, scrollTrigger: { trigger: sec, start: 'top top', end: 'bottom bottom', scrub: .6 } });
      const [c0, c1, c2, c3] = chaps;
      tl.to('.sh__cue', { '--cue': 0, duration: .05 }, 0)
        .to(c0, { autoAlpha: 0, y: -60, duration: .08 }, .07)
        .fromTo(c1, { autoAlpha: 0, y: 50 }, { autoAlpha: 1, y: 0, duration: .06 }, .23)
        .to(c1, { autoAlpha: 0, y: -50, duration: .06 }, .44)
        .fromTo(c2, { autoAlpha: 0, y: 50 }, { autoAlpha: 1, y: 0, duration: .06 }, .52)
        .to(c2, { autoAlpha: 0, y: -50, duration: .06 }, .70)
        .fromTo(c3, { autoAlpha: 0, y: 50 }, { autoAlpha: 1, y: 0, duration: .06 }, .79)
        .to(c3, { autoAlpha: 0, y: -40, duration: .05 }, .94)
        .to(frame, { '--dim': .35, duration: .12 }, .86)
        .to(stick, { '--out': 1, duration: .1 }, .9)
        .set({}, {}, 1); // pin the timeline length to 1 so positions read as progress
      if (desk) {
        // slow dolly forward through the walkthrough, then the frame settles into a card as you leave
        // --vs is inherited by both the poster and the video, so it survives the blob swap
        tl.fromTo(frame, { '--vs': 1 }, { '--vs': 1.08, duration: .86 }, 0)
          .fromTo(frame, { '--ci-x': '0%', '--ci-y': '0%', '--ci-r': '0px' }, { '--ci-x': '3%', '--ci-y': '4%', '--ci-r': '32px', duration: .12 }, .88);
      }
    });
  }

  function goLite(reason) {
    if (lite) return; lite = true; sec.dataset.lite = reason;
    sec.classList.add('is-lite', 'is-loaded');
    if (aborter) aborter.abort();
    if (mm) { mm.revert(); mm = null; }
    chaps.forEach((c, i) => c.setAttribute('aria-hidden', i !== 0));
    if (reason === 'video-error' || reason === 'reduced-motion' || reason === 'save-data') { vid.removeAttribute('src'); vid.load(); }
    else { vid.loop = true; vid.play().catch(() => {}); sec.classList.add('is-ready'); } // weak device / no GSAP: quiet ambient loop
    if (hasGsap) ScrollTrigger.refresh();
  }

  function init() {
    const why = reduce ? 'reduced-motion' : saveData ? 'save-data' : !hasGsap ? 'no-gsap' : lowMem ? 'low-memory' : '';
    attach(vid);
    if (why) { if (why === 'no-gsap' || why === 'low-memory') { vid.src = sec.dataset.srcSm; vid.preload = 'auto'; } goLite(why); return; }
    vid.src = src;
    build();
    // pause decoding work while the tab is hidden
    document.addEventListener('visibilitychange', () => { if (!document.hidden) request(); });
  }

  function destroy() {
    if (mm) { mm.revert(); mm = null; }
    if (aborter) aborter.abort();
    cancelAnimationFrame(raf); raf = 0;
    if (blobUrl) { URL.revokeObjectURL(blobUrl); blobUrl = null; }
  }
  return { init, destroy, state: () => ({ lite, duration, target, shown, src: vid.currentSrc, progress }) };
})();

/* ══════════ WELCOME — image parallax ══════════ */
function initParallax() {
  if (!hasGsap || reduce) return;
  gsap.matchMedia().add('(min-width:761px)', () => {
    $$('[data-parallax]').forEach(img => gsap.fromTo(img, { yPercent: -8 }, { yPercent: 6, ease: 'none',
      scrollTrigger: { trigger: img.parentElement, start: 'top bottom', end: 'bottom top', scrub: true } }));
  });
}

/* ══════════ EXPLORE — area gallery + lightbox ══════════ */
const Gallery = (() => {
  const tabs = $$('#xpList .xp__btn'), items = $$('#xpList .xp__item'), stage = $('#xpStage');
  const nameEl = $('#xpName'), idxEl = $('#xpIdx'), thumbs = $('#xpThumbs');
  const data = tabs.map(b => ({ src: b.dataset.src, alt: b.dataset.alt, name: b.querySelector('strong').textContent }));
  const pad = n => String(n + 1).padStart(2, '0'), N = data.length;
  let cur = 0, hoverT = 0, token = 0;
  data.forEach(d => { const i = new Image(); i.decoding = 'async'; i.src = d.src; }); // warm the cache so switches are instant

  thumbs.style.setProperty('--n', N);
  thumbs.innerHTML = data.map((d, i) => `<button type="button" tabindex="-1" data-i="${i}"${i ? '' : ' class="on"'}><img src="${d.src}" alt="" loading="lazy" decoding="async"></button>`).join('');
  const thumbBtns = $$('#xpThumbs button');

  function show(i, focus) {
    i = (i + N) % N; if (i === cur) return; cur = i; const my = ++token, d = data[i];
    tabs.forEach((b, j) => { b.setAttribute('aria-selected', j === i); b.tabIndex = j === i ? 0 : -1; items[j].classList.toggle('on', j === i); });
    thumbBtns.forEach((b, j) => b.classList.toggle('on', j === i));
    if (focus) tabs[i].focus();
    if (matchMedia('(max-width:1023px)').matches) tabs[i].scrollIntoView({ block: 'nearest', inline: 'center', behavior: reduce ? 'auto' : 'smooth' });
    nameEl.textContent = d.name; idxEl.textContent = `${pad(i)} / ${pad(N - 1)}`;
    const old = stage.querySelector('img'), img = document.createElement('img');
    img.src = d.src; img.alt = d.alt; img.decoding = 'async'; img.style.opacity = 0;
    old.after(img);
    (img.decode ? img.decode() : Promise.resolve()).catch(() => {}).then(() => {
      if (my !== token) { img.remove(); return; }
      const done = () => { stage.querySelectorAll('img').forEach(x => x !== img && x.remove()); img.id = 'xpImg'; };
      if (hasGsap && !reduce) gsap.fromTo(img, { opacity: 0, scale: 1.04 }, { opacity: 1, scale: 1, duration: .7, ease: 'power2.out', onComplete: done });
      else { img.style.opacity = 1; done(); }
    });
  }

  tabs.forEach((b, i) => {
    b.addEventListener('click', () => show(i));
    if (fine) { b.addEventListener('mouseenter', () => { clearTimeout(hoverT); hoverT = setTimeout(() => show(i), 120); }); b.addEventListener('mouseleave', () => clearTimeout(hoverT)); }
    b.addEventListener('keydown', e => {
      const k = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
      if (k) { e.preventDefault(); show(cur + k, true); }
      else if (e.key === 'Home') { e.preventDefault(); show(0, true); } else if (e.key === 'End') { e.preventDefault(); show(N - 1, true); }
    });
  });
  tabs.forEach((b, j) => b.tabIndex = j === 0 ? 0 : -1);
  thumbBtns.forEach(b => b.addEventListener('click', () => show(+b.dataset.i)));

  // swipe the stage on touch screens
  let sx = null;
  stage.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse') sx = e.clientX; });
  stage.addEventListener('pointerup', e => { if (sx === null) return; const dx = e.clientX - sx; sx = null; if (Math.abs(dx) > 40) { stage.dataset.swiped = 1; show(cur + (dx < 0 ? 1 : -1)); } });

  /* lightbox */
  const lb = $('#lb'), lbImg = $('#lbImg'), lbName = $('#lbName'), lbIdx = $('#lbIdx');
  let lbI = 0, opener = null;
  function lbShow(i) { lbI = (i + N) % N; const d = data[lbI]; lbImg.src = d.src; lbImg.alt = d.alt; lbName.textContent = d.name; lbIdx.textContent = `${pad(lbI)} / ${pad(N - 1)}`; }
  function lbOpen(i) {
    opener = document.activeElement; lbShow(i); lb.hidden = false; root.classList.add('lb-open'); if (lenis) lenis.stop();
    requestAnimationFrame(() => { lb.classList.add('open'); $('#lbClose').focus(); });
  }
  function lbClose() {
    lb.classList.remove('open'); root.classList.remove('lb-open'); if (lenis) lenis.start();
    setTimeout(() => { if (!lb.classList.contains('open')) lb.hidden = true; }, 350);
    show(lbI); if (opener) opener.focus();
  }
  stage.addEventListener('click', () => { if (stage.dataset.swiped) { delete stage.dataset.swiped; return; } lbOpen(cur); });
  $('#lbClose').onclick = lbClose; $('#lbPrev').onclick = () => lbShow(lbI - 1); $('#lbNext').onclick = () => lbShow(lbI + 1);
  lb.addEventListener('click', e => { if (e.target === lb || e.target.classList.contains('lb__fig')) lbClose(); });
  document.addEventListener('keydown', e => {
    if (lb.hidden) return;
    if (e.key === 'Escape') lbClose(); else if (e.key === 'ArrowRight') lbShow(lbI + 1); else if (e.key === 'ArrowLeft') lbShow(lbI - 1);
    else if (e.key === 'Tab') { // keep focus inside the dialog
      const f = $$('#lb button'), first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });
  let lx = null;
  lb.addEventListener('pointerdown', e => { lx = e.clientX; });
  lb.addEventListener('pointerup', e => { if (lx === null) return; const dx = e.clientX - lx; lx = null; if (Math.abs(dx) > 50) lbShow(lbI + (dx < 0 ? 1 : -1)); });
  return { show, open: lbOpen, close: lbClose };
})();

/* ══════════ VISIT — open-now status (IST) + lazy map ══════════ */
function initHours() {
  const rows = $$('#hours tr'), badge = $('#openNow');
  const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Kolkata', weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
    .formatToParts(new Date()).map(p => [p.type, p.value]));
  const day = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(parts.weekday), now = +parts.hour * 60 + +parts.minute;
  const mins = s => { const [h, m] = s.split(':'); return +h * 60 + +m; };
  let open = false, label = 'Closed now';
  rows.forEach(r => {
    if (!r.dataset.days.split(',').map(Number).includes(day)) return;
    r.classList.add('today');
    const o = mins(r.dataset.open), c = mins(r.dataset.close);
    if (now >= o && now < c) { open = true; label = `Open now · until ${r.dataset.close}`; }
    else if (now < o) label = `Closed · opens ${r.dataset.open}`;
  });
  badge.classList.toggle('is-open', open); badge.querySelector('span').textContent = label;
}
function initMap() {
  const box = $('#map'); if (!box) return;
  const load = () => {
    const f = document.createElement('iframe');
    f.title = 'Map: Hazra Electrical Bike showroom, Sahibabad, Ghaziabad'; f.loading = 'lazy'; f.referrerPolicy = 'no-referrer-when-downgrade';
    f.src = box.dataset.src; f.addEventListener('load', () => box.querySelector('.map__ph')?.remove(), { once: true });
    box.prepend(f);
  };
  const mo = new IntersectionObserver(es => { if (es[0].isIntersecting) { mo.disconnect(); load(); } }, { rootMargin: '600px 0px' });
  mo.observe(box);
}

/* ══════════ FINAL CTA — frame opens as it scrolls in ══════════ */
function initFinal() {
  const fin = $('#final');
  if (!hasGsap || reduce) { const o = new IntersectionObserver(es => { if (es[0].isIntersecting) { fin.classList.add('on'); fin.style.setProperty('--p', 1); o.disconnect(); } }, { threshold: .3 }); o.observe(fin); return; }
  ScrollTrigger.create({ trigger: fin, start: 'top bottom', end: 'top top', scrub: true,
    onUpdate: s => { fin.style.setProperty('--p', s.progress.toFixed(4)); fin.classList.toggle('on', s.progress > .55); } });
  ScrollTrigger.create({ trigger: fin, start: 'top 40%', onEnter: () => fin.classList.add('on') }); // also covers jump-links / reload mid-page
}

/* ───────── BOOT ───────── */
lucide.createIcons();
onScroll();
Hero.init();
initParallax();
initHours();
initMap();
initFinal();
requestAnimationFrame(() => root.classList.add('ready'));
addEventListener('load', () => { if (hasGsap) ScrollTrigger.refresh(); });
addEventListener('pagehide', e => { if (!e.persisted) Hero.destroy(); });

/* exposed for quick checks in the console */
window.HazraShowroom = { hero: Hero.state, gallery: Gallery, destroy: () => { Hero.destroy(); if (hasGsap) ScrollTrigger.getAll().forEach(t => t.kill()); } };
})();
