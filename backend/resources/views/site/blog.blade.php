<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Blog | Hazra Electrical Bike</title>
<meta name="description" content="Hazra journal: guides on EV batteries, charging, running costs, buying advice and electric scooter ownership in India.">
<link rel="canonical" href="https://hazraelectricalbike.com/blog.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Blog | Hazra Electrical Bike">
<meta property="og:description" content="Hazra journal: guides on EV batteries, charging, running costs, buying advice and electric scooter ownership in India.">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/dynamo-hero-night.webp">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('assets/hazraev.png') }}" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset_v('styles/site.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/nav.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/site-chrome.css') }}">
<script src="https://unpkg.com/lucide@0.544.0/dist/umd/lucide.min.js" defer></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="sbar" id="sbar"></div>
<div class="cur" id="cur"></div><div class="cur-ring" id="curRing"></div>
<!-- SITE:NAV -->
@include('site.partials.nav', ['page' => 'blog'])
<!-- /SITE:NAV -->

<main id="main" data-kind="blog">
<section class="phero" style="padding-bottom:0">
  <div class="wrap">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><span>Company</span><span>/</span><span aria-current="page">Blog</span></nav>
    <h1 class="sr">Hazra Journal</h1>
    <div class="fillt" data-fill aria-hidden="true">Journal</div>
    <div class="head" style="margin:26px 0 0"><div class="kicker"><b>●</b> Guides &amp; stories</div><p class="lead">Practical guides on batteries, charging, running costs and owning an electric scooter in India.</p></div>
  </div>
</section>
<section class="sec"><div class="wrap" id="feat"></div></section>
<section class="sec" style="padding-top:0" id="all">
  <div class="wrap">
    <div class="toolbar">
      <div class="chips chips--scroll" id="chips" role="toolbar" aria-label="Filter by category"></div>
      <form class="search" id="searchForm" role="search"><i data-lucide="search"></i><label class="sr" for="q">Search</label><input id="q" type="search" placeholder="Search articles" autocomplete="off"></form>
    </div>
    <p class="mono" id="count" aria-live="polite" style="margin-bottom:22px"></p>
    <div class="acards" id="grid"></div>
    <div class="empty" id="empty" hidden></div>
    <div class="more"><button class="btn btn--line" type="button" id="more" hidden>Load more <i data-lucide="plus"></i></button></div>
  </div>
</section>
<section class="sec" style="padding-top:0">
  <div class="wrap">
    <div class="nl" data-anim="up">
      <div><div class="kicker" style="color:#a69d92"><b>●</b> Newsletter</div><h2 style="margin-top:14px">Ride <span class="it">smarter.</span></h2><p>One email a month: new guides, service camps and launches. Unsubscribe any time.</p></div>
      <div><form data-nl novalidate><label class="sr" for="nlEmail">Email address</label><input id="nlEmail" type="email" name="email" placeholder="you@email.com" autocomplete="email" required><button class="btn btn--flame" type="submit">Subscribe <i data-lucide="arrow-right"></i></button></form><p class="msg" role="status"></p></div>
    </div>
  </div>
</section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'blog'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'blog'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'blog'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script id="listing-data" type="application/json">@json($listing ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
<script src="{{ asset_v('scripts/pages/listing.js') }}" defer></script>
</body>
</html>
