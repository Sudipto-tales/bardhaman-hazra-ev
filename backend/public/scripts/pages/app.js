/* app-download-page.html (Hazra staff app) — stage parallax, sticky screen swap, device fan, QR, APK link. */
(() => {
  const { $, $$, reduce, clamp } = Site;
  const PAGE = 'https://hazraelectricalbike.com/app-download-page.html';

  /* APK button: the download link (APK_URL) is shared by the office. Put it in href and set data-href to make it live. */
  const stores = $$('.ap-hero .ap-store');
  $$('.ap-stores:empty').forEach(w => stores.forEach(s => w.appendChild(s.cloneNode(true))));
  document.addEventListener('click', e => { const a = e.target.closest('[data-soon]'); if (!a || a.dataset.href) return;
    e.preventDefault(); Site.toast('Ask your office or manager for the APK download link.'); });

  /* hero: phone + chips follow the pointer */
  const stage = $('#apStage'), ph = $('.mk--hero'), chips = $$('.ap-chip');
  if (!reduce && matchMedia('(hover:hover) and (pointer:fine)').matches) $('.ap-hero').addEventListener('pointermove', e => {
    const x = e.clientX / innerWidth - .5, y = e.clientY / innerHeight - .5;
    ph.style.setProperty('--ty', (-14 + x * 22) + 'deg'); ph.style.setProperty('--tx', (6 - y * 14) + 'deg');
    chips.forEach((c, i) => { const k = (i + 1) * 14; c.style.setProperty('--px', x * k + 'px'); c.style.setProperty('--py', y * k + 'px'); });
  });

  /* sticky scroller: the feature in the middle of the viewport picks the screen */
  const scr = $$('.mk--sticky .mk__scr'), its = $$('.af__it'), dots = $$('.af__dots i');
  const show = n => { scr.forEach((s, i) => s.classList.toggle('on', i === n)); its.forEach((s, i) => s.classList.toggle('on', i === n)); dots.forEach((d, i) => d.classList.toggle('on', i === n)); };
  show(0);
  const io = new IntersectionObserver(es => es.forEach(e => e.isIntersecting && show(+e.target.dataset.s)), { rootMargin: '-45% 0px -45% 0px' });
  its.forEach(i => io.observe(i));

  /* fan: spreads as the section crosses the viewport */
  const fan = $('#apFan');
  const tick = () => { const r = fan.getBoundingClientRect(); fan.style.setProperty('--f', reduce ? 1 : clamp((innerHeight - r.top) / (innerHeight * .9)).toFixed(3)); };
  addEventListener('scroll', tick, { passive: true }); tick();

  /* QR — encodes this page's public URL */
  $('#apQr').src = 'https://api.qrserver.com/v1/create-qr-code/?size=440x440&margin=0&color=15110e&data=' + encodeURIComponent(PAGE);

  Site.faq($('#faqList'), [
    ['Who can use this app?', 'Only Hazra field employees. Your office creates your account and gives you an ID and password. Customers and scooter owners do not need this app.'],
    ['Why is it not on Google Play?', 'For now the app is shared as an APK file. Open the link from your office, download it and allow your phone to install it. When a new version is needed, the app tells you and opens the download link.'],
    ['Does it track me all the time?', 'No. Location is recorded only while you are on duty, from Start duty to End duty, and tracking stops at midnight. A notification shows while it is on. Off duty, nothing is recorded.'],
    ['What if I have no internet?', 'Keep working. Check-ins, visit reports, photos and your route are saved on the phone and uploaded on their own when you have signal again.'],
    ['The app stopped tracking on its own.', 'Some phones (Xiaomi, Oppo, Vivo, Realme, Samsung) close apps to save battery. Turn off battery saver for the app and allow autostart. After a restart, tap the notification to resume.'],
    ['Who sees my data, and for how long?', 'Your managers see your attendance, route, stops and visit reports. Location history is kept for 90 days. Read the full <a href="privacy.html">privacy notice</a>.']
  ]);
})();
