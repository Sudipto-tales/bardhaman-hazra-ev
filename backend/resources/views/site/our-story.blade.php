<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Our Story | Hazra Electrical Bike</title>
<meta name="description" content="The story of Hazra Electrical Bike — honest range, swappable batteries, city-tuned rides and service that stays after the sale.">
<link rel="canonical" href="https://hazraelectricalbike.com/our-story.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Our Story | Hazra Electrical Bike">
<meta property="og:description" content="The story of Hazra Electrical Bike — honest range, swappable batteries, city-tuned rides and service that stays after the sale.">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/about.png">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('assets/hazraev.png') }}" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset_v('styles/site.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/nav.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/site-chrome.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/pages/story.css') }}">
<script src="https://unpkg.com/lucide@0.544.0/dist/umd/lucide.min.js" defer></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="sbar" id="sbar"></div>
<div class="cur" id="cur"></div><div class="cur-ring" id="curRing"></div>
<!-- SITE:NAV -->
@include('site.partials.nav', ['page' => 'our-story'])
<!-- /SITE:NAV -->

<main id="main">
<section class="shero" id="shero">
  <div class="shero__media"><video src="{{ asset('assets/about.mp4') }}" poster="{{ site_image('about.png') }}" autoplay muted loop playsinline preload="metadata" aria-hidden="true"></video></div>
  <div class="wrap shero__in">
    <div class="kicker"><b>●</b> Our story · Hazra Electrical Bike</div>
    <h1 data-lines><span class="ln"><span>Follow</span></span><span class="ln"><span><span class="it">elegant.</span></span></span></h1>
    <div class="shero__row"><p>Built in the city, tuned for the long way home. One frame, one battery, and a stubborn idea — electric scooters that feel like something you want to ride.</p>
      <a class="shero__scroll" href="#statement"><i></i>Scroll</a></div>
  </div>
</section>

<section class="sec--l" id="statement">
  <div class="wrap"><p class="stmt" data-words>We build *honest* electric rides — scooters that feel *desirable* on real Indian roads, not just in a brochure.</p></div>
</section>

<section class="sec">
  <div class="wrap split" style="align-items:center">
    <div class="story-img" data-anim="clip"><img src="{{ site_image('showroom/area-04.webp') }}" alt="Inside a Hazra showroom" data-par="8"><div class="cut cut--br"><span class="tag">About Hazra</span></div></div>
    <div>
      <div class="kicker"><b>01</b> Who we are</div>
      <h2 class="h2" style="margin:14px 0 22px" data-lines><span class="ln"><span>One frame.</span></span><span class="ln"><span>One <span class="it">battery.</span></span></span></h2>
      <p class="lead">Hazra Electrical Bike started with a clear brief: make an electric scooter that feels desirable on real Indian roads.</p>
      <p class="lead" style="margin-top:14px">Every model shares the same spine — a swappable pack, a torque map written for stop-start traffic, and a body pressed so there is nothing to rattle loose. We build them carefully, service what we sell, and publish the range figures we actually measured.</p>
      <div class="phero__cta" style="margin-top:26px"><a class="btn btn--ink" href="{{ route('site.models') }}">See the scooters <i data-lucide="arrow-right"></i></a></div>
    </div>
  </div>
</section>

<section class="sec sec--alt">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>02</b> Founding vision</div><h2 class="h2" style="margin-top:14px">What we <span class="it">believe.</span></h2></div>
      <p class="lead">Four promises every Hazra is built around.</p></div>
    <div class="g4">
      <div class="card" data-anim="up"><span class="card__ico"><i data-lucide="gauge"></i></span><h3>Honest range</h3><p>Real measured kilometres, not brochure numbers. Know what your ride can do before you set out.</p></div>
      <div class="card" data-anim="up" style="--d:.06s;--c:var(--violet)"><span class="card__ico"><i data-lucide="battery-charging"></i></span><h3>Swappable battery</h3><p>Lift, swap, ride. Keep moving without building your day around a charging stop.</p></div>
      <div class="card" data-anim="up" style="--d:.12s;--c:var(--blue)"><span class="card__ico"><i data-lucide="route"></i></span><h3>City-tuned ride</h3><p>Torque shaped for stop-start traffic, tight streets, daily loads and the monsoon.</p></div>
      <div class="card" data-anim="up" style="--d:.18s;--c:var(--magenta)"><span class="card__ico"><i data-lucide="wrench"></i></span><h3>Service that stays</h3><p>A dealer and service network that remains part of ownership after the sale.</p></div>
    </div>
  </div>
