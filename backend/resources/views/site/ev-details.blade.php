<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Scooter details | Hazra Electrical Bike</title>
<meta name="description" content="Range, performance, battery, colours, running costs and full specifications of Hazra electric scooters.">
<link rel="canonical" href="https://hazraelectricalbike.com/ev-details.html">
<meta property="og:type" content="product"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Scooter details | Hazra Electrical Bike">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/storm.png">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('assets/hazraev.png') }}" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset_v('styles/site.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/nav.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/site-chrome.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/pages/story.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/pages/ev-details.css') }}">
<script src="https://unpkg.com/lucide@0.544.0/dist/umd/lucide.min.js" defer></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="sbar" id="sbar"></div>
<div class="cur" id="cur"></div><div class="cur-ring" id="curRing"></div>
<!-- SITE:NAV -->
@include('site.partials.nav', ['page' => 'ev-details'])
<!-- /SITE:NAV -->

<main id="main">

<!-- 01 · HERO -->
<section class="shero pd-hero" id="shero" data-label="Overview">
  <div class="shero__media"><img id="heroImg" src="{{ site_image('dynamo-hero.webp') }}" alt=""></div>
  <div class="wrap shero__in">
    <nav class="phero__crumb pd-crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><a href="{{ route('site.models') }}">Scooters</a><span>/</span><span data-m="name">Scooter</span></nav>
    <div class="kicker"><span class="tag tag--flame" data-m="tag">New</span><span data-m="line"></span></div>
    <h1 data-lines><span class="ln"><span data-m="first">Matic</span></span><span class="ln"><span><span class="it" data-m="last">S1.</span></span></span></h1>
    <div class="shero__row">
      <div class="pd-hero__stats" id="heroStats"></div>
      <div class="pd-hero__cta">
        <a class="btn btn--flame" data-ride href="{{ route('site.test-ride') }}">Book a test ride <i data-lucide="arrow-right"></i></a>
        <a class="btn pd-btn--glass" href="#highlights">Get the highlights</a>
      </div>
    </div>
  </div>
</section>

<!-- 02 · STATEMENT -->
<section class="sec--l" id="statement" data-label="Story">
  <div class="wrap"><p class="stmt" data-words>Built to go *further.* Shaped for real Indian roads, rain, traffic and the long way *home.*</p></div>
</section>

<!-- 03 · HIGHLIGHTS -->
<section class="sec sec--alt" id="highlights" data-label="Highlights">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>01</b> Key highlights</div><h2 class="h2" style="margin-top:14px">Six reasons<br>to <span class="it">ride.</span></h2></div>
      <p class="lead">The short version. Everything here is explained further down the page.</p></div>
    <div class="pd-hl" id="hl"></div>
  </div>
</section>

<!-- 04 · COLOURS -->
<section class="sec--l" id="colours" data-label="Colours">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>02</b> Colours</div><h2 class="h2" style="margin-top:14px">Pick your <span class="it">finish.</span></h2></div>
      <p class="lead">Every finish is a multi-layer paint with a clear coat that shrugs off sun and monsoon.</p></div>
    <div class="pd-col" id="col">
      <div class="pd-col__stage" id="colStage" data-cursor="Drag">
        <span class="pd-col__glow" aria-hidden="true"></span>
        <img class="pd-col__img on" alt=""><img class="pd-col__img" alt="">
        <div class="cut cut--tl"><span class="tag"><b id="colIdx">01</b>&nbsp;/&nbsp;<span id="colTot">03</span></span></div>
      </div>
      <div class="pd-col__side">
        <p class="mono">Selected finish</p>
        <h3 class="pd-col__name" id="colName" aria-live="polite">Violet</h3>
        <div class="pd-col__sw" id="colSw" role="radiogroup" aria-label="Colour"></div>
        <p class="muted" style="font-size:var(--fs-body-s)">Colours on screen are a guide. See the real paint at your nearest showroom.</p>
        <div class="ph" data-ph="Colour photos">Add one photo per colour in <b>assets/products/&lt;model&gt;/</b> and list it in <b>HZ.MODEL_DETAIL</b>. Until then every colour shows the model photo.</div>
      </div>
    </div>
  </div>
