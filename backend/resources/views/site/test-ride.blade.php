<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Book a Free Test Ride | Hazra Electrical Bike</title>
<meta name="description" content="Book a free Hazra electric scooter test ride: enter your PIN code, choose a nearby showroom, pick a model and a time slot.">
<link rel="canonical" href="https://hazraelectricalbike.com/test-ride.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Book a Free Test Ride | Hazra Electrical Bike">
<meta property="og:description" content="Book a free Hazra electric scooter test ride: enter your PIN code, choose a nearby showroom, pick a model and a time slot.">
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
@include('site.partials.nav', ['page' => 'test-ride'])
<!-- /SITE:NAV -->

<main id="main">
<section class="phero" style="padding-bottom:var(--sec-s)">
  <div class="wrap">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><span aria-current="page">Test Ride</span></nav>
    <div class="phero__top">
      <h1 data-lines><span class="ln"><span>Book a free</span></span><span class="ln"><span><span class="it">test ride.</span></span></span></h1>
      <div class="phero__side" data-anim="up"><p>Pick a showroom near you, choose a scooter and a time. Free, about 20 minutes, no obligation.</p>
        <div class="legend"><span><i data-lucide="clock"></i> 2 minutes to book</span><span><i data-lucide="badge-indian-rupee"></i> Free</span><span><i data-lucide="shield-check"></i> No spam</span></div></div>
    </div>
  </div>
</section>

