<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Hazra Staff App | Hazra Electrical Bike</title>
<meta name="description" content="The Hazra staff app for field employees: GPS check-in, visit reports, and route and distance logged on duty. Works offline. Android.">
<link rel="canonical" href="https://hazraelectricalbike.com/app-download-page.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Hazra Staff App | Hazra Electrical Bike">
<meta property="og:description" content="The Hazra staff app for field employees: GPS check-in, visit reports, and route and distance logged on duty. Works offline. Android.">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/dynamo-hero-night.webp">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('assets/hazraev.png') }}" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset_v('styles/site.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/nav.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/site-chrome.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/pages/app.css') }}">
<script src="https://unpkg.com/lucide@0.544.0/dist/umd/lucide.min.js" defer></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="sbar" id="sbar"></div>
<div class="cur" id="cur"></div><div class="cur-ring" id="curRing"></div>
<!-- SITE:NAV -->
@include('site.partials.nav', ['page' => 'app-download-page'])
<!-- /SITE:NAV -->
<main id="main">
<section class="ap-hero">
  <div class="wrap ap-hero__grid">
    <div>
      <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><span aria-current="page">Staff app</span></nav>
      <h1 class="ap-hero__t" data-lines><span class="ln"><span>Your field day,</span></span><span class="ln"><span>in one <span class="it grad">app.</span></span></span></h1>
      <p class="lead" data-anim="up" style="margin:24px 0 30px">The Hazra staff app is for our field employees. Check in with one tap, record every dealer and store visit, and let the app log your route and distance while you are on duty. It still works when you have no signal.</p>
      <div class="ap-stores" data-anim="up" style="--d:.1s">
        @php $apk = config('tracker.apk_url'); @endphp<a class="ap-store" href="{{ $apk ?: '#' }}" data-soon="apk"@if ($apk) data-href="live" download="hazra-staff-app.apk" rel="nofollow"@endif><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#3ddc84" d="M17.6 9.48 19.44 6.3a.38.38 0 0 0-.66-.38l-1.87 3.23a11.43 11.43 0 0 0-9.82 0L5.22 5.92a.38.38 0 0 0-.66.38L6.4 9.48A10.78 10.78 0 0 0 1 18h22a10.78 10.78 0 0 0-5.4-8.52ZM7 15.25a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5Zm10 0a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5Z"/></svg><span><small>Download for</small>Android (APK)</span></a>
      </div>
      <ul class="ap-facts" data-anim="up" style="--d:.2s"><li><b>Staff</b>only login</li><li><b>Android</b>phones</li><li><b>Offline</b>first</li></ul>
    </div>
    <div class="ap-stage" id="apStage">
      <div class="ap-orb" aria-hidden="true"></div>
      <div class="mk mk--hero" role="img" aria-label="Hazra staff app home screen showing duty status and distance today"><div class="mk__notch"></div><div class="mk__in"><div class="mk__scr" data-s="0"><div class="mk-s mk-s--home"><div class="mk-top"><span>Good morning</span><b>On duty</b></div>
<div class="mk-batt"><svg class="mk-ring" viewBox="0 0 120 120"><circle cx="60" cy="60" r="50"/><circle class="mk-ring__v" cx="60" cy="60" r="50" pathLength="100"/></svg><div><b>42<small>km</small></b><span>travelled today</span></div></div>
<div class="mk-row"><span><i data-lucide="log-in"></i>09:12</span><span><i data-lucide="store"></i>5 visits</span><span><i data-lucide="cloud-check"></i>Synced</span></div>
<div class="mk-acts"><b><i data-lucide="camera"></i></b><b><i data-lucide="clipboard-plus"></i></b><b><i data-lucide="log-out"></i></b></div></div></div></div></div>
      <div class="ap-chip ap-chip--a" aria-hidden="true"><i data-lucide="map-pin"></i><div><b>Checked in 09:12</b><span>Location verified</span></div></div>
      <div class="ap-chip ap-chip--b" aria-hidden="true"><i data-lucide="route"></i><div><b>42 km today</b><span>logged on duty</span></div></div>
      <div class="ap-chip ap-chip--c" aria-hidden="true"><i data-lucide="cloud-check"></i><div><b>Synced</b></div></div>
    </div>
  </div>
</section>

<section class="sec--l" id="features">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>01</b> Features</div><h2 class="h2" style="margin-top:14px">Made for <span class="it">the field.</span></h2></div><p class="lead">Scroll down. The phone shows each screen as you go.</p></div>
    <div class="af">
      <div class="af__ph"><div class="mk mk--sticky" role="img" aria-label="Hazra staff app screens"><div class="mk__notch"></div><div class="mk__in"><div class="mk__scr" data-s="0"><div class="mk-s mk-s--sec"><div class="mk-shield"><i data-lucide="map-pin"></i></div><b class="mk-h">Checked in · 09:12</b>