</section>

<!-- 05 · DESIGN STORY (sticky chapters) -->
<section class="sec sec--alt" id="design" data-label="Design">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>03</b> Design &amp; exterior</div><h2 class="h2" style="margin-top:14px">Built rugged.<br>Styled <span class="it">sharp.</span></h2></div>
      <p class="lead">Every line has a job: protect the rider, carry the shopping, cut through traffic and still look good parked outside.</p></div>
    <div class="chap">
      <div class="chap__media" aria-hidden="true">
        <img class="on" src="{{ site_image('dynamo-hero.webp') }}" alt="" style="object-position:50% 48%"><img src="{{ site_image('dynamo-hero-night.webp') }}" alt="" style="object-position:50% 48%"><img src="{{ asset('assets/storm.webp') }}" alt=""><img src="{{ site_image('showroom/area-05.webp') }}" alt="">
      </div>
      <div class="chap__list">
        <div class="chap__it on"><span class="chap__yr">01</span><span class="mono">Body &amp; frame</span><h3>Nothing to rattle</h3><p>A steel frame with pressed body panels and crash guards at the corners. Bumps on broken roads stay in the suspension, not in the bodywork.</p></div>
        <div class="chap__it"><span class="chap__yr">02</span><span class="mono">Comfort</span><h3>Ride all day</h3><p>A long, flat seat for two, a relaxed knee angle and hydraulic suspension front and rear. <span data-m="groundTxt"></span></p></div>
        <div class="chap__it"><span class="chap__yr">03</span><span class="mono">Lighting</span><h3>Seen at night</h3><p>Full LED headlamp, tail lamp and indicators. Bright enough for unlit roads and easy on the battery.</p></div>
        <div class="chap__it"><span class="chap__yr">04</span><span class="mono">Everyday utility</span><h3>Room for the day</h3><p><span data-m="bootTxt"></span> A front hook, USB charging for your phone and a flat floor for the gas cylinder or the vegetable bag.</p></div>
      </div>
    </div>
  </div>
</section>

<!-- 06 · PERFORMANCE -->
<section class="sec--l sec--ink pd-dark pd-perf" id="performance" data-label="Performance">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>04</b> Performance</div><h2 class="h2" style="margin-top:14px">Power you<br>can <span class="it">feel.</span></h2></div>
      <p class="lead">A hub motor with instant torque from zero. Pull away first at the signal, climb the flyover without a fight.</p></div>
    <div class="kpis pd-kpis" id="perfKpis"></div>

    <div class="pd-modes" id="modes">
      <div>
        <div class="kicker"><b>●</b> Three riding modes</div>
        <div class="pd-modes__tabs" role="tablist" aria-label="Riding mode"></div>
        <p class="pd-modes__txt" id="modeTxt" aria-live="polite"></p>
      </div>
      <div class="pd-gauge" aria-hidden="true">
        <svg viewBox="0 0 220 130"><path class="pd-gauge__bg" d="M20 120 A90 90 0 0 1 200 120"/><path class="pd-gauge__fg" id="gaugeArc" pathLength="100" d="M20 120 A90 90 0 0 1 200 120"/></svg>
        <div class="pd-gauge__read"><b id="modeSpd">0</b><span>km/h top speed</span></div>
      </div>
      <dl class="pd-modes__meta">
        <div><dt>Range in this mode</dt><dd><b id="modeKm">0</b> km</dd></div>
        <div><dt>Best for</dt><dd id="modeFor">—</dd></div>
      </dl>
    </div>
  </div>
</section>

