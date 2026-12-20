<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="google-site-verification" content="Q4FWGLTexIVX2B-2jie8q39ECbwaq2fqtEXgayv8XW8" />
<script>
(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');
if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';
document.documentElement.setAttribute('data-theme',t);}catch(e){}})();
</script>
<title>Showroom — Hazra Electrical Bike</title>
<meta name="description" content="Walk through the Hazra Electrical Bike showroom in Ghaziabad: every electric scooter on the floor, a test-ride lane, battery bar and service bay. Plan your visit, get directions or book a free test ride.">
<link rel="icon" href="{{ asset('assets/hazraev.png') }}" type="image/png">
<link rel="canonical" href="https://hazraelectricalbike.com/showroom.html">
<meta property="og:title" content="Showroom — Hazra Electrical Bike">
<meta property="og:description" content="Step inside the Hazra showroom. Every model on the floor, test rides on the spot.">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/showroom/showroom-poster.webp">
<script type="application/ld+json">
{"@@context":"https://schema.org","@type":"MotorcycleDealer","name":"Hazra Electrical Bike — Showroom",
 "image":"https://hazraelectricalbike.com/assets/showroom/showroom-poster.webp","telephone":"+91-98290-16542","email":"info@hazraev.com",
 "address":{"@type":"PostalAddress","streetAddress":"Sahibabad Industrial Area","addressLocality":"Ghaziabad","addressRegion":"Uttar Pradesh","postalCode":"201010","addressCountry":"IN"},
 "geo":{"@type":"GeoCoordinates","latitude":28.6731,"longitude":77.3533},
 "openingHoursSpecification":[{"@type":"OpeningHoursSpecification","dayOfWeek":["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"],"opens":"10:00","closes":"20:00"},
  {"@type":"OpeningHoursSpecification","dayOfWeek":"Sunday","opens":"11:00","closes":"18:00"}]}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="preload" href="{{ asset('assets/showroom/showroom-poster.webp') }}" as="image">
<link rel="stylesheet" href="{{ asset('styles/pages/showroom.css') }}">
<link rel="stylesheet" href="{{ asset('styles/bento-glass.css') }}">
<link rel="stylesheet" href="{{ asset('styles/components/nav.css') }}">
<link rel="stylesheet" href="{{ asset('styles/components/site-chrome.css') }}">
<!-- Tailwind (Play CDN) for layout utilities only. Preflight is off so the site's own base styles stay in
     charge; colours/fonts map to the same CSS tokens. Everything that sizes the first screen is in
     showroom.css, so nothing shifts while Tailwind boots. For production, compile it to a static file. -->
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>
tailwind.config = {
  corePlugins: { preflight: false },
  theme: { extend: {
    colors: { ink: 'var(--ink)', 'ink-2': 'var(--ink-2)', paper: 'var(--paper)', 'paper-2': 'var(--paper-2)', card: 'var(--card)', flame: 'var(--flame)', rule: 'var(--rule)' },
    fontFamily: { display: 'var(--display)', serif: 'var(--serif)', sans: 'var(--sans)', mono: 'var(--mono)' },
    maxWidth: { site: 'var(--maxw)' }
  } }
};
</script>
<script src="https://unpkg.com/lucide@0.544.0/dist/umd/lucide.min.js"></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js" defer></script>
@include('site.partials.api', ['page' => 'showroom'])
<script src="{{ asset('scripts/chrome.js') }}" defer></script>
<script src="{{ asset('scripts/showroom.js') }}" defer></script>
</head>
<body>

<div class="sbar" id="sbar"></div>
<div class="cur" id="cur"></div><div class="cur-ring" id="curRing"></div>

<!-- ══════════ NAV (same as index.html; links point back to the home sections) ══════════ -->
<!-- SITE:NAV -->
@include('site.partials.nav', ['page' => 'showroom'])
<!-- /SITE:NAV -->

<main>
<!-- ══════════ HERO — scroll-scrubbed walkthrough ══════════
     The video never autoplays: scrolling forward moves it forward, scrolling
     back rewinds it. Four chapters fade in over the footage as you go.
     Video files: assets/showroom/showroom-hero(.mp4|-sm.mp4), made with
     tools/encode-showroom.sh (every-4th-frame keyframes, no audio). -->