</section>

<section class="sec--l" id="journey">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>03</b> The journey</div><h2 class="h2" style="margin-top:14px">How we got <span class="it">here.</span></h2></div>
      <div class="ph" data-ph="Confirm milestone years and facts" style="max-width:420px">The chapter text comes from the earlier site. Replace years with verified dates and add real milestones before launch.</div></div>
    <div class="chap">
      <div class="chap__media" aria-hidden="true">
        <img class="on" src="{{ site_image('dynamo-hero.webp') }}" alt=""><img src="{{ site_image('showroom/area-01.webp') }}" alt=""><img src="{{ site_image('showroom/area-06.webp') }}" alt=""><img src="{{ asset('assets/storm.webp') }}" alt="">
      </div>
      <div class="chap__list">
        <div class="chap__it on"><span class="chap__yr">01</span><span class="mono">Year to confirm</span><h3>The first frame</h3><p>A single prototype, a stubborn brief, and the belief that an electric scooter should feel like something you choose — not something you settle for. Research on real city routes began here.</p></div>
        <div class="chap__it"><span class="chap__yr">02</span><span class="mono">Year to confirm</span><h3>City launch</h3><p>First production batches rolled out. Rider feedback became the product roadmap — torque maps, battery swaps and service habits shaped by people who ride every day.</p></div>
        <div class="chap__it"><span class="chap__yr">03</span><span class="mono">Year to confirm</span><h3>Network grows</h3><p>Service points expanded across cities and towns. Range claims were tightened to measured data. The idea scaled without losing the craft that started it.</p></div>
        <div class="chap__it"><span class="chap__yr">04</span><span class="mono">Today</span><h3>A full family</h3><p>A model family — from low-speed licence-free scooters to fast daily riders — built on the same spine: honest range, service that stays, and a ride tuned for the long way home.</p></div>
      </div>
    </div>
  </div>
</section>

<section class="sec sec--alt">
  <div class="wrap split" style="align-items:center">
    <div>
      <div class="kicker"><b>04</b> Manufacturing &amp; engineering</div>
      <h2 class="h2" style="margin:14px 0 22px">Built to <span class="it">last.</span></h2>
      <ul class="ticks" style="font-size:var(--fs-body)"><li>A common spine across models: swappable pack, shared controller logic, proven frame.</li><li>Torque maps tuned for Indian stop-start traffic.</li><li>Body panels pressed and fitted so there is nothing to rattle loose.</li><li>Graphene and lithium-ion pack options to suit budget and commute.</li></ul>
      <div class="ph" data-ph="Facility details" style="margin-top:22px">Plant location, capacity, quality certifications and testing process — supply verified details.</div>
    </div>
    <div class="story-img" data-anim="clip" style="aspect-ratio:1"><img src="{{ site_image('dynamo-hero-night.webp') }}" alt="Hazra scooter detail" data-par="8" style="object-position:50% 48%"><div class="cut cut--tl"><span class="tag tag--ink">Engineering</span></div></div>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>05</b> Sustainable mobility</div><h2 class="h2" style="margin-top:14px">Our <span class="it">commitment.</span></h2></div>
      <p class="lead">Cleaner streets are the point of going electric. Here's how we act on it.</p></div>
    <div class="g3">
      <div class="card" data-anim="up"><span class="card__ico" style="--c:#16a34a"><i data-lucide="leaf"></i></span><h3>Zero tailpipe emissions</h3><p>Every Hazra runs on electricity — no exhaust on the street where you ride.</p></div>
      <div class="card" data-anim="up" style="--d:.08s;--c:var(--blue)"><span class="card__ico"><i data-lucide="recycle"></i></span><h3>A second life for old packs</h3><p>Trade in a used battery for credit toward a new Li-ion pack. <a href="{{ route('site.news-single') }}?slug=battery-second-life" style="color:var(--flame)">Read more</a>.</p></div>
      <div class="card" data-anim="up" style="--d:.16s;--c:var(--violet)"><span class="card__ico"><i data-lucide="bar-chart-3"></i></span><h3>Measured impact</h3><div class="ph" data-ph="Supply verified data">CO₂ saved, batteries recycled and other verified sustainability figures.</div></div>
    </div>
  </div>
