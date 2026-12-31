<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Extended Warranty | Hazra Electrical Bike</title>
<meta name="description" content="Add 1 or 2 more years of cover on chassis, motor and controller with Hazra paid extended warranty. Compare free and paid cover, eligibility and plans.">
<link rel="canonical" href="https://hazraelectricalbike.com/extended-warranty.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Extended Warranty | Hazra Electrical Bike">
<meta property="og:description" content="Add 1 or 2 more years of cover on chassis, motor and controller with Hazra paid extended warranty. Compare free and paid cover, eligibility and plans.">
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
@include('site.partials.nav', ['page' => 'extended-warranty'])
<!-- /SITE:NAV -->

<main id="main">
<section class="phero">
  <div class="wrap">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><a href="{{ route('site.service-support') }}">Service</a><span>/</span><span aria-current="page">Extended Warranty</span></nav>
    <div class="phero__top">
      <h1 data-lines><span class="ln"><span>More years.</span></span><span class="ln"><span><span class="it">Same</span> peace</span></span><span class="ln"><span>of mind.</span></span></h1>
      <div class="phero__side" data-anim="up">
        <p>Paid extended warranty adds 1 or 2 more years of cover on the parts that matter most — chassis, motor and controller — after your free cover.</p>
        <div class="phero__cta"><a class="btn btn--flame" href="#plans">See plans <i data-lucide="arrow-right"></i></a><a class="btn btn--line" href="{{ route('site.warranty-registration') }}">Register free warranty first</a></div>
      </div>
    </div>
    <div class="phero__plate" data-anim="rise" style="--pos:50% 55%">
      <img src="{{ site_image('dynamo-hero-night.webp') }}" alt="Hazra electric scooter" data-par="6">
      <div class="cut cut--tl"><span class="tag tag--ink"><i data-lucide="shield-plus"></i>Paid add-on</span></div>
      <div class="phero__stats"><div><b>+2 YRS</b><span>Maximum extension</span></div><div><b>3</b><span>Core components</span></div><div><b>3 MO</b><span>Window to apply</span></div></div>
    </div>
  </div>
</section>

<section class="sec sec--alt">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>01</b> Free vs paid</div><h2 class="h2" style="margin-top:14px">Know what's <span class="it">free.</span></h2></div>
      <p class="lead">Your standard warranty and the free extended year cost nothing. Only the extra years below are paid.</p></div>
    <div class="cmp">
      <div class="card" data-anim="up"><span class="badge badge--ok">Free · included</span><h3 class="h4">Standard warranty</h3><p>From the purchase date. 1 year on chassis, motor, controller, tyres, graphene battery and charger; 3 years on lithium batteries.</p><a class="btn btn--line" href="{{ route('site.warranty-policy') }}#standard" style="justify-self:start">Details</a></div>
      <div class="card" data-anim="up" style="--d:.08s"><span class="badge badge--ok">Free · register on purchase day</span><h3 class="h4">Free extended</h3><p>Up to 1 more year on chassis, motor and controller, as per prevailing company policy.</p><a class="btn btn--line" href="{{ route('site.warranty-registration') }}" style="justify-self:start">Register free</a></div>
      <div class="card card--ink" data-anim="up" style="--d:.16s"><span class="badge" style="--c:var(--orange)">Paid · optional</span><h3 class="h4">Paid extended</h3><p>1 or 2 further years on chassis, motor and controller. Buy within 3 months of activating your free warranty.</p><a class="btn btn--flame" href="#plans" style="justify-self:start">See plans <i data-lucide="arrow-right"></i></a></div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap split">
    <div class="stickyc">
      <div class="kicker"><b>02</b> Component-wise coverage</div>
      <h2 class="h2" style="margin:14px 0 18px">Where the <span class="it">years</span> go.</h2>
      <p class="lead">Paid extension applies to chassis, motor and controller only. Batteries, chargers and tyres keep their standard cover.</p>
      <div class="legend" style="margin-top:22px"><span><i></i>Standard</span><span><i class="x"></i>Free extended</span><span><i class="p"></i>Paid extension (max)</span></div>
    </div>
    <div class="card" data-anim="up"><div class="wbars" data-wbars></div></div>
  </div>
