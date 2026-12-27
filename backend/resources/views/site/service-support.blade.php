<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Service &amp; Support | Hazra Electrical Bike</title>
<meta name="description" content="Book a service, find your nearest Hazra service centre by PIN code, check warranty cover and request a callback from the Hazra support team.">
<link rel="canonical" href="https://hazraelectricalbike.com/service-support.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Service &amp; Support | Hazra Electrical Bike">
<meta property="og:description" content="Book a service, find a service centre and get support for your Hazra scooter.">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/showroom/area-03.webp">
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
@include('site.partials.nav', ['page' => 'service-support'])
<!-- /SITE:NAV -->

<main id="main">
<!-- ══════════ HERO ══════════ -->
<section class="phero">
  <div class="wrap">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><span>Service</span><span>/</span><span aria-current="page">Service &amp; Support</span></nav>
    <div class="phero__top">
      <h1 data-lines><span class="ln"><span>Care that</span></span><span class="ln"><span><span class="it">stays</span> after</span></span><span class="ln"><span>the sale.</span></span></h1>
      <div class="phero__side" data-anim="up">
        <p>Book a service, find the nearest centre, check what your warranty covers or talk to a person. Everything for owning a Hazra, in one place.</p>
        <div class="phero__cta"><a class="btn btn--flame" href="#request">Book a service <i data-lucide="arrow-right"></i></a><a class="btn btn--line" href="#centres">Find a centre</a></div>
      </div>
    </div>
    <div class="phero__plate" data-anim="rise">
      <img src="{{ site_image('showroom/area-03.webp') }}" alt="Hazra showroom service area" data-par="6">
      <div class="cut cut--tl"><span class="tag tag--ink"><i data-lucide="wrench"></i>Authorised service</span></div>
      <div class="phero__stats"><div><b>1 YR</b><span>Standard cover</span></div><div><b>3 YRS</b><span>Lithium battery</span></div><div><b>+1 YR</b><span>Free extended*</span></div></div>
      <div class="cut cut--br"><a class="rbtn" href="#warranty" aria-label="See warranty cover"><i data-lucide="arrow-down"></i></a></div>
    </div>
  </div>
</section>

<!-- ══════════ QUICK HELP ══════════ -->
<section class="sec" aria-label="Quick help">
  <div class="wrap g4">
    <a class="card card--hov" href="#request" data-anim="up"><span class="card__ico"><i data-lucide="calendar-check"></i></span><h3>Book a service</h3><p>Pick a centre and tell us what's wrong.</p></a>
    <a class="card card--hov" href="{{ route('site.warranty-registration') }}" data-anim="up" style="--d:.06s;--c:var(--violet)"><span class="card__ico"><i data-lucide="badge-check"></i></span><h3>Register warranty</h3><p>Activate free cover on purchase day.</p></a>
    <a class="card card--hov" href="{{ route('site.warranty-policy') }}#check" data-anim="up" style="--d:.12s;--c:var(--blue)"><span class="card__ico"><i data-lucide="search-check"></i></span><h3>Check warranty</h3><p>See your cover and expiry dates.</p></a>
    <a class="card card--hov" href="#roadside" data-anim="up" style="--d:.18s;--c:var(--magenta)"><span class="card__ico"><i data-lucide="life-buoy"></i></span><h3>Roadside help</h3><p>Stuck on the road? Call us.</p></a>
  </div>
</section>

<!-- ══════════ WARRANTY OVERVIEW ══════════ -->
<section class="sec sec--alt" id="warranty">
  <div class="wrap split">
    <div class="stickyc">
      <div class="kicker"><b>01</b> Warranty overview</div>
      <h2 class="h2" style="margin:14px 0 18px" data-lines><span class="ln"><span>How long</span></span><span class="ln"><span>you're <span class="it">covered.</span></span></span></h2>
      <p class="lead">Standard cover starts on your purchase date. Register on the day of purchase to unlock a free extra year on chassis, motor and controller — then buy more years if you want them.</p>
      <div class="phero__cta" style="margin-top:24px"><a class="btn btn--ink" href="{{ route('site.warranty-policy') }}">Read the policy <i data-lucide="arrow-right"></i></a><a class="btn btn--line" href="{{ route('site.warranty-registration') }}">Register now</a></div>
    </div>
    <div class="card" data-anim="up">
      <div class="legend" style="margin-bottom:22px"><span><i></i>Standard</span><span><i class="x"></i>Free extended</span><span><i class="p"></i>Paid extension</span></div>
      <div class="wbars" data-wbars></div>
      <p class="muted" style="font-size:var(--fs-meta);margin-top:20px">*Free extended warranty up to 1 year, as per prevailing company policy, only when registered on the purchase day. Paid extension: chassis, motor and controller only.</p>
    </div>
  </div>