<!-- 07 · BATTERY -->
<section class="sec--l" id="battery" data-label="Battery">
  <div class="wrap">
    <div class="split" style="align-items:center">
      <div class="story-img" data-anim="clip" style="aspect-ratio:1"><img src="{{ site_image('dynamo-hero-night.webp') }}" alt="Battery bay under the seat" data-par="8" style="object-position:50% 48%"><div class="cut cut--br"><span class="tag tag--ink">Smart BMS</span></div></div>
      <div>
        <div class="kicker"><b>05</b> Battery &amp; charging</div>
        <h2 class="h2" style="margin:14px 0 22px">Charge at <span class="it">home.</span></h2>
        <p class="lead">Plug into any 15A socket overnight. The pack lifts out, so you can charge it indoors even if you park on the street.</p>
        <div class="pd-packs" id="packToggle" role="radiogroup" aria-label="Battery"></div>
        <dl class="pd-bat" id="batSpecs"></dl>
      </div>
    </div>

    <div class="head" style="margin:clamp(56px,7vw,100px) 0 32px"><div><div class="kicker"><b>●</b> Smart BMS protection</div><h3 class="h3" style="margin-top:14px">Five quiet <span class="it">guardians.</span></h3></div>
      <p class="lead">The battery management system watches every cell, every second, and steps in before anything goes wrong.</p></div>
    <div class="pd-bms">
      <div class="card" data-anim="up"><span class="card__ico"><i data-lucide="zap"></i></span><h3>Electrical safety</h3><p>Over-charge and over-discharge cut-offs protect the cells.</p></div>
      <div class="card" data-anim="up" style="--d:.06s;--c:var(--violet)"><span class="card__ico"><i data-lucide="shield-alert"></i></span><h3>Short circuit</h3><p>Disconnects in milliseconds if a fault is detected.</p></div>
      <div class="card" data-anim="up" style="--d:.12s;--c:var(--orange)"><span class="card__ico"><i data-lucide="thermometer"></i></span><h3>Thermal safety</h3><p>Limits charge and power when the pack runs hot in summer.</p></div>
      <div class="card" data-anim="up" style="--d:.18s;--c:var(--blue)"><span class="card__ico"><i data-lucide="battery-medium"></i></span><h3>Cell health</h3><p>Balances cells so the whole pack ages evenly.</p></div>
      <div class="card" data-anim="up" style="--d:.24s;--c:var(--magenta)"><span class="card__ico"><i data-lucide="activity"></i></span><h3>Smart monitoring</h3><p>Charge level and faults shown on the dashboard.</p></div>
    </div>
  </div>
</section>

<!-- 08 · LIFESTYLE GALLERY -->
<section class="hgal" id="gallery" style="--len:3" aria-label="Everyday rides" data-label="Everyday">
  <div class="hgal__pin">
    <div class="wrap"><div class="kicker"><b>06</b> Everyday rides</div><h2 class="h2" style="margin-top:14px">Made for <span class="it">your day.</span></h2></div>
    <div class="hgal__track">
      <figure class="hgal__item"><img src="{{ site_image('dynamo-hero.webp') }}" alt="Scooter parked in morning light" loading="lazy" style="object-position:50% 48%"><figcaption>Morning commute</figcaption></figure>
      <figure class="hgal__item"><img src="{{ site_image('showroom/area-02.webp') }}" alt="Scooters on display" loading="lazy"><figcaption>College run</figcaption></figure>
      <figure class="hgal__item"><img src="{{ site_image('dynamo-hero-night.webp') }}" alt="Scooter in dark finish at dusk" loading="lazy" style="object-position:50% 48%"><figcaption>Evening return</figcaption></figure>
      <figure class="hgal__item"><img src="{{ site_image('showroom/area-07.webp') }}" alt="Showroom floor" loading="lazy"><figcaption>Weekend errands</figcaption></figure>
      <figure class="hgal__item"><img src="{{ asset('assets/storm.webp') }}" alt="Scooter on the road" loading="lazy"><figcaption>Monsoon ready</figcaption></figure>
      <figure class="hgal__item"><img src="{{ site_image('showroom/area-03.webp') }}" alt="Showroom detail" loading="lazy"><figcaption>Family rides</figcaption></figure>
    </div>
  </div>