<section class="sh" id="top" aria-label="Walk through the showroom"
  data-src="{{ asset('assets/showroom/showroom-hero.mp4') }}" data-src-sm="assets/showroom/showroom-hero-sm.mp4" data-src-fallback="assets/1.mp4">
  <div class="sh__stick">
    <div class="sh__load" aria-hidden="true"></div>
    <div class="sh__frame" id="shFrame">
      <img class="sh__poster" src="{{ asset('assets/showroom/showroom-poster.webp') }}" alt="" fetchpriority="high">
      <video id="shVid" muted playsinline preload="metadata" disablepictureinpicture disableremoteplayback aria-hidden="true" tabindex="-1"></video>
      <div class="sh__shade"></div>
      <div class="sh__dim"></div>
    </div>

    <div class="sh__chap sh__chap--intro" data-chap="0">
      <div class="wrap">
        <p class="kicker" data-rise style="--d:.15s"><b>●</b> Flagship showroom · Ghaziabad</p>
        <h1 class="sh__t">
          <span class="ln"><span style="--i:0">Step inside</span></span>
          <span class="ln"><span style="--i:1">the <span class="it">Hazra</span></span></span>
          <span class="ln"><span style="--i:2">showroom.</span></span>
        </h1>
        <p class="sh__p" data-rise style="--d:.55s">Scroll to walk the floor: every model side by side, the test-ride lane, the battery bar and the service bay. Then come and see it for real.</p>
        <div class="sh__cta" data-rise style="--d:.7s">
          <a class="btn btn--flame" href="#visit"><span>Plan your visit</span><i data-lucide="arrow-down"></i></a>
          <a class="btn btn--line" href="{{ route('site.index') }}#ride"><span>Book a test ride</span><i data-lucide="arrow-up-right"></i></a>
        </div>
      </div>
    </div>

    <div class="sh__chap sh__chap--c" data-chap="1" aria-hidden="true">
      <div class="wrap">
        <p class="kicker"><b>02 / 04</b> The floor</p>
        <h2 class="sh__t">Every model, <span class="it">on</span> the floor.</h2>
        <p class="sh__p">All ten scooters lined up side by side. Sit on them, lift the seats, check the boot and the footboard.</p>
      </div>
    </div>

    <div class="sh__chap sh__chap--r" data-chap="2" aria-hidden="true">
      <div class="wrap">
        <p class="kicker"><b>03 / 04</b> The test lane</p>
        <h2 class="sh__t">Ride it <span class="it">before</span> you decide.</h2>
        <p class="sh__p">A marked lane right outside the door. Twenty minutes, any model, no obligation.</p>
      </div>
    </div>

    <div class="sh__chap sh__chap--c" data-chap="3" aria-hidden="true">
      <div class="wrap">
        <p class="kicker"><b>04 / 04</b> Ready when you are</p>
        <div class="sh__stats">
          <div><b>10</b><small>Models on display</small></div>
          <div><b>20<span style="font-size:.5em"> MIN</span></b><small>Free test ride</small></div>
          <div><b>400+</b><small>Dealers in India</small></div>
        </div>
      </div>
    </div>

    <div class="sh__cue" aria-hidden="true"><i></i>Scroll to enter</div>
    <div class="sh__hud" aria-hidden="true">
      <div class="wrap">
        <div class="sh__rail" id="shRail"><span><i></i></span><span><i></i></span><span><i></i></span><span><i></i></span></div>
        <div class="sh__tc"><span>Showroom walkthrough</span><em id="shTc">00:00</em></div>
      </div>
    </div>
    <div class="sh__out" aria-hidden="true"></div>
  </div>
</section>