</section>

<!-- ══════════ FREE SERVICING ══════════ -->
<section class="sec">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>02</b> Free servicing</div><h2 class="h2" style="margin-top:14px">Free <span class="it">services.</span></h2></div>
      <p class="lead">Your scooter's free service visits are listed in the owner's manual handed over at delivery. Bring the manual and invoice to any authorised centre.</p></div>
    <div class="g3">
      <div class="card" data-anim="up"><span class="card__ico"><i data-lucide="clipboard-check"></i></span><h3>What a service visit includes</h3><ul class="ticks"><li>Brake, tyre and suspension check</li><li>Battery health and charger check</li><li>Electrical connections and lights</li><li>Software / controller diagnostics</li></ul></div>
      <div class="card" data-anim="up" style="--d:.08s"><span class="card__ico" style="--c:var(--violet)"><i data-lucide="calendar-clock"></i></span><h3>Free service schedule</h3>
        <div class="ph" data-ph="Supply from Hazra service manual">Number of free services and their intervals (km / months) for each model.</div></div>
      <div class="card" data-anim="up" style="--d:.16s"><span class="card__ico" style="--c:var(--blue)"><i data-lucide="receipt"></i></span><h3>What you pay for</h3><p>Consumables and wear parts (tyres after wear, brake pads, bulbs) and damage not covered by warranty are charged at the centre's published rates. You approve the estimate before work starts.</p></div>
    </div>
  </div>
</section>

<!-- ══════════ SERVICE CATEGORIES ══════════ -->
<section class="sec sec--alt" id="categories">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>03</b> What needs attention?</div><h2 class="h2" style="margin-top:14px">Service <span class="it">categories.</span></h2></div>
      <p class="lead">Pick the part that's giving trouble — we'll open the request form with it selected.</p></div>
    <div class="g3" id="cats"></div>
  </div>
</section>

<!-- ══════════ SERVICE REQUEST FORM ══════════ -->
<section class="sec" id="request">
  <div class="wrap split">
    <div class="stickyc">
      <div class="kicker"><b>04</b> Service request</div>
      <h2 class="h2" style="margin:14px 0 18px">Book a <span class="it">service.</span></h2>
      <p class="lead">Tell us about the scooter and the problem. The centre you choose calls you to confirm a time.</p>
      <ul class="ticks" style="margin-top:24px"><li>Chassis / VIN is on the frame and on your invoice</li><li>Photos help the technician come prepared</li><li>Under warranty? Keep the invoice ready</li></ul>
    </div>
    <div>
      <form class="fcard" id="serviceForm" data-form="/api/service-requests" data-done="#serviceDone" novalidate data-anim="up">
        <div class="fgrid">
          <label class="fld"><span>Full name <em>*</em></span><input name="name" required data-v="name" autocomplete="name"></label>
          <label class="fld"><span>Mobile number <em>*</em></span><input name="mobile" type="tel" inputmode="numeric" maxlength="13" required data-v="mobile" autocomplete="tel" placeholder="10-digit mobile"></label>
          <label class="fld"><span>Vehicle model <em>*</em></span><select name="model" required data-models><option value="">Select model</option></select></label>
          <label class="fld"><span>Chassis / VIN <em>*</em></span><input name="vin" required data-v="vin" autocapitalize="characters" placeholder="As on the frame / invoice"></label>
          <label class="fld"><span>Service category <em>*</em></span><select name="category" id="svcCat" required><option value="">Select category</option></select></label>
          <label class="fld"><span>Preferred service centre <em>*</em></span><select name="centre" id="svcCentre" required data-centres="service"><option value="">Select centre</option></select><small>Not sure? <a href="#centres" style="color:var(--flame)">Find the nearest</a>.</small></label>
          <label class="fld full"><span>Describe the issue <em>*</em></span><textarea name="issue" required minlength="10" placeholder="What happens, since when, and any warning lights"></textarea></label>
          <div class="fld full"><span>Photo or document (optional)</span>
            <label class="file"><input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" data-max="5120"><i data-lucide="paperclip"></i><div><b>Attach a photo or PDF</b><span>JPG, PNG or PDF · max 5 MB</span></div></label></div>
          <label class="cb full"><input type="checkbox" name="consent" required> I agree to be contacted about this request.</label>
        </div>
        <div class="factions"><button class="btn btn--flame" type="submit">Send request <i data-lucide="arrow-right"></i></button><small>We reply within one working day.</small></div>
      </form>
      <div class="fcard done" id="serviceDone" hidden>
        <span class="done__ic"><i data-lucide="check"></i></span><h3>Request received</h3>
        <p>The service centre will call you to confirm a time. Keep your invoice handy if the scooter is under warranty.</p>
        <div data-proto></div>
        <button class="btn btn--line" type="button" data-reset="#serviceForm">Send another request</button>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ FIND A CENTRE ══════════ -->