</section>

<!-- 09 · SAVINGS CALCULATOR -->
<section class="sec--l sec--alt" id="savings" data-label="Savings">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>07</b> Running cost</div><h2 class="h2" style="margin-top:14px">What you<br><span class="it">save.</span></h2></div>
      <p class="lead">Change the numbers to match your ride. We compare this scooter with a petrol scooter doing the same kilometres.</p></div>
    <div class="pd-calc">
      <form class="fcard pd-calc__in" id="calc" onsubmit="return false">
        <label class="pd-rng"><span>Daily distance <output data-for="km"></output></span><input type="range" name="km" min="5" max="150" step="5" value="40"></label>
        <label class="pd-rng"><span>Riding days a month <output data-for="days"></output></span><input type="range" name="days" min="10" max="31" value="26"></label>
        <label class="pd-rng"><span>Petrol scooter mileage <output data-for="mil"></output></span><input type="range" name="mil" min="30" max="70" value="45"></label>
        <label class="pd-rng"><span>Petrol price <output data-for="pet"></output></span><input type="range" name="pet" min="90" max="120" value="105"></label>
        <label class="pd-rng"><span>Electricity tariff <output data-for="tar"></output></span><input type="range" name="tar" min="4" max="12" step=".5" value="8"></label>
        <label class="pd-rng"><span>Petrol scooter servicing a year <output data-for="mnt"></output></span><input type="range" name="mnt" min="2000" max="10000" step="500" value="5000"></label>
      </form>
      <div class="pd-calc__out pd-dark" aria-live="polite">
        <p class="mono">Estimated savings a year</p>
        <b class="pd-calc__big" id="svYear">₹0</b>
        <div class="pd-calc__row"><div><span>Per month</span><b id="svMonth">₹0</b></div><div><span>In 5 years</span><b id="sv5">₹0</b></div></div>
        <div class="pd-calc__bars">
          <div><span>Petrol · ₹/km</span><i><em id="barP"></em></i><b id="cpkP">0</b></div>
          <div><span><span data-m="name"></span> · ₹/km</span><i><em id="barE"></em></i><b id="cpkE">0</b></div>
        </div>
        <p class="pd-calc__note">Estimate only. Uses the selected battery's claimed energy use plus 15% charging loss and ₹1,500 a year of EV servicing.</p>
      </div>
    </div>
  </div>
</section>

<!-- 10 · SPECIFICATIONS -->
<section class="sec--l" id="specs" data-label="Specs">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>08</b> Technical specifications</div><h2 class="h2" style="margin-top:14px">Every <span class="it">number.</span></h2></div>
      <div class="pd-spec__tools"><button class="btn btn--line" type="button" id="specAll"><span>Expand all</span></button><button class="btn btn--line" type="button" id="specLink"><i data-lucide="link"></i><span>Copy spec link</span></button></div></div>
    <div class="pd-spec" id="spec"></div>
    <p class="mono" style="margin-top:20px">Prototype figures — confirm every value before launch.</p>
  </div>
</section>

