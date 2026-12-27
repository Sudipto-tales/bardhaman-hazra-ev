<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>News | Hazra Electrical Bike</title>
<meta name="description" content="Hazra Electrical Bike newsroom: launches, dealership network updates, events and company announcements.">
<link rel="canonical" href="https://hazraelectricalbike.com/news.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="News | Hazra Electrical Bike">
<meta property="og:description" content="Hazra Electrical Bike newsroom: launches, dealership network updates, events and company announcements.">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/storm.webp">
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
@include('site.partials.nav', ['page' => 'news'])
<!-- /SITE:NAV -->

<main id="main" data-kind="news">
<section class="phero" style="padding-bottom:0">
  <div class="wrap">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><span>Company</span><span>/</span><span aria-current="page">News</span></nav>
    <h1 class="sr">Hazra Newsroom</h1>
    <div class="fillt" data-fill aria-hidden="true">Newsroom</div>
    <div class="head" style="margin:26px 0 0"><div class="kicker"><b>●</b> Latest from Hazra</div><p class="lead">Launches, network updates, events and company announcements from Hazra Electrical Bike.</p></div>
  </div>
</section>
<section class="sec"><div class="wrap" id="feat"></div></section>
<section class="sec" style="padding-top:0" id="all">
  <div class="wrap">
    <div class="toolbar">
      <div class="chips chips--scroll" id="chips" role="toolbar" aria-label="Filter by category"></div>
      <form class="search" id="searchForm" role="search"><i data-lucide="search"></i><label class="sr" for="q">Search</label><input id="q" type="search" placeholder="Search news" autocomplete="off"></form>
    </div>
    <p class="mono" id="count" aria-live="polite" style="margin-bottom:22px"></p>
    <div class="acards" id="grid"></div>
    <div class="empty" id="empty" hidden></div>
    <div class="more"><button class="btn btn--line" type="button" id="more" hidden>Load more <i data-lucide="plus"></i></button></div>
  </div>
</section>
<section class="sec" style="padding-top:0">
  <div class="wrap g2">
    <div class="card card--ink" data-anim="up"><span class="card__ico"><i data-lucide="mic"></i></span><h3 class="h4" style="font:400 var(--fs-d-xs)/1 var(--display);text-transform:uppercase">Media enquiries</h3><p style="margin:10px 0 18px">For press releases, interviews and images, write to the press desk.</p><a class="btn btn--flame" href="mailto:info@hazraev.com?subject=Media%20enquiry">info@hazraev.com <i data-lucide="arrow-right"></i></a></div>
    <div class="card" data-anim="up" style="--d:.08s"><span class="card__ico" style="--c:var(--violet)"><i data-lucide="book-open"></i></span><h3 class="h4" style="font:400 var(--fs-d-xs)/1 var(--display);text-transform:uppercase">Read the blog</h3><p style="margin:10px 0 18px">Ownership guides, battery care and buying advice.</p><a class="btn btn--ink" href="{{ route('site.blog') }}">Go to the blog <i data-lucide="arrow-right"></i></a></div>
  </div>
</section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'news'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'news'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'news'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script id="listing-data" type="application/json">@json($listing ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
<script src="{{ asset_v('scripts/pages/listing.js') }}" defer></script>
</body>
</html>
