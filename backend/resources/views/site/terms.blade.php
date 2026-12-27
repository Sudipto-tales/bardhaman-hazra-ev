<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Terms &amp; Conditions | Hazra Electrical Bike</title>
<meta name="description" content="Terms and conditions of Hazra Electrical Bike.">
<link rel="canonical" href="https://hazraelectricalbike.com/terms.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Terms &amp; Conditions | Hazra Electrical Bike">
<meta property="og:description" content="Terms and conditions of Hazra Electrical Bike.">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/scutie_light.webp">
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
@include('site.partials.nav', ['page' => 'terms'])
<!-- /SITE:NAV -->

<main id="main">
<section class="phero">
  <div class="wrap" style="max-width:900px">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><span aria-current="page">Terms &amp; Conditions</span></nav>
    <h1 data-lines><span class="ln"><span>Terms &amp; Conditions</span></span></h1>
    <div class="ph" data-ph="Legal text to be supplied by Hazra" style="margin-top:30px">The Terms &amp; Conditions text has not been provided yet. It must be written or approved by Hazra's legal team before launch — it is deliberately left empty rather than invented.</div>
    <p class="lead" style="margin-top:24px">Questions in the meantime? Write to <a href="mailto:info@hazraev.com" style="color:var(--flame)">info@hazraev.com</a>.</p>
  </div>
</section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'terms'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'terms'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'terms'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
</body>
</html>
