/* our-story.html — hero reveal + scroll zoom, sticky chapters, lineup facts (from data.js), final CTA zoom. */
(() => {
const { $, $$, clamp, reduce } = Site;
const hero = $('#shero'), fin = $('#final'), its = $$('.chap__it'), imgs = $$('.chap__media img');
const ms = HZ.MODELS, speeds = ms.map(m => m.top);
$('#kpis').innerHTML = [[ms.length, 'Models in the line-up'], [`${Math.min(...speeds)}–${Math.max(...speeds)}`, 'Top speeds, km/h'], [Math.max(...ms.map(m => m.range)), 'Best claimed range, km'], ['3 YRS', 'Lithium battery warranty']]
  .map(([b, s]) => `<div><b>${b}</b><span>${s}</span></div>`).join('');
const chIO = new IntersectionObserver(es => es.forEach(e => { if (!e.isIntersecting) return; const i = its.indexOf(e.target);
  its.forEach((x, k) => x.classList.toggle('on', k === i)); imgs.forEach((x, k) => x.classList.toggle('on', k === i)); }), { rootMargin: '-45% 0px -45% 0px' });
its.forEach(x => chIO.observe(x));
function tick() {
  const vh = innerHeight, r = hero.getBoundingClientRect();
  if (!reduce && r.bottom > 0) hero.style.setProperty('--sy', clamp(-r.top / vh).toFixed(3));
  const f = fin.getBoundingClientRect();
  if (f.top < vh && f.bottom > 0) { const p = reduce || innerWidth <= 800 ? 1 : clamp(-f.top / (fin.offsetHeight - vh) * 1.4); fin.style.setProperty('--p', p.toFixed(3)); fin.classList.toggle('on', p > .35 || innerWidth <= 800); }
}
addEventListener('scroll', () => requestAnimationFrame(tick), { passive: true }); tick();
if (reduce) $$('video[autoplay]').forEach(v => { v.removeAttribute('autoplay'); v.pause(); });
})();