<section class="sec sec--alt" id="centres">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>05</b> Find nearest service centre</div><h2 class="h2" style="margin-top:14px">Near <span class="it">you.</span></h2></div>
      <p class="lead">Enter your PIN code, or share your location to see distances.</p></div>
    <form class="fcard" id="pinForm" novalidate style="display:grid;grid-template-columns:1fr auto auto;gap:10px;align-items:start;padding:14px">
      <label class="fld"><span class="sr">PIN code</span><input id="pin" name="pin" inputmode="numeric" maxlength="6" placeholder="Enter 6-digit PIN code" data-v="pin" required autocomplete="postal-code"></label>
      <button class="btn btn--ink" type="submit" style="min-height:52px">Search <i data-lucide="search"></i></button>
      <button class="btn btn--line" type="button" id="geoBtn" style="min-height:52px"><i data-lucide="locate-fixed"></i> Use my location</button>
    </form>
    <p class="mono" id="pinStatus" aria-live="polite" style="margin:18px 0"></p>
    <div class="g3" id="centreList"></div>
  </div>
</section>

<!-- ══════════ ROADSIDE ══════════ -->
<section class="sec" id="roadside">
  <div class="wrap">
    <div class="nl">
      <div>
        <div class="kicker" style="color:#a69d92"><b>06</b> Roadside assistance</div>
        <h2 style="margin-top:14px">Stuck on <span class="it">the road?</span></h2>
        <p>Move to a safe spot, switch on the hazard lights, and call us. Share your location on WhatsApp so the nearest centre can reach you.</p>
        <div class="ph" data-ph="RSA programme details" style="margin-top:18px;color:#a69d92;border-color:#a69d92">Coverage area, response times and any towing charges of the roadside assistance programme.</div>
      </div>
      <div style="display:grid;gap:10px">
        <a class="btn btn--flame" href="tel:+919829016542" style="justify-content:center"><i data-lucide="phone"></i> Call +91 98290 16542</a>
        <a class="btn fin__line" href="https://wa.me/919829016542?text=Roadside%20help%20needed.%20My%20location%3A%20" target="_blank" rel="noopener" style="justify-content:center"><i data-lucide="message-circle"></i> Share location on WhatsApp</a>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ PROCESS + CALLBACK ══════════ -->