<!-- ══════════ 01 WELCOME ══════════ -->
<section class="sec wel" id="welcome">
  <div class="wrap grid gap-10 lg:gap-16 lg:grid-cols-12 items-start">
    <div class="lg:col-span-6 xl:col-span-5">
      <figure class="wel__media reveal-img" data-reveal>
        <img src="{{ asset('assets/showroom/area-07.webp') }}" alt="The Hazra showroom floor with scooters on display" loading="lazy" decoding="async" data-parallax>
        <span class="tag tag--ink wel__chip"><i data-lucide="map-pin"></i>Sahibabad, Ghaziabad</span>
        <div class="cut cut--bl"><span class="tag">Open 7 days</span></div>
      </figure>
    </div>
    <div class="lg:col-span-6 xl:col-span-6 xl:col-start-7 grid gap-8 lg:pt-10">
      <div>
        <p class="kicker" data-anim="up"><b>01</b> — Welcome</p>
        <h2 class="h2 mt-5" data-anim="up" style="--d:.08s">Come <span class="it">in,</span> take your time</h2>
      </div>
      <p class="wel__lead" data-anim="up" style="--d:.16s">A showroom built for <span class="it">trying,</span> not selling. Every scooter is charged, unlocked and ready to sit on.</p>
      <p class="wel__body" data-anim="up" style="--d:.22s">Our team walks you through range, charging and running costs in plain numbers, lets you take any model down the test lane, and handles finance, registration and insurance at the same desk. No appointment needed. If you'd rather not wait, book a slot and we'll have your model out front.</p>
      <div class="facts grid grid-cols-3 gap-6" data-anim="up" style="--d:.28s">
        <div><b>10</b><small>Models on the floor</small></div>
        <div><b>20′</b><small>Free test ride</small></div>
        <div><b>5 YR</b><small>After-sales cover</small></div>
      </div>
      <div class="grid sm:grid-cols-2 gap-4 items-end" data-anim="up" style="--d:.34s">
        <figure class="wel__sub"><img src="{{ asset('assets/showroom/area-08.webp') }}" alt="Customers trying a Hazra scooter in the showroom" loading="lazy" decoding="async"></figure>
        <div class="flex flex-wrap gap-3">
          <a class="btn btn--ink" href="#explore"><span>Look around</span><i data-lucide="arrow-down"></i></a>
          <a class="btn btn--line" href="#visit"><i data-lucide="map-pin"></i><span>Directions</span></a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ 02 EXPLORE — area gallery ══════════
     Desktop: hover/click an area on the left, the stage cross-fades.
     Tablet/mobile: areas become a swipeable chip row above the stage.
     Click the stage for a full-screen lightbox (arrows, Esc, swipe). -->
