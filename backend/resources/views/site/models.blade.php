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
<title>Models — Hazra Electrical Bike</title>
<meta name="description" content="Every Hazra electric scooter in one place. Search in plain words — like “under 40000 best battery” — filter by budget, range, speed and battery, and watch each model in motion.">
<link rel="icon" href="{{ asset('assets/hazraev.png') }}" type="image/png">
<link rel="canonical" href="https://hazraelectricalbike.com/models.html">
<meta property="og:title" content="Models — Hazra Electrical Bike">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/scutie_light.webp">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<script src="https://unpkg.com/lucide@0.544.0/dist/umd/lucide.min.js"></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js"></script>
<link rel="stylesheet" href="{{ asset_v('styles/pages/models.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/bento-glass.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/nav.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/site-chrome.css') }}">
<link rel="preload" href="{{ asset('assets/storm.png') }}" as="image">
</head>
<body>

<div class="sbar" id="sbar"></div>
<div class="cur" id="cur"></div><div class="cur-ring" id="curRing"></div>

<!-- ══════════ NAV (same as index.html; links point back to the home sections) ══════════ -->
<!-- SITE:NAV -->
@include('site.partials.nav', ['page' => 'models'])
<!-- /SITE:NAV -->

<main>
<!-- ══════════ HERO — the turntable dial ══════════
     A speedometer dial whose arc shows the current model's range,
     an orbiting ring of model names, and the scooter cutout that
     follows the cursor. Auto-cycles; arrows or drag to switch. -->
<section class="mh" id="top">
  <div class="mh__ghost" id="ghost" aria-hidden="true">Lineup · Lineup · Lineup</div>
  <div class="wrap mh__grid">
    <div class="mh__copy">
      <p class="kicker"><b>●</b> The Hazra lineup · 2026</p>
      <h1 class="mh__title">
        <span class="ln"><span style="--i:0">Every road</span></span>
        <span class="ln"><span style="--i:1">has <span class="it grad">its own</span></span></span>
        <span class="ln"><span style="--i:2">Hazra.</span></span>
      </h1>
      <p class="mh__lead" data-anim="up" style="--d:.5s">Ten electric scooters, from licence-free campus runners to 200&nbsp;km highway cruisers. Tell the search what you need in plain words, and it lines up the best match first.</p>
      <div class="mh__facts" data-anim="up" style="--d:.6s">
        <div><b id="fCount">10</b><small>Models</small></div>
        <div><b id="fFrom">₹35k</b><small>Starting price</small></div>
        <div><b>200<span style="font-size:.5em">KM</span></b><small>Top range</small></div>
      </div>
      <div class="mh__cta" data-anim="up" style="--d:.7s">
        <a class="btn btn--ink" href="#lineup"><span>Browse all models</span><i data-lucide="arrow-down"></i></a>
        <button class="btn btn--line" type="button" id="askBtn"><i data-lucide="sparkles"></i><span>Ask the search</span></button>
      </div>
    </div>

    <div class="mh__stage" id="stage" aria-roledescription="carousel" aria-label="Model showcase">
      <span class="mh__hint"><i></i>Move your cursor · drag to switch</span>
      <div class="mh__disc" id="disc"></div>
      <div class="mh__wash" id="wash"></div>
      <svg class="mh__dial" viewBox="0 0 500 500" aria-hidden="true">
        <defs><linearGradient id="mgrad" x1="0" x2="1"><stop offset="0" stop-color="#7b2ff7"/><stop offset=".5" stop-color="#f0532b"/><stop offset="1" stop-color="#f7941d"/></linearGradient></defs>
        <g id="ticks"></g>
        <circle class="trk" cx="250" cy="250" r="232" stroke-dasharray="1093 1458" transform="rotate(135 250 250)"/>
        <circle class="arc" id="arc" cx="250" cy="250" r="232" stroke-dasharray="1093 1458" stroke-dashoffset="1093" transform="rotate(135 250 250)"/>
        <g class="mh__needle" id="needle"><circle cx="250" cy="18" r="7" fill="var(--flame)"/></g>
      </svg>
      <svg class="mh__orbit" viewBox="0 0 500 500" aria-hidden="true">
        <defs><path id="orb" d="M250,250 m-196,0 a196,196 0 1,1 392,0 a196,196 0 1,1 -392,0"/></defs>
        <text><textPath href="#orb" id="orbTxt"></textPath></text>
      </svg>
      <div class="mh__shadow"></div>
      <div class="mh__bike" id="bike" data-depth="22"><img id="bikeImg" src="data:image/svg+xml,%3Csvg%20xmlns='http://www.w3.org/2000/svg'/%3E" alt="" draggable="false" onerror="this.onerror=null;this.src='{{ asset('assets/storm.png') }}'"></div>
      <div class="mh__read mh__read--a" data-depth="40"><b id="rRange">120</b><small>km · range</small></div>
      <div class="mh__read mh__read--b" data-depth="-30"><b id="rSpeed">55</b><small>km/h · top speed</small></div>
      <div class="mh__read mh__read--c" data-depth="34"><b id="rPrice">₹61k</b><small>starting price</small></div>
      <div class="mh__sw">
        <button type="button" id="hPrev" aria-label="Previous model"><i data-lucide="arrow-left"></i></button>
        <div class="mh__name" aria-live="polite"><a href="#lineup" id="hGo"><b id="hName">Matic S1</b><small id="hIdx">01 / 10 · VIEW ↓</small></a></div>
        <button type="button" id="hNext" aria-label="Next model"><i data-lucide="arrow-right"></i></button>
      </div>
    </div>
  </div>

  <div class="tick" aria-hidden="true"><div class="tick__in" id="tick"></div></div>