<!-- 11 · HAZRA CARE (drag slider) -->
<section class="sec--l sec--ink pd-dark" id="care" data-label="Care">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>09</b> Hazra Care</div><h2 class="h2" style="margin-top:14px">Looked after,<br><span class="it">for years.</span></h2></div>
      <div class="pd-care__nav"><span class="mono">Drag to explore</span><button type="button" class="pd-care__btn" id="careP" aria-label="Previous"><i data-lucide="arrow-left"></i></button><button type="button" class="pd-care__btn" id="careN" aria-label="Next"><i data-lucide="arrow-right"></i></button></div></div>
  </div>
  <div class="pd-care" id="careVp" data-cursor="Drag">
    <div class="pd-care__track" id="careTrack">
      <article class="pd-care__it"><span class="pd-care__n">01</span><i data-lucide="badge-check"></i><h3>Warranty</h3><p id="careWarranty">Up to 3 years on lithium batteries, plus a free extra year on the frame, motor and controller when you register on the day of purchase.</p><a href="{{ route('site.warranty-registration') }}">Register your warranty <i data-lucide="arrow-up-right"></i></a></article>
      <article class="pd-care__it"><span class="pd-care__n">02</span><i data-lucide="map-pinned"></i><h3>Dealer network</h3><p>Showrooms and service points across India, with more opening every quarter.</p><a href="{{ route('site.showroom') }}">Find a showroom <i data-lucide="arrow-up-right"></i></a></article>
      <article class="pd-care__it"><span class="pd-care__n">03</span><i data-lucide="wrench"></i><h3>Service</h3><p>Trained technicians, genuine parts and service camps near you. Book online and track the job.</p><a href="{{ route('site.service-support') }}">Book a service <i data-lucide="arrow-up-right"></i></a></article>
      <article class="pd-care__it"><span class="pd-care__n">04</span><i data-lucide="file-check"></i><h3>Registration</h3><p id="careReg">We handle RTO paperwork, insurance and number plates at the showroom.</p><a href="{{ route('site.contact') }}">Ask the team <i data-lucide="arrow-up-right"></i></a></article>
      <article class="pd-care__it"><span class="pd-care__n">05</span><i data-lucide="shield-plus"></i><h3>Extended warranty</h3><p>Add up to two more years of cover on the parts that matter most.</p><a href="{{ route('site.extended-warranty') }}">See the plans <i data-lucide="arrow-up-right"></i></a></article>
    </div>
  </div>
  <div class="wrap"><div class="pd-care__bar"><i id="careBar"></i></div></div>
</section>

<!-- 12 · VARIANT & PRICE -->
<section class="sec--l" id="price" data-label="Price">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>10</b> Choose your battery</div><h2 class="h2" style="margin-top:14px">Your <span class="it" data-m="name"></span>,<br>your price.</h2></div>
      <p class="lead">Ex-showroom prices. On-road price depends on your city, insurance and registration.</p></div>
    <div class="pd-var">
      <div class="pd-var__list" id="varList" role="radiogroup" aria-label="Battery variant"></div>
      <aside class="pd-var__sum card card--ink pd-dark">
        <p class="mono">Your selection</p>
        <h3 class="h4" id="sumName" style="margin:10px 0 4px"></h3>
        <p id="sumSub"></p>
        <b class="pd-var__price" id="sumPrice">₹0</b>
        <p>EMI from <b id="sumEmi" style="color:#f3efe7">₹0</b>/month · 24 months · indicative</p>
        <ul class="ticks" id="sumTicks" style="margin:18px 0 24px"></ul>
        <div class="phero__cta"><a class="btn btn--flame" data-ride href="{{ route('site.test-ride') }}">Book a test ride <i data-lucide="arrow-right"></i></a><a class="btn fin__line" href="#enquire">Get on-road price</a></div>
      </aside>
    </div>
  </div>
</section>

<!-- 13 · FINAL CTA -->
<section class="fin" id="final" data-label="Test ride">
  <div class="fin__pin">
    <div class="fin__img"><img id="finImg" src="{{ asset('assets/storm.webp') }}" alt="" loading="lazy"></div>
    <div class="fin__txt wrap">
      <div class="kicker"><b>●</b> Free · 20 minutes · no obligation</div>
      <h2 class="fin__h"><span class="ln"><span>Feel it</span></span><span class="ln"><span><span class="it">yourself.</span></span></span></h2>
      <div class="fin__cta"><a class="btn btn--flame" data-ride href="{{ route('site.test-ride') }}">Book a free test ride <i data-lucide="arrow-right"></i></a><a class="btn fin__line" href="{{ route('site.showroom') }}">Find a showroom</a></div>
    </div>
  </div>
