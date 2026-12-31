<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Blog | Hazra Electrical Bike</title>
<meta name="description" content="Guides and stories from the Hazra journal.">
<link rel="canonical" href="https://hazraelectricalbike.com/blog-single.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Blog | Hazra Electrical Bike">
<meta property="og:description" content="Guides and stories from the Hazra journal.">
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
@include('site.partials.nav', ['page' => 'blog-single'])
<!-- /SITE:NAV -->

<main id="main" data-kind="blog">
<div id="art"></div>
<section class="sec sec--alt">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>●</b> Keep reading</div><h2 class="h2" style="margin-top:14px">Related <span class="it">reads.</span></h2></div>
      <a class="btn btn--line" href="{{ route('site.blog') }}">All articles <i data-lucide="arrow-right"></i></a></div>
    <div class="acards" id="related"></div>
  </div>
</section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'blog-single'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'blog-single'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'blog-single'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script id="listing-data" type="application/json">@json($listing ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
<script src="{{ asset_v('scripts/pages/article.js') }}" defer></script>
</body>
</html>