<section class="sec xp" id="explore">
  <div class="wrap">
    <div class="head">
      <div>
        <p class="kicker" data-anim="up"><b>02</b> — Explore the showroom</p>
        <h2 class="h2" data-anim="up" style="--d:.08s">Six <span class="it">corners</span> to see</h2>
      </div>
      <p class="lead" data-anim="up" style="--d:.16s">From the display floor to the delivery lounge. Pick an area to look around, or open it full screen.</p>
    </div>

    <div class="grid gap-6 lg:gap-12 lg:grid-cols-12 items-start">
      <ul class="xp__list lg:col-span-5 xl:col-span-4" id="xpList" role="tablist" aria-label="Showroom areas" data-anim="up">
        <li class="xp__item on"><button class="xp__btn" type="button" role="tab" aria-selected="true" aria-controls="xpStage" data-src="{{ asset('assets/showroom/area-01.webp') }}" data-alt="Rows of Hazra scooters on the display floor"><small>01</small><strong>Display floor</strong><i data-lucide="arrow-right"></i></button>
          <div class="xp__desc"><p>The whole lineup in one row, grouped by how you ride: campus, city, family and long range.</p></div></li>
        <li class="xp__item"><button class="xp__btn" type="button" role="tab" aria-selected="false" aria-controls="xpStage" data-src="{{ asset('assets/showroom/area-02.webp') }}" data-alt="The marked test-ride lane outside the showroom"><small>02</small><strong>Test-ride lane</strong><i data-lucide="arrow-right"></i></button>
          <div class="xp__desc"><p>A marked loop with a slope and a speed breaker, so you feel pick-up, braking and suspension before you buy.</p></div></li>
        <li class="xp__item"><button class="xp__btn" type="button" role="tab" aria-selected="false" aria-controls="xpStage" data-src="{{ asset('assets/showroom/area-03.webp') }}" data-alt="Battery packs and chargers on display"><small>03</small><strong>Battery bar</strong><i data-lucide="arrow-right"></i></button>
          <div class="xp__desc"><p>Lithium-ion and graphene packs, opened up. Compare weight, charge time and warranty side by side.</p></div></li>
        <li class="xp__item"><button class="xp__btn" type="button" role="tab" aria-selected="false" aria-controls="xpStage" data-src="{{ asset('assets/showroom/area-04.webp') }}" data-alt="Technicians working in the service bay"><small>04</small><strong>Service bay</strong><i data-lucide="arrow-right"></i></button>
          <div class="xp__desc"><p>Glass-walled, so you can watch your scooter being serviced. Most jobs done while you wait.</p></div></li>
        <li class="xp__item"><button class="xp__btn" type="button" role="tab" aria-selected="false" aria-controls="xpStage" data-src="{{ asset('assets/showroom/area-05.webp') }}" data-alt="Helmets and accessories on the accessories wall"><small>05</small><strong>Accessories wall</strong><i data-lucide="arrow-right"></i></button>
          <div class="xp__desc"><p>Helmets, phone mounts, seat covers and spare chargers, fitted on the spot.</p></div></li>
        <li class="xp__item"><button class="xp__btn" type="button" role="tab" aria-selected="false" aria-controls="xpStage" data-src="{{ asset('assets/showroom/area-06.webp') }}" data-alt="The delivery lounge where new owners collect their scooters"><small>06</small><strong>Delivery lounge</strong><i data-lucide="arrow-right"></i></button>
          <div class="xp__desc"><p>Where you pick up the keys: a ten-minute walkthrough of the app, charging and your first service.</p></div></li>
      </ul>

      <div class="lg:col-span-7 xl:col-span-8" data-anim="up" style="--d:.1s">
        <button class="xp__stage block w-full" id="xpStage" type="button" role="tabpanel" aria-label="Open the photo full screen" data-cursor="View">
          <img id="xpImg" src="{{ asset('assets/showroom/area-01.webp') }}" alt="Rows of Hazra scooters on the display floor" loading="lazy" decoding="async">
          <span class="xp__cap"><span class="grid gap-3 text-left"><small id="xpIdx">01 / 06</small><span class="xp__name" id="xpName">Display floor</span></span><span class="xp__zoom" aria-hidden="true"><i data-lucide="expand"></i></span></span>
        </button>
        <div class="xp__thumbs" id="xpThumbs" aria-hidden="true"></div>
      </div>
    </div>
  </div>
</section>

<!-- lightbox -->
<div class="lb" id="lb" role="dialog" aria-modal="true" aria-label="Showroom photos" hidden>
  <div class="lb__top"><p class="kicker"><b id="lbIdx">01 / 06</b> Showroom</p><button class="lb__btn" type="button" id="lbClose" aria-label="Close"><i data-lucide="x"></i></button></div>
  <div class="lb__fig"><img id="lbImg" src="" alt=""></div>
  <div class="lb__bot"><h3 id="lbName"></h3><div class="lb__nav"><button class="lb__btn" type="button" id="lbPrev" aria-label="Previous photo"><i data-lucide="arrow-left"></i></button><button class="lb__btn" type="button" id="lbNext" aria-label="Next photo"><i data-lucide="arrow-right"></i></button></div></div>
</div>