<section class="sec sec--alt" id="process">
  <div class="wrap split">
    <div>
      <div class="kicker"><b>07</b> How service works</div>
      <h2 class="h2" style="margin:14px 0 36px">Five <span class="it">steps.</span></h2>
      <ol class="tline">
        <li><span class="tline__n">01</span><div><h3>Request</h3><p>Book online, call or walk in. Tell us the model, chassis number and the problem.</p></div></li>
        <li><span class="tline__n">02</span><div><h3>Confirmation call</h3><p>The centre confirms a slot and tells you what to bring.</p></div></li>
        <li><span class="tline__n">03</span><div><h3>Inspection &amp; estimate</h3><p>A technician inspects the scooter. Warranty items are confirmed; anything chargeable is quoted first.</p></div></li>
        <li><span class="tline__n">04</span><div><h3>Repair &amp; quality check</h3><p>Genuine parts only, followed by a road test and a final check.</p></div></li>
        <li><span class="tline__n">05</span><div><h3>Hand-over</h3><p>We walk you through what was done, and follow up if anything needs a second look.</p></div></li>
      </ol>
    </div>
    <div class="stickyc">
      <form class="fcard" id="callbackForm" data-form="/api/callbacks" data-done="#callbackDone" novalidate>
        <div class="kicker" style="margin-bottom:14px"><b>08</b> Request a callback</div>
        <h3 class="h4" style="margin-bottom:18px">We'll call you</h3>
        <div class="fgrid">
          <label class="fld full"><span>Name <em>*</em></span><input name="name" required data-v="name" autocomplete="name"></label>
          <label class="fld full"><span>Mobile number <em>*</em></span><input name="mobile" type="tel" inputmode="numeric" maxlength="13" required data-v="mobile" autocomplete="tel"></label>
          <div class="fld full"><span>Topic</span><div class="pills"><label><input type="radio" name="topic" value="service" checked><span>Service</span></label><label><input type="radio" name="topic" value="warranty"><span>Warranty</span></label><label><input type="radio" name="topic" value="battery"><span>Battery</span></label><label><input type="radio" name="topic" value="other"><span>Other</span></label></div></div>
          <label class="fld full"><span>Best time to call</span><select name="when"><option>Any time</option><option>Morning</option><option>Afternoon</option><option>Evening</option></select></label>
          <label class="cb full"><input type="checkbox" name="consent" required> I agree to be called on this number.</label>
        </div>
        <div class="factions"><button class="btn btn--ink" type="submit">Call me back <i data-lucide="phone-call"></i></button></div>
      </form>
      <div class="fcard done" id="callbackDone" hidden><span class="done__ic"><i data-lucide="phone-call"></i></span><h3>We'll call you</h3><p>Expect a call within one working day.</p><div data-proto></div><button class="btn btn--line" type="button" data-reset="#callbackForm">Request another</button></div>
    </div>
  </div>
</section>

<!-- ══════════ FAQ ══════════ -->
<section class="faq" style="padding-top:var(--sec-m)">
  <div class="wrap faq__grid">
    <div><div class="kicker"><b>09</b> Questions</div><h2 class="h2" style="margin-top:14px" data-anim="left">Asked <span class="it">often.</span></h2></div>
    <div id="faqList"></div>
  </div>
</section>

<!-- ══════════ CONTACT CTA ══════════ -->
<section class="cta">
  <div class="wrap">
    <div class="cta__box" data-anim="iris">
      <div><div class="kicker" style="color:#ffffffcc;margin-bottom:18px"><b style="color:#fff">10</b> Support</div><h2>Still need<br><span class="it">help?</span></h2></div>
      <div style="display:grid;gap:10px">
        <a class="btn btn--ink" href="tel:+919829016542" style="justify-content:center"><i data-lucide="phone"></i> +91 98290 16542</a>
        <a class="btn" href="mailto:info@hazraev.com" style="justify-content:center;border:1.5px solid #fff"><i data-lucide="mail"></i> info@hazraev.com</a>
        <a class="btn" href="{{ route('site.contact') }}" style="justify-content:center;border:1.5px solid #fff">All contact options <i data-lucide="arrow-right"></i></a>
      </div>
    </div>
  </div>
</section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'service-support'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'service-support'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'service-support'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script src="{{ asset_v('scripts/warranty.js') }}" defer></script>
<script src="{{ asset_v('scripts/locator.js') }}" defer></script>
<script src="{{ asset_v('scripts/pages/service-support.js') }}" defer></script>
</body>
</html>