<section class="sec" style="padding-top:0" id="book">
  <div class="wrap tr">
    <div>
      <ol class="stepper" id="stepper" style="--n:6" aria-label="Booking progress">
        <li><button type="button" data-go="1">01 <span>PIN code</span></button></li><li><button type="button" data-go="2">02 <span>Showroom</span></button></li><li><button type="button" data-go="3">03 <span>Scooter</span></button></li>
        <li><button type="button" data-go="4">04 <span>Date &amp; time</span></button></li><li><button type="button" data-go="5">05 <span>Your details</span></button></li><li><button type="button" data-go="6" disabled>06 <span>Confirmed</span></button></li>
      </ol>
      <form id="trForm" novalidate>
        <!-- STEP 1 -->
        <fieldset class="panel fcard" data-step="1" aria-labelledby="s1h">
          <div class="panel__h"><h2 id="s1h">Where are you?</h2><span class="mono">Step 1 of 5</span></div>
          <p class="muted" style="margin-bottom:18px">Enter your 6-digit PIN code and we'll list showrooms that offer test rides near you.</p>
          <div class="fgrid">
            <label class="fld"><span>PIN code <em>*</em></span><input id="trPin" name="pin" inputmode="numeric" maxlength="6" required data-v="pin" autocomplete="postal-code" placeholder="e.g. 713103"></label>
            <div class="fld"><span>&nbsp;</span><button class="btn btn--ink" type="button" id="findBtn" style="min-height:52px;justify-content:center">Find showrooms <i data-lucide="search"></i></button></div>
          </div>
          <button class="btn btn--line" type="button" id="geoBtn" style="margin-top:12px"><i data-lucide="locate-fixed"></i> Use my location</button>
          <p class="mono" id="s1status" aria-live="polite" style="margin-top:16px"></p>
          <div id="s1none" hidden></div>
        </fieldset>
        <!-- STEP 2 -->
        <fieldset class="panel" data-step="2" aria-labelledby="s2h">
          <div class="panel__h"><h2 id="s2h">Choose a showroom</h2><span class="mono" id="s2meta"></span></div>
          <div class="opts" id="showroomOpts" style="grid-template-columns:repeat(auto-fill,minmax(280px,1fr))"></div>
          <div class="panel__nav"><button class="btn btn--line" type="button" data-back>← Back</button><button class="btn btn--flame" type="button" data-next>Continue <i data-lucide="arrow-right"></i></button></div>
        </fieldset>
        <!-- STEP 3 -->
        <fieldset class="panel" data-step="3" aria-labelledby="s3h">
          <div class="panel__h"><h2 id="s3h">Pick your scooter</h2><a class="mono" href="{{ route('site.models') }}" target="_blank" style="color:var(--flame)">Compare all models ↗</a></div>
          <div class="opts" id="modelOpts" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))"></div>
          <div class="panel__nav"><button class="btn btn--line" type="button" data-back>← Back</button><button class="btn btn--flame" type="button" data-next>Continue <i data-lucide="arrow-right"></i></button></div>
        </fieldset>
        <!-- STEP 4 -->
        <fieldset class="panel fcard" data-step="4" aria-labelledby="s4h">
          <div class="panel__h"><h2 id="s4h">When suits you?</h2><span class="mono">IST · Asia/Kolkata</span></div>
          <div class="fld"><span>Date <em>*</em></span><div class="dates" id="dates" role="radiogroup" aria-label="Date"></div></div>
          <div class="fld" style="margin-top:14px"><span>Time <em>*</em></span><div class="slots" id="slots" role="radiogroup" aria-label="Time slot"></div></div>
          <p class="note note--info" id="slotNote" style="margin-top:16px" hidden></p>
          <div class="panel__nav"><button class="btn btn--line" type="button" data-back>← Back</button><button class="btn btn--flame" type="button" data-next>Continue <i data-lucide="arrow-right"></i></button></div>
        </fieldset>
        <!-- STEP 5 -->
        <fieldset class="panel fcard" data-step="5" aria-labelledby="s5h">
          <div class="panel__h"><h2 id="s5h">Your details</h2><span class="mono">Step 5 of 5</span></div>
          <div class="fgrid">
            <label class="fld"><span>Full name <em>*</em></span><input name="name" required data-v="name" autocomplete="name"></label>
            <label class="fld"><span>Mobile number <em>*</em></span><input name="mobile" type="tel" inputmode="numeric" maxlength="13" required data-v="mobile" autocomplete="tel"></label>
            <label class="fld"><span>Email <em>*</em></span><input name="email" type="email" required autocomplete="email"></label>
            <label class="fld"><span>City <em>*</em></span><input name="city" required minlength="2" autocomplete="address-level2"></label>
            <label class="fld"><span>PIN code <em>*</em></span><input name="pin2" inputmode="numeric" maxlength="6" required data-v="pin" autocomplete="postal-code"></label>
            <div class="fld"><span>Preferred contact <em>*</em></span><div class="pills"><label><input type="radio" name="contact_via" value="call" checked required><span><i data-lucide="phone"></i>Call</span></label><label><input type="radio" name="contact_via" value="whatsapp"><span><i data-lucide="message-circle"></i>WhatsApp</span></label><label><input type="radio" name="contact_via" value="email"><span><i data-lucide="mail"></i>Email</span></label></div></div>
            <label class="fld full"><span>Message (optional)</span><textarea name="message" maxlength="500" style="min-height:90px" placeholder="Anything the showroom should know?"></textarea></label>
            <label class="cb full"><input type="checkbox" name="consent" required data-msg="Please agree so the showroom can contact you."> I agree that Hazra and the selected showroom may contact me about this test ride. I'll carry a valid driving licence (not needed for licence-free models).</label>
          </div>
          <div class="panel__nav"><button class="btn btn--line" type="button" data-back>← Back</button><button class="btn btn--flame" type="submit" id="confirmBtn">Confirm booking <i data-lucide="check"></i></button></div>
        </fieldset>
      </form>
      <!-- STEP 6 -->
      <section class="panel fcard" data-step="6" id="trDone" aria-labelledby="s6h" tabindex="-1">
        <div class="done" style="padding-top:10px"><span class="done__ic"><i data-lucide="calendar-check"></i></span><h3 id="s6h">You're booked in</h3><p id="doneMsg"></p></div>
        <div data-proto></div>
        <dl class="dl" id="doneList"></dl>
        <div class="factions" style="margin-top:22px;justify-content:center"><button class="btn btn--ink" type="button" id="icsBtn"><i data-lucide="calendar-plus"></i> Add to calendar</button><a class="btn btn--line" id="doneDir" href="#" target="_blank" rel="noopener"><i data-lucide="navigation"></i> Directions</a><button class="btn btn--line" type="button" id="againBtn">Book another</button></div>
      </section>
    </div>
    <aside class="tr__sum" aria-label="Your booking">
      <div class="card" id="sumCard"><button type="button" class="mono" id="sumTgl" style="display:flex;justify-content:space-between;width:100%;color:var(--ink)">Your booking <i data-lucide="chevrons-up-down"></i></button><dl class="dl" id="sum" style="margin-top:14px"></dl></div>
      <div class="card card--ink" style="--bg:var(--paper)"><h3>Need help booking?</h3><p style="margin-bottom:14px">Call or WhatsApp and we'll book it for you.</p><div class="ccard__act"><a href="tel:+919829016542" style="border-color:#f3efe733"><i data-lucide="phone"></i>Call</a><a href="https://wa.me/919829016542?text=I%27d%20like%20to%20book%20a%20test%20ride" target="_blank" rel="noopener" style="border-color:#f3efe733"><i data-lucide="message-circle"></i>WhatsApp</a></div></div>
    </aside>
  </div>
</section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'test-ride'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'test-ride'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'test-ride'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script src="{{ asset_v('scripts/locator.js') }}" defer></script>
<script src="{{ asset_v('scripts/pages/test-ride.js') }}" defer></script>
</body>
</html>