<!-- ══════════ 03 WHAT YOU CAN EXPLORE ══════════ -->
<section class="sec ex-sec" id="offer">
  <div class="wrap">
    <div class="head">
      <div>
        <p class="kicker" data-anim="up"><b>03</b> — What you can explore</p>
        <h2 class="h2" data-anim="up" style="--d:.08s">Scooters, <span class="it">and</span> everything after</h2>
      </div>
      <p class="lead" data-anim="up" style="--d:.16s">The full range on the floor, plus the services that come with owning one: test rides, finance, charging advice and a service bay on site.</p>
    </div>

    <div class="ex__grid">
      <a class="ex ex--p" href="{{ route('site.models') }}?q=matic%20s1" style="--c:#7b2ff7" data-anim="up" data-cursor="View">
        <div class="ex__media"><img src="{{ asset('assets/scutie_light.webp') }}" alt="Matic S1 electric scooter" loading="lazy" decoding="async"><div class="cut cut--tl"><span class="tag tag--ink">Bestseller</span></div></div>
        <div class="ex__body"><h3>Matic S1</h3><p>Up to 120 km a charge. The everyday city scooter.</p><span class="rbtn" aria-hidden="true"><i data-lucide="arrow-up-right"></i></span></div>
      </a>
      <a class="ex ex--p" href="{{ route('site.models') }}?q=matic%20pro" style="--c:#3a1a6b;--d:.08s" data-anim="up" data-cursor="View">
        <div class="ex__media"><img src="{{ asset('assets/dark_scutie.webp') }}" alt="Matic Pro electric scooter" loading="lazy" decoding="async"><div class="cut cut--tl"><span class="tag tag--flame">200 km</span></div></div>
        <div class="ex__body"><h3>Matic Pro</h3><p>Our longest range, for highway runs and long commutes.</p><span class="rbtn" aria-hidden="true"><i data-lucide="arrow-up-right"></i></span></div>
      </a>
      <a class="ex ex--p" href="{{ route('site.models') }}" style="--c:#f0532b;--d:.16s" data-anim="up" data-cursor="All">
        <div class="ex__media"><img src="{{ asset('assets/storm.webp') }}" alt="The Hazra scooter lineup" loading="lazy" decoding="async"><div class="cut cut--tl"><span class="tag">From ₹35k</span></div></div>
        <div class="ex__body"><h3>All 10 models</h3><p>Licence-free campus runners to long-range cruisers.</p><span class="rbtn" aria-hidden="true"><i data-lucide="arrow-up-right"></i></span></div>
      </a>

      <a class="ex ex--s" href="{{ route('site.index') }}#ride" data-anim="up" data-cursor="Book">
        <div class="ex__media"><img src="{{ asset('assets/showroom/area-02.webp') }}" alt="" loading="lazy" decoding="async"><div class="cut cut--tl"><span class="ex__ic"><i data-lucide="bike"></i></span></div></div>
        <div class="ex__body"><h3>Test rides</h3><p>Any model, 20 minutes, free.</p><span class="rbtn" aria-hidden="true"><i data-lucide="arrow-up-right"></i></span></div>
      </a>
      <a class="ex ex--s" href="{{ route('site.index') }}#savings" style="--d:.08s" data-anim="up" data-cursor="Plan">
        <div class="ex__media"><img src="{{ asset('assets/showroom/area-06.webp') }}" alt="" loading="lazy" decoding="async"><div class="cut cut--tl"><span class="ex__ic"><i data-lucide="indian-rupee"></i></span></div></div>
        <div class="ex__body"><h3>Finance &amp; EMI</h3><p>EMI, registration and insurance at one desk.</p><span class="rbtn" aria-hidden="true"><i data-lucide="arrow-up-right"></i></span></div>
      </a>
      <a class="ex ex--s" href="{{ route('site.blog') }}" style="--d:.16s" data-anim="up" data-cursor="Read">
        <div class="ex__media"><img src="{{ asset('assets/showroom/area-03.webp') }}" alt="" loading="lazy" decoding="async"><div class="cut cut--tl"><span class="ex__ic"><i data-lucide="battery-charging"></i></span></div></div>
        <div class="ex__body"><h3>Battery advice</h3><p>Which pack suits your daily distance.</p><span class="rbtn" aria-hidden="true"><i data-lucide="arrow-up-right"></i></span></div>
      </a>
      <a class="ex ex--s" href="{{ route('site.warranty-registration') }}" style="--d:.24s" data-anim="up" data-cursor="Read">
        <div class="ex__media"><img src="{{ asset('assets/showroom/area-04.webp') }}" alt="" loading="lazy" decoding="async"><div class="cut cut--tl"><span class="ex__ic"><i data-lucide="wrench"></i></span></div></div>
        <div class="ex__body"><h3>Service &amp; warranty</h3><p>Serviced by the people who sold it to you.</p><span class="rbtn" aria-hidden="true"><i data-lucide="arrow-up-right"></i></span></div>
      </a>
    </div>
  </div>
</section>

<!-- ══════════ 04 VISIT ══════════
     Prototype content — confirm the opening hours and the exact map pin before launch. -->