</section>

<section class="sec sec--alt">
  <div class="wrap">
    <div class="kicker"><b>03</b> Why extend</div>
    <h2 class="h2" style="margin:14px 0 36px">Benefits of <span class="it">extended</span> protection.</h2>
    <div class="g3">
      <div class="card" data-anim="up"><span class="card__ico"><i data-lucide="cog"></i></span><h3>The expensive parts, covered</h3><p>Motor, controller and chassis are the costliest repairs outside the battery. Extended cover protects them against manufacturing defects.</p></div>
      <div class="card" data-anim="up" style="--d:.08s;--c:var(--violet)"><span class="card__ico"><i data-lucide="wallet"></i></span><h3>Fixed, one-time price</h3><p>Pay once — no surprises for covered defects during the extended period.</p></div>
      <div class="card" data-anim="up" style="--d:.16s;--c:var(--blue)"><span class="card__ico"><i data-lucide="wrench"></i></span><h3>Authorised service, genuine parts</h3><p>Claims are handled by the same authorised network that services your scooter.</p></div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap split">
    <div>
      <div class="kicker"><b>04</b> Eligibility</div>
      <h2 class="h2" style="margin:14px 0 24px">Who can <span class="it">buy.</span></h2>
      <ul class="ticks" style="font-size:var(--fs-body)">
        <li>Your free warranty registration was completed on the purchase day.</li>
        <li>You apply within 3 months of free warranty activation — later applications are not accepted.</li>
        <li>The scooter has been serviced at authorised Hazra centres.</li>
        <li>No unauthorised modifications to the motor, controller, wiring or frame.</li>
        <li>Cover applies to chassis, motor and controller only.</li>
      </ul>
    </div>
    <div class="card card--flame" data-anim="up" style="align-self:center"><span class="card__ico" style="background:#ffffff26;color:#fff"><i data-lucide="alarm-clock"></i></span><h3 class="h4" style="font:400 var(--fs-d-s)/1 var(--display);text-transform:uppercase">3-month window</h3><p style="margin-top:10px">The clock starts when your free warranty is activated. After 3 months, extended plans can no longer be bought for that scooter.</p></div>
  </div>
</section>

<section class="sec sec--alt" id="plans">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>05</b> Plans &amp; pricing</div><h2 class="h2" style="margin-top:14px">Choose your <span class="it">plan.</span></h2></div>
      <p class="lead">Prices include the plan only. Taxes, if any, are shown at payment.</p></div>
    <div class="g2" style="max-width:980px">
      <div class="card" data-anim="up" style="display:grid;gap:16px"><div class="mono">Basic</div><div class="cmp__price"><span data-price="basic"></span> <small>/ +1 YEAR</small></div><ul class="ticks"><li>12 months of extra cover</li><li>Motor, controller, chassis</li></ul><a class="btn btn--ink" href="#buy" data-plan="basic" style="justify-self:start">Choose Basic <i data-lucide="arrow-right"></i></a></div>
      <div class="card" data-anim="up" style="--d:.08s;display:grid;gap:16px;border-color:var(--flame)"><div class="cut cut--tr"><span class="tag tag--flame">Longest cover</span></div><div class="mono">Premium</div><div class="cmp__price"><span data-price="premium"></span> <small>/ +2 YEARS</small></div><ul class="ticks"><li>24 months of extra cover</li><li>Motor, controller, chassis</li></ul><a class="btn btn--flame" href="#buy" data-plan="premium" style="justify-self:start">Choose Premium <i data-lucide="arrow-right"></i></a></div>
    </div>
  </div>
</section>