<div class="mk-tog"><span>GPS fix saved</span><i class="on"></i></div><div class="mk-tog"><span>Location on (precise)</span><i class="on"></i></div><div class="mk-tog"><span>Battery saver off</span><i class="on"></i></div></div></div><div class="mk__scr" data-s="1"><div class="mk-s mk-s--map"><div class="mk-map"><svg viewBox="0 0 200 260" preserveAspectRatio="none"><path class="mk-route" d="M30 230 C 60 180, 40 150, 90 130 S 150 90, 160 40"/></svg>
<span class="mk-pin" style="--x:15%;--y:88%"></span><span class="mk-pin mk-pin--b" style="--x:80%;--y:15%"></span></div>
<div class="mk-card"><i data-lucide="map-pin"></i><div><b>Stop · Sharma Electronics</b><span>18 min · 11:40 am</span></div></div></div></div><div class="mk__scr" data-s="2"><div class="mk-s mk-s--svc"><div class="mk-top"><span>Visit report</span><b>Step 2 of 3 · Deal</b></div>
<div class="mk-cal"><span>Store<b>1</b></span><span class="on">Deal<b>2</b></span><span>Proof<b>3</b></span></div>
<div class="mk-slots"><span class="on">Order</span><span>Follow-up</span><span>No interest</span><span>Closed</span></div>
<div class="mk-card"><i data-lucide="package"></i><div><b>Matic S1 × 2</b><span>Payment: online</span></div></div></div></div><div class="mk__scr" data-s="3"><div class="mk-s mk-s--stats"><div class="mk-top"><span>This week</span><b>186 km</b></div>
<div class="mk-bars"><i style="--v:.45"></i><i style="--v:.7"></i><i style="--v:.35"></i><i style="--v:.9"></i><i style="--v:.6"></i><i style="--v:1"></i><i style="--v:.2"></i></div>
<div class="mk-days"><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span><span>S</span></div>
<div class="mk-tiles"><div><b>23</b><span>Visits</span></div><div><b>41 h</b><span>On duty</span></div></div></div></div><div class="mk__scr" data-s="4"><div class="mk-s mk-s--sec"><div class="mk-shield"><i data-lucide="shield-check"></i></div><b class="mk-h">Off duty · not tracked</b>
<div class="mk-tog"><span>Tracking on duty only</span><i class="on"></i></div><div class="mk-tog"><span>Ends at midnight</span><i class="on"></i></div><div class="mk-tog"><span>Location now</span><i></i></div></div></div></div></div><div class="af__dots" aria-hidden="true"><i class="on"></i><i></i><i></i><i></i><i></i></div></div>
      <div class="af__list">
        <article class="af__it on" data-s="0"><span class="af__n">01</span><span class="card__ico"><i data-lucide="map-pin"></i></span><h3>Check in with one tap</h3><p>Start your day with one tap and a GPS check-in. End duty the same way. Your attendance goes straight to the office.</p><ul class="ticks"><li>Check-in and check-out times recorded</li><li>Holidays and leave come from the office</li></ul></article>
        <article class="af__it" data-s="1" style="--c:var(--blue)"><span class="af__n">02</span><span class="card__ico"><i data-lucide="route"></i></span><h3>Route and distance, logged for you</h3><p>While you are on duty the app records where you travel, how far you went and where you stopped. You don't fill in a travel log.</p><ul class="ticks"><li>Distance worked out automatically</li><li>Stops recorded with their time</li></ul></article>
        <article class="af__it" data-s="2" style="--c:var(--magenta)"><span class="af__n">03</span><span class="card__ico"><i data-lucide="clipboard-check"></i></span><h3>Visit reports in three steps</h3><p>Store, then deal, then proof. Pick the store or add a new one, note the outcome and products, and add a photo and notes.</p><ul class="ticks"><li>Order, follow-up, not interested or shop closed</li><li>At least one camera photo as proof</li></ul></article>
        <article class="af__it" data-s="3" style="--c:var(--violet)"><span class="af__n">04</span><span class="card__ico"><i data-lucide="chart-column"></i></span><h3>Your day at a glance</h3><p>See your distance, visits and hours on duty. Your manager sees the same numbers, so nobody has to argue over them later.</p><ul class="ticks"><li>Daily and weekly summary</li><li>Saved offline, uploaded when you have signal</li></ul></article>
        <article class="af__it" data-s="4" style="--c:#16a34a"><span class="af__n">05</span><span class="card__ico"><i data-lucide="shield-check"></i></span><h3>Duty hours only</h3><p>Location is recorded only between Start duty and End duty, and never after midnight. A notification shows while tracking is on.</p><ul class="ticks"><li>You agree to the privacy notice first</li><li>Location history is kept for 90 days</li></ul></article>
      </div>
    </div>
  </div>