</section>

<section class="sec sec--alt">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>06</b> People</div><h2 class="h2" style="margin-top:14px">The <span class="it">team.</span></h2></div>
      <p class="lead">The people who design, build and service every Hazra.</p></div>
    <div class="g4">
      <div class="ph" data-ph="Team member" style="min-height:220px">Photo, name and role.</div>
      <div class="ph" data-ph="Team member" style="min-height:220px">Photo, name and role.</div>
      <div class="ph" data-ph="Team member" style="min-height:220px">Photo, name and role.</div>
      <div class="ph" data-ph="Team member" style="min-height:220px">Photo, name and role.</div>
    </div>
    <div class="phero__cta" style="margin-top:28px"><a class="btn btn--line" href="{{ route('site.career') }}">Join us — careers <i data-lucide="arrow-right"></i></a></div>
  </div>
</section>

<section class="hgal" id="gallery" style="--len:3" aria-label="Brand gallery">
  <div class="hgal__pin">
    <div class="wrap"><div class="kicker"><b>07</b> Gallery</div><h2 class="h2" style="margin-top:14px">In the <span class="it">showroom.</span></h2></div>
    <div class="hgal__track">
      <figure class="hgal__item"><img src="{{ site_image('showroom/area-01.webp') }}" alt="Showroom floor" loading="lazy"><figcaption>Showroom</figcaption></figure>
      <figure class="hgal__item"><img src="{{ site_image('dynamo-hero.webp') }}" alt="Hazra scooter in light finish" loading="lazy" style="object-position:50% 48%"><figcaption>Light finish</figcaption></figure>
      <figure class="hgal__item"><img src="{{ site_image('showroom/area-05.webp') }}" alt="Showroom display" loading="lazy"><figcaption>Display</figcaption></figure>
      <figure class="hgal__item"><img src="{{ site_image('dynamo-hero-night.webp') }}" alt="Hazra scooter in dark finish" loading="lazy" style="object-position:50% 48%"><figcaption>Dark finish</figcaption></figure>
      <figure class="hgal__item"><img src="{{ site_image('showroom/area-08.webp') }}" alt="Showroom lounge" loading="lazy"><figcaption>Lounge</figcaption></figure>
      <figure class="hgal__item"><img src="{{ asset('assets/storm.webp') }}" alt="Hazra flagship scooter" loading="lazy"><figcaption>Flagship</figcaption></figure>
      <figure class="hgal__item"><img src="{{ site_image('showroom/area-09.webp') }}" alt="Showroom detail" loading="lazy"><figcaption>Detail</figcaption></figure>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="kicker"><b>08</b> What's next</div>
    <h2 class="h2" style="margin:14px 0 22px">The road <span class="it">ahead.</span></h2>
    <p class="lead" style="margin-bottom:40px">The next years are about making electric the obvious choice — more models for more riders, service closer to home, and range you can plan around.</p>
    <div class="kpis" data-anim="up" id="kpis"></div>
  </div>
</section>

<section class="fin" id="final">
  <div class="fin__pin">
    <div class="fin__img"><img src="{{ asset('assets/storm.webp') }}" alt="" loading="lazy"></div>
    <div class="fin__txt wrap">
      <div class="kicker"><b>●</b> Free · 20 minutes · no obligation</div>
      <h2 class="fin__h"><span class="ln"><span>Ride the</span></span><span class="ln"><span><span class="it">story.</span></span></span></h2>
      <div class="fin__cta"><a class="btn btn--flame" href="{{ route('site.test-ride') }}">Book a free test ride <i data-lucide="arrow-right"></i></a><a class="btn fin__line" href="{{ route('site.models') }}">Explore scooters</a></div>
    </div>
  </div>
</section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'our-story'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'our-story'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'our-story'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script src="{{ asset_v('scripts/pages/our-story.js') }}" defer></script>
</body>
</html>