<section class="sec" id="buy">
  <div class="wrap split">
    <div class="stickyc">
      <div class="kicker"><b>06</b> How to purchase</div>
      <h2 class="h2" style="margin:14px 0 30px">Buy in <span class="it">minutes.</span></h2>
      <ol class="tline">
        <li><span class="tline__n">01</span><div><h3>Pick a plan</h3><p>Basic (+1 year) or Premium (+2 years).</p></div></li>
        <li><span class="tline__n">02</span><div><h3>Verify your scooter</h3><p>Chassis number and the mobile used for free registration.</p></div></li>
        <li><span class="tline__n">03</span><div><h3>Pay securely</h3><p>We send a payment link once your vehicle is verified.</p></div></li>
        <li><span class="tline__n">04</span><div><h3>Cover activated</h3><p>Your extended warranty certificate arrives by email and SMS.</p></div></li>
      </ol>
    </div>
    <div>
      <form class="fcard" id="ewForm" data-form="/api/warranty/extended" data-done="#ewDone" novalidate>
        <div class="fgrid">
          <p class="fsec full">Plan</p>
          <div class="full opts" style="grid-template-columns:1fr 1fr" id="planOpts"></div>
          <p class="fsec full">Vehicle &amp; owner</p>
          <label class="fld"><span>Name <em>*</em></span><input name="name" required data-v="name" autocomplete="name"></label>
          <label class="fld"><span>Email <em>*</em></span><input name="email" type="email" required autocomplete="email"></label>
          <div class="fld full" data-otp="ewMobile" data-otp-path="/api/otp">
            <span>Registered mobile number <em>*</em></span>
            <div class="inrow"><input id="ewMobile" name="mobile" type="tel" inputmode="numeric" maxlength="13" required data-v="mobile" autocomplete="tel"><button class="btn btn--ink" type="button" data-otp-send>Send OTP</button></div>
            <span class="otp-ok"><i data-lucide="check-circle-2"></i> Mobile verified</span><small data-otp-note hidden></small>
            <div class="fld" hidden style="margin-top:10px"><span>Enter OTP</span><div class="inrow"><input data-otp-code name="otp" data-v="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code"><button class="btn btn--line" type="button" data-otp-verify>Verify</button></div></div>
          </div>
          <label class="fld"><span>Vehicle model <em>*</em></span><select name="model" required data-models><option value="">Select model</option></select></label>
          <label class="fld"><span>Chassis / VIN <em>*</em></span><input name="vin" required data-v="vin" autocapitalize="characters"></label>
          <label class="fld"><span>Motor number <em>*</em></span><input name="motor_no" required autocapitalize="characters"></label>
          <label class="fld"><span>Controller number <em>*</em></span><input name="controller_no" required autocapitalize="characters"></label>
          <label class="cb full"><input type="checkbox" name="terms" required> I understand extended cover applies to chassis, motor and controller only, and accept the <a href="{{ route('site.warranty-policy') }}#paid" target="_blank">extended warranty terms</a>.</label>
        </div>
        <div class="factions"><button class="btn btn--flame" type="submit">Verify &amp; continue to payment <i data-lucide="arrow-right"></i></button></div>
      </form>
      <div class="fcard done" id="ewDone" hidden><span class="done__ic"><i data-lucide="shield-plus"></i></span><h3>Request recorded</h3>
        <p id="ewDoneMsg">We'll verify your vehicle and send a secure payment link by SMS and email. Your plan activates once payment is confirmed.</p><div data-proto></div>
        <button class="btn btn--line" type="button" data-reset="#ewForm">Start again</button></div>
    </div>
  </div>
</section>

<section class="cta">
  <div class="wrap">
    <div class="cta__box" data-anim="iris">
      <div><div class="kicker" style="color:#ffffffcc;margin-bottom:18px"><b style="color:#fff">07</b> First things first</div><h2>Not registered<br><span class="it">yet?</span></h2></div>
      <div style="display:grid;gap:12px"><p style="font-size:var(--fs-lead)">Extended plans need your free warranty to be active. Registration is free and takes five minutes.</p><a class="btn btn--ink" href="{{ route('site.warranty-registration') }}" style="justify-content:center">Register free warranty <i data-lucide="arrow-right"></i></a></div>
    </div>
  </div>
</section>

<section class="faq">
  <div class="wrap faq__grid">
    <div><div class="kicker"><b>08</b> Questions</div><h2 class="h2" style="margin-top:14px" data-anim="left">Extended <span class="it">cover.</span></h2></div>
    <div id="faqList"></div>
  </div>
</section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'extended-warranty'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'extended-warranty'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'extended-warranty'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script src="{{ asset_v('scripts/warranty.js') }}" defer></script>
<script src="{{ asset_v('scripts/pages/extended-warranty.js') }}" defer></script>
</body>
</html>