<section class="sec vis" id="visit">
  <div class="wrap">
    <div class="head">
      <div>
        <p class="kicker" data-anim="up"><b>04</b> — Visit the showroom</p>
        <h2 class="h2" data-anim="up" style="--d:.08s">Find <span class="it">us</span> here</h2>
      </div>
      <p class="lead" data-anim="up" style="--d:.16s">Walk in any day, or book a slot and we'll have your model charged and waiting out front.</p>
    </div>

    <div class="grid gap-4 lg:grid-cols-12 items-stretch">
      <div class="vis__card lg:col-span-5 grid gap-8 content-start" data-anim="up">
        <div class="flex items-center justify-between gap-4 flex-wrap">
          <span class="open" id="openNow"><i></i><span>Checking hours…</span></span>
          <span class="kicker">IST · Asia/Kolkata</span>
        </div>
        <p class="vis__addr">Hazra Electrical Bike<br>Sahibabad Industrial Area,<br>Ghaziabad, Uttar Pradesh 201010</p>
        <ul class="vis__list">
          <li><i data-lucide="phone"></i><a href="tel:+919829016542">+91 98290 16542</a></li>
          <li><i data-lucide="mail"></i><a href="mailto:info@hazraev.com">info@hazraev.com</a></li>
          <li><i data-lucide="message-circle"></i><a href="https://wa.me/919829016542" target="_blank" rel="noopener noreferrer">WhatsApp us ↗</a></li>
        </ul>
        <table class="hours" id="hours" aria-label="Opening hours">
          <tbody>
            <tr data-days="1,2,3,4,5,6" data-open="10:00" data-close="20:00"><th scope="row">Monday – Saturday</th><td>10:00 – 20:00</td></tr>
            <tr data-days="0" data-open="11:00" data-close="18:00"><th scope="row">Sunday</th><td>11:00 – 18:00</td></tr>
          </tbody>
        </table>
        <div class="flex flex-wrap gap-3">
          <a class="btn btn--flame" href="https://www.google.com/maps/dir/?api=1&amp;destination=28.6731,77.3533" target="_blank" rel="noopener noreferrer"><i data-lucide="navigation"></i><span>Get directions</span></a>
          <a class="btn btn--line" href="{{ route('site.contact') }}"><span>Send an enquiry</span><i data-lucide="arrow-right"></i></a>
        </div>
      </div>

      <div class="lg:col-span-7" data-anim="up" style="--d:.1s">
        <div class="map" id="map" data-src="https://www.openstreetmap.org/export/embed.html?bbox=77.3383%2C28.6651%2C77.3683%2C28.6811&amp;layer=mapnik&amp;marker=28.6731%2C77.3533">
          <div class="map__ph"><i data-lucide="map"></i>Loading map…</div>
          <div class="cut cut--br"><a class="tag tag--ink" href="https://www.openstreetmap.org/?mlat=28.6731&amp;mlon=77.3533#map=16/28.6731/77.3533" target="_blank" rel="noopener noreferrer">Open larger map ↗</a></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ 05 FINAL CTA ══════════ -->
<section class="fin" id="final">
  <div class="fin__pin">
    <div class="fin__img"><img src="{{ asset('assets/showroom/area-09.webp') }}" alt="" loading="lazy" decoding="async"></div>
    <div class="fin__txt wrap">
      <div class="kicker"><b>●</b> Walk in · no appointment needed</div>
      <h2 class="fin__h"><span class="ln"><span>See it for</span></span><span class="ln"><span><span class="it">real.</span></span></span></h2>
      <p class="fin__note">Open 7 days · Sahibabad, Ghaziabad</p>
      <div class="fin__cta">
        <a class="btn btn--flame" href="{{ route('site.index') }}#ride"><span>Book a free test ride</span><i data-lucide="arrow-right"></i></a>
        <a class="btn fin__line" href="https://www.google.com/maps/dir/?api=1&amp;destination=28.6731,77.3533" target="_blank" rel="noopener noreferrer"><i data-lucide="navigation"></i><span>Get directions</span></a>
      </div>
    </div>
  </div>
</section>
</main>

<!-- ══════════ FOOTER (same as index.html) ══════════ -->
<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'showroom'])
<!-- /SITE:FOOT -->

<!-- ══════════ FLOATING ACTION DOCK ══════════ -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'showroom'])
<!-- /SITE:DOCK -->
</body>
</html>