</section>

@if (!empty($featured) && count($featured))
<!-- ══════════ FEATURED — live from the product catalogue ══════════ -->
<style>
  .freal{padding:clamp(40px,6vw,88px) 0}
  .freal__head{margin-bottom:28px}
  .freal__grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
  @media(max-width:860px){.freal__grid{grid-template-columns:1fr}}
  .frc{display:flex;flex-direction:column;border-radius:20px;overflow:hidden;background:rgba(127,127,127,.06);border:1px solid rgba(127,127,127,.16);text-decoration:none;color:inherit;transition:transform .5s var(--ease,ease),box-shadow .5s}
  .frc:hover{transform:translateY(-6px);box-shadow:0 24px 48px -24px rgba(0,0,0,.4)}
  .frc__media{aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:rgba(127,127,127,.08)}
  .frc__media img{width:100%;height:100%;object-fit:contain;padding:18px}
  .frc__body{padding:18px 20px 22px;display:flex;flex-direction:column;gap:4px}
  .frc__tag{font-size:12px;letter-spacing:.08em;text-transform:uppercase;opacity:.6}
  .frc__name{font-size:22px;font-weight:700;letter-spacing:-.01em}
  .frc__meta{display:flex;flex-wrap:wrap;gap:14px;font-size:13px;opacity:.75;margin-top:4px}
  .frc__price{margin-top:10px;font-weight:600;color:var(--flame,#f0532b)}
</style>
<section class="freal" id="featured">
  <div class="wrap">
    <div class="freal__head">
      <p class="kicker" data-anim="up"><b>★</b> — Featured</p>
      <h2 class="h2" data-anim="up" style="--d:.08s">Our <span class="it">flagship</span> scooters</h2>
    </div>
    <div class="freal__grid">
      @foreach ($featured as $p)
        @php
          $cover = $p->cutout ?: collect($p->images)->first();   // background-free cut-out when there is one
          $range = $p->specs['Range'] ?? null;
          $load = $p->specs['Max Load'] ?? null;
        @endphp
        <a class="frc" href="#lineup" data-anim="up" style="--d:{{ 0.08 + $loop->index * 0.08 }}s">
          <div class="frc__media">
            @if ($cover)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($cover) }}" alt="{{ $p->name }}" loading="lazy">@endif
          </div>
          <div class="frc__body">
            <span class="frc__tag">{{ $p->category?->name }}</span>
            <span class="frc__name">{{ $p->name }}</span>
            <div class="frc__meta">
              @if ($range)<span>{{ $range }}</span>@endif
              @if ($load)<span>{{ $load }} load</span>@endif
            </div>
            <span class="frc__price">@if ($p->show_price && $p->price !== null)From ₹{{ number_format((float) $p->price) }} <small style="font-weight:400;opacity:.7">ex-showroom</small>@else Price on request @endif</span>
          </div>
        </a>
      @endforeach
    </div>
  </div>