</section>

<section class="sec--l sec--ink ap-fan-sec">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>02</b> Built for the road</div><h2 class="h2" style="margin-top:14px">Simple. Quick. <span class="it">Offline.</span></h2></div>
      <p class="lead" style="color:#a69d92">Large buttons, big numbers and a one-thumb layout that you can read in bright sun. With no signal, your reports and route are saved on the phone and sent once you are back online.</p></div>
    <div class="ap-fan" id="apFan" style="--f:0"><div class="mk mk--fan" aria-hidden="true"><div class="mk__notch"></div><div class="mk__in"><div class="mk__scr" data-s="0"><div class="mk-s mk-s--stats"><div class="mk-top"><span>This week</span><b>186 km</b></div>
<div class="mk-bars"><i style="--v:.45"></i><i style="--v:.7"></i><i style="--v:.35"></i><i style="--v:.9"></i><i style="--v:.6"></i><i style="--v:1"></i><i style="--v:.2"></i></div>
<div class="mk-days"><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span><span>S</span></div>
<div class="mk-tiles"><div><b>23</b><span>Visits</span></div><div><b>41 h</b><span>On duty</span></div></div></div></div></div></div><div class="mk mk--fan" aria-hidden="true"><div class="mk__notch"></div><div class="mk__in"><div class="mk__scr" data-s="0"><div class="mk-s mk-s--home"><div class="mk-top"><span>Good morning</span><b>On duty</b></div>
<div class="mk-batt"><svg class="mk-ring" viewBox="0 0 120 120"><circle cx="60" cy="60" r="50"/><circle class="mk-ring__v" cx="60" cy="60" r="50" pathLength="100"/></svg><div><b>42<small>km</small></b><span>travelled today</span></div></div>
<div class="mk-row"><span><i data-lucide="log-in"></i>09:12</span><span><i data-lucide="store"></i>5 visits</span><span><i data-lucide="cloud-check"></i>Synced</span></div>
<div class="mk-acts"><b><i data-lucide="camera"></i></b><b><i data-lucide="clipboard-plus"></i></b><b><i data-lucide="log-out"></i></b></div></div></div></div></div><div class="mk mk--fan" aria-hidden="true"><div class="mk__notch"></div><div class="mk__in"><div class="mk__scr" data-s="0"><div class="mk-s mk-s--map"><div class="mk-map"><svg viewBox="0 0 200 260" preserveAspectRatio="none"><path class="mk-route" d="M30 230 C 60 180, 40 150, 90 130 S 150 90, 160 40"/></svg>
<span class="mk-pin" style="--x:15%;--y:88%"></span><span class="mk-pin mk-pin--b" style="--x:80%;--y:15%"></span></div>
<div class="mk-card"><i data-lucide="map-pin"></i><div><b>Stop · Sharma Electronics</b><span>18 min · 11:40 am</span></div></div></div></div></div></div></div>
  </div>
</section>

<section class="sec--l" id="download">
  <div class="wrap">
    <div class="ap-qr" data-anim="scale">
      <div class="ap-qr__code"><div class="ap-qr__frame"><img id="apQr" alt="QR code that opens this page on your phone" width="220" height="220" loading="lazy"><i class="ap-qr__scan" aria-hidden="true"></i></div><span class="mono">Scan with your Android phone</span></div>
      <div class="ap-qr__txt">
        <div class="kicker"><b>03</b> Install</div>
        <h2 class="h2" style="margin:14px 0 18px">Install. <span class="it">Sign in.</span> Start duty.</h2>
        <p class="lead">{{ $apk ? 'The app is not on Google Play. Download it here (an APK file), then:' : 'The app is not on Google Play. Install it from the link your office shares (an APK file), then:' }}</p>
        <ul class="ticks" style="margin-top:16px">
          <li>Download the APK and allow your phone to install it.</li>
          <li>Sign in with the ID and password from your office, then set your own password.</li>
          <li>Read the privacy notice and tap <b>I agree</b>.</li>
          <li>Allow precise location and notifications, and turn off battery saver for the app.</li>
        </ul>
        <div class="ap-stores" style="margin-top:22px"></div>
      </div>
    </div>
  </div>
</section>

<section class="faq">
  <div class="wrap faq__grid">
    <div><div class="kicker"><b>04</b> Staff FAQ</div><h2 class="h2" style="margin-top:14px" data-anim="left">Need <span class="it">help?</span></h2></div>
    <div id="faqList"></div>
  </div>
</section>
</main>
<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'app-download-page'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'app-download-page'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'app-download-page'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script src="{{ asset_v('scripts/pages/app.js') }}" defer></script>
</body>
</html>