</section>

<!-- 14 · ENQUIRY -->
<section class="sec--l sec--alt" id="enquire" data-label="Enquire">
  <div class="wrap split">
    <div class="stickyc">
      <div class="kicker"><b>11</b> Enquire</div>
      <h2 class="h2" style="margin:14px 0 22px">Talk to <span class="it">us.</span></h2>
      <p class="lead">Leave your number and the nearest showroom will call with the on-road price, offers and finance options.</p>
      <ul class="ticks" style="margin-top:22px"><li>Call back within one working day</li><li>Exchange and finance help</li><li>No spam, ever</li></ul>
    </div>
    <div>
      <form class="fcard" id="enqForm" data-form="/api/enquiries" data-done="#enqDone" novalidate data-anim="up">
        <input type="hidden" name="model_id" id="enqModel">
        <div class="fgrid">
          <label class="fld"><span>Name <em>*</em></span><input name="name" required data-v="name" autocomplete="name"></label>
          <label class="fld"><span>Mobile <em>*</em></span><input name="mobile" required data-v="mobile" inputmode="numeric" maxlength="10" autocomplete="tel-national" placeholder="10-digit number"></label>
          <label class="fld"><span>City <em>*</em></span><input name="city" required autocomplete="address-level2"></label>
          <label class="fld"><span>PIN code</span><input name="pin" data-v="pin" inputmode="numeric" maxlength="6" autocomplete="postal-code"></label>
          <label class="fld full"><span>Battery</span><select name="variant" id="enqVar"></select></label>
          <div class="fld full"><span>I'd like</span>
            <div class="pills"><label><input type="radio" name="interest" value="price" checked><span>On-road price</span></label><label><input type="radio" name="interest" value="finance"><span>Finance / EMI</span></label><label><input type="radio" name="interest" value="exchange"><span>Exchange</span></label><label><input type="radio" name="interest" value="dealer"><span>Dealership</span></label></div></div>
          <label class="cb full"><input type="checkbox" name="consent" required data-msg="Please agree so we can call you."><span>I agree to be contacted about my enquiry. See the <a href="{{ route('site.privacy') }}">privacy policy</a>.</span></label>
        </div>
        <div class="factions" style="margin-top:22px"><button class="btn btn--ink" type="submit"><span class="spin" aria-hidden="true"></span>Send enquiry <i data-lucide="arrow-right"></i></button></div>
      </form>
      <div class="fcard done" id="enqDone" hidden><span class="done__ic"><i data-lucide="phone-call"></i></span><h3>We'll call you</h3><p>Thanks. Your nearest showroom will call within one working day.</p><div data-proto></div><button class="btn btn--line" type="button" data-reset="#enqForm">Send another</button></div>
    </div>
  </div>
</section>

<!-- 15 · MORE MODELS -->
<section class="sec--l" id="more" data-label="More models">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>12</b> Keep exploring</div><h2 class="h2" style="margin-top:14px">More <span class="it">scooters.</span></h2></div>
      <a class="btn btn--line" href="{{ route('site.models') }}">All scooters <i data-lucide="arrow-right"></i></a></div>
    <div class="g3" id="moreList"></div>
  </div>
</section>
</main>

<!-- reading progress -->
<nav class="pd-prog" id="prog" aria-label="On this page">
  <span class="pd-prog__name" data-m="name"></span>
  <span class="pd-prog__sec" id="progSec">Overview</span>
  <span class="pd-prog__pct"><b id="progPct">0</b>%</span>
  <a class="pd-prog__go" data-ride href="{{ route('site.test-ride') }}">Test ride <i data-lucide="arrow-up-right"></i></a>
</nav>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'ev-details'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'ev-details'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'ev-details'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script src="{{ asset_v('scripts/pages/ev-details.js') }}" defer></script>
</body>
</html>