</section>
@endif

<!-- ══════════ LINEUP — smart search + filters + grid ══════════ -->
<section class="ml" id="lineup">
  <div class="wrap">
    <div class="head">
      <div>
        <p class="kicker" data-anim="up"><b>01</b> — The whole lineup</p>
        <h2 class="h2" data-anim="up" style="--d:.08s">Find <span class="it">your</span> match</h2>
      </div>
      <p class="lead" data-anim="up" style="--d:.16s">Type it the way you'd say it: <b>“under 40000 best battery scooter”</b>, <b>“no licence for college”</b>, <b>“fastest 150 km lithium”</b>. Hover a card to watch it ride; tap 360° to spin it.</p>
    </div>

    <div class="finder" id="finder">
      <div class="finder__bar">
        <label class="sbox">
          <i data-lucide="search"></i>
          <input id="q" type="search" placeholder=" " autocomplete="off" spellcheck="false" aria-label="Search scooters, e.g. under 40000 best battery scooter" aria-describedby="intent">
          <span class="sbox__ph" id="ph" aria-hidden="true"></span>
          <button class="sbox__x" type="button" id="qClear" aria-label="Clear search"><i data-lucide="x"></i></button>
        </label>
        <div class="sortsel"><i data-lucide="arrow-up-down"></i>
          <select id="sort" aria-label="Sort by">
            <option value="featured">Featured</option>
            <option value="rating">Rating: high → low</option>
            <option value="price-asc">Price: low → high</option>
            <option value="price-desc">Price: high → low</option>
            <option value="range">Longest range</option>
            <option value="battery">Biggest battery</option>
            <option value="speed">Fastest</option>
          </select>
        </div>
        <button class="fbtn" type="button" id="fBtn" aria-expanded="false" aria-controls="fpanel"><i data-lucide="sliders-horizontal"></i><span>Filters</span><em id="fCountBadge">0</em></button>
      </div>

      <div class="fpanel" id="fpanel"><div>
        <div class="fpanel__in">
          <div class="fgrp fgrp--wide"><h5>Ride type</h5><div class="opts" data-key="cat" id="optCat"></div></div>
          <div class="fgrp"><h5>Budget <output id="oBudget">Any</output></h5>
            <div class="rng" id="rngPrice"><div class="rng__trk"></div><div class="rng__fill" id="rngFill"></div>
              <input type="range" id="pMin" min="30000" max="110000" step="1000" value="30000" aria-label="Minimum price">
              <input type="range" id="pMax" min="30000" max="110000" step="1000" value="110000" aria-label="Maximum price"></div></div>
          <div class="fgrp"><h5>Minimum range <output id="oRange">Any</output></h5>
            <div class="rng"><div class="rng__trk"></div><div class="rng__fill" id="rngFill2" style="left:0"></div>
              <input type="range" id="rMin" min="0" max="200" step="10" value="0" aria-label="Minimum range in km"></div></div>
          <div class="fgrp"><h5>Battery</h5><div class="opts" data-key="bat">
            <button type="button" data-v="" class="on">Any</button><button type="button" data-v="li">Lithium-ion</button><button type="button" data-v="gr">Graphene</button></div></div>
          <div class="fgrp"><h5>Top speed</h5><div class="opts" data-key="spd">
            <button type="button" data-v="" class="on">Any</button><button type="button" data-v="low">≤25 · no licence</button><button type="button" data-v="mid">45–55</button><button type="button" data-v="high">60+</button></div></div>
          <div class="fgrp"><h5>Rating</h5><div class="opts" data-key="rate">
            <button type="button" data-v="" class="on">Any</button><button type="button" data-v="4.5">4.5★ +</button><button type="button" data-v="4.8">4.8★ +</button></div></div>
          <div class="fpanel__foot">
            <button class="lnk" type="button" id="fReset"><i data-lucide="rotate-ccw"></i>Reset all</button>
            <button class="btn btn--flame" type="button" id="fApply"><span id="fShow">Show 10 scooters</span><i data-lucide="arrow-right"></i></button>
          </div>
        </div>
      </div></div>

      <div class="intent" id="intent" aria-live="polite"></div>
    </div>

    <div class="ml__meta">
      <p class="ml__count"><b id="count">10</b> of <span id="total">10</span> scooters</p>
      <p class="kicker" id="sortNote">Featured order</p>
    </div>

    <div class="mgrid" id="grid">
      <div class="empty" id="empty">
        <div class="empty__ic"><i data-lucide="search-x"></i></div>
        <h3>No exact match</h3>
        <p id="emptyMsg">Nothing fits every condition. Loosen one of them, or try one of these:</p>
        <div class="ideas" id="emptyIdeas"></div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ MATCH — persona shortcuts ══════════ -->
<section class="match" id="match">
  <div class="wrap">
    <div class="head">
      <div>
        <p class="kicker" data-anim="up"><b>02</b> — Not sure where to start?</p>
        <h2 class="h2" data-anim="up" style="--d:.08s">Start <span class="it">with</span> you</h2>
      </div>
      <p class="lead" data-anim="up" style="--d:.16s">Pick the rider that sounds like you. We'll type the search for you and line up the best-rated scooters first.</p>
    </div>
    <div class="match__grid" id="personas"></div>
  </div>
</section>

<!-- ══════════ STILL DECIDING ══════════ -->
<section class="decide">
  <div class="wrap">
    <div class="decide__box" data-anim="scale">
      <div>
        <p class="kicker" style="color:#ffffff99"><b>03</b> — Still deciding?</p>
        <h2 class="h2" style="margin-top:16px">Ride it <span class="it grad">before</span> you pick</h2>
        <p>Book a free test ride at your nearest dealer. Thirty minutes on the real road tells you more than any spec sheet.</p>
      </div>
      <div class="decide__acts">
        <a class="btn btn--flame" href="{{ route('site.index') }}#ride"><span>Book a test ride</span><i data-lucide="arrow-up-right"></i></a>
        <a class="btn btn--line" href="{{ route('site.showroom') }}"><i data-lucide="map-pin"></i><span>Find a dealer</span></a>
      </div>
    </div>
  </div>
</section>
</main>

<!-- ══════════ FOOTER ══════════ -->
<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'models'])
<!-- /SITE:FOOT -->

<!-- ══════════ FLOATING ACTION DOCK ══════════ -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'models'])
<!-- /SITE:DOCK -->

@include('site.partials.api', ['page' => 'models'])
<script src="{{ asset_v('scripts/chrome.js') }}"></script>
<script id="models-data" type="application/json">@json($models ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
@if (!empty($models) && count($models))
{{-- DB catalogue only (absent in html/website): show product photos whole (no-crop rule) and style the
     colour picker that swaps each card's photo (public/scripts/models.js pickColour). --}}
<style>
  .grid--live .mc__poster{object-fit:contain;padding:7% 6% 9%;transition:opacity .18s ease,transform 1s var(--ease),filter .6s}
  .grid--live .mc:not(.vid-on):hover .mc__poster{transform:scale(1.03)}
  .mc__poster--out{opacity:0!important}
  .sw-wrap{display:flex;align-items:center;gap:10px;margin-left:auto}
  .sw__name{font:500 12px var(--sans);color:var(--ink-2);text-transform:capitalize;white-space:nowrap}
  .grid--live .sw{gap:8px}
  .grid--live .sw button{width:22px;height:22px;cursor:pointer;box-shadow:inset 0 0 0 1px rgba(0,0,0,.16),0 0 0 1px var(--rule)}
  .grid--live .sw button.on{transform:scale(1.12);box-shadow:inset 0 0 0 1px rgba(0,0,0,.16),0 0 0 2px var(--card),0 0 0 3.5px var(--ink)}
  .grid--live .sw button:hover{transform:scale(1.12)}
  .grid--live .sw button:focus-visible{outline:2px solid var(--ink);outline-offset:4px}
</style>
@endif
<script src="{{ asset_v('scripts/models.js') }}"></script>
</body>
</html>
