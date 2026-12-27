<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Warranty Policy | Hazra Electrical Bike</title>
<meta name="description" content="Hazra warranty policy: component-wise cover, standard, free extended and paid extended warranty, exclusions, claim procedure — and check your scooter&#x27;s warranty status.">
<link rel="canonical" href="https://hazraelectricalbike.com/warranty-policy.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Warranty Policy | Hazra Electrical Bike">
<meta property="og:description" content="Hazra warranty policy: component-wise cover, standard, free extended and paid extended warranty, exclusions, claim procedure — and check your scooter&#x27;s warranty status.">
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
@include('site.partials.nav', ['page' => 'warranty-policy'])
<!-- /SITE:NAV -->

<main id="main">
<section class="phero" style="padding-bottom:0">
  <div class="wrap">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><a href="{{ route('site.service-support') }}">Service</a><span>/</span><span aria-current="page">Warranty Policy</span></nav>
    <div class="phero__top">
      <h1 data-lines><span class="ln"><span>Warranty</span></span><span class="ln"><span><span class="it">policy.</span></span></span></h1>
      <div class="phero__side" data-anim="up">
        <p>What's covered, for how long, and how to claim — written to be read. Or check your own scooter's cover in a minute.</p>
        <div class="phero__cta"><a class="btn btn--flame" href="#check">Check your warranty <i data-lucide="arrow-right"></i></a><a class="btn btn--line" href="#table">Coverage table</a></div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ CHECK YOUR WARRANTY ══════════ -->
<section class="sec" id="check">
  <div class="wrap">
    <div class="nl nl--check">
      <div>
        <div class="kicker" style="color:#a69d92"><b>●</b> Check your warranty</div>
        <h2 style="margin-top:14px">Is my scooter <span class="it">covered?</span></h2>
        <p>Enter your chassis (VIN) or registration number and the mobile number used at registration. We verify it with a one-time password before showing any details.</p>
        <ul class="ticks" style="margin-top:20px;color:#a69d92"><li>Registration status and dates</li><li>Component-wise cover and expiry</li><li>Extended warranty status</li></ul>
      </div>
      <div>
        <form class="fcard" id="checkForm" novalidate style="color:var(--ink)">
          <div class="fgrid">
            <div class="fld full"><span>Search by</span><div class="pills" role="radiogroup" aria-label="Search by"><label><input type="radio" name="by" value="vin" checked><span>Chassis / VIN</span></label><label><input type="radio" name="by" value="reg"><span>Registration no.</span></label></div></div>
            <label class="fld full"><span id="idLbl">Chassis / VIN number <em>*</em></span><input id="idIn" name="id" required data-v="vin" autocapitalize="characters" aria-labelledby="idLbl"></label>
            <div class="fld full" data-otp="chkMobile" data-otp-path="/api/otp">
              <span>Registered mobile number <em>*</em></span>
              <div class="inrow"><input id="chkMobile" name="mobile" type="tel" inputmode="numeric" maxlength="13" required data-v="mobile" autocomplete="tel"><button class="btn btn--ink" type="button" data-otp-send>Send OTP</button></div>
              <span class="otp-ok"><i data-lucide="check-circle-2"></i> Mobile verified</span><small data-otp-note hidden></small>
              <div class="fld" hidden style="margin-top:10px"><span>Enter OTP</span><div class="inrow"><input data-otp-code name="otp" data-v="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code"><button class="btn btn--line" type="button" data-otp-verify>Verify</button></div></div>
            </div>
          </div>
          <div class="factions"><button class="btn btn--flame" type="submit">Check warranty <i data-lucide="search"></i></button></div>
        </form>
      </div>
    </div>
    <div id="checkOut" aria-live="polite" style="margin-top:24px"></div>
  </div>
</section>

<!-- ══════════ POLICY ══════════ -->
<div class="wrap art" style="grid-template-columns:240px minmax(0,78ch);padding-top:var(--sec-s)">
  <aside><nav class="toc" id="toc" aria-label="On this page"><h4>On this page</h4></nav></aside>
  <article class="prose" id="policy">
    <div class="note note--dev"><i data-lucide="file-pen-line"></i><span>Draft policy text assembled from Hazra's published warranty terms. Sections marked “draft” must be reviewed and approved by Hazra before launch.</span></div>

    <h2 id="overview">1. Warranty overview</h2>
    <p>Every Hazra electric scooter comes with a standard warranty against manufacturing defects in material and workmanship, starting on the purchase date. Registering on the day of purchase activates the warranty and unlocks a free extended year on the chassis, motor and controller. You can then buy a paid extension of 1 or 2 more years on those same parts.</p>

    <h2 id="table">2. Component-wise warranty</h2>
    <div class="tblw"><table class="tbl"><thead><tr><th scope="col">Component</th><th scope="col">Standard</th><th scope="col">Free extended</th><th scope="col">Paid extension</th><th scope="col">Maximum</th></tr></thead><tbody data-wtable></tbody></table></div>
    <p class="muted" style="font-size:var(--fs-meta)">Free extended warranty up to 1 year, as per prevailing company policy. Paid extension must be bought within 3 months of free warranty activation.</p>

    <h2 id="standard">3. Standard warranty</h2>
    <ul><li>Chassis, motor, controller, tyres, graphene battery and chargers: <b>1 year</b> from the purchase date.</li><li>Lithium battery: <b>3 years</b> from the purchase date.</li><li>Activation requires warranty registration on the day of purchase. Without registration, warranty may not apply.</li></ul>

    <h2 id="free">4. Free extended warranty</h2>
    <p>Registering on the purchase day unlocks an additional period of up to 1 year on the <b>chassis, motor and controller</b> at no cost, as per prevailing company policy. It starts when the standard warranty on those parts ends.</p>

    <h2 id="paid">5. Paid extended warranty</h2>
    <ul><li><b>Basic:</b> +1 year — <span data-price="basic"></span>.</li><li><b>Premium:</b> +2 years — <span data-price="premium"></span>.</li><li>Covers chassis, motor and controller only.</li><li>Free warranty registration must be completed first; apply within 3 months of free warranty activation. Later applications are not accepted.</li></ul>
    <p><a href="{{ route('site.extended-warranty') }}">Compare plans and buy →</a></p>

    <h2 id="eligibility">6. Warranty eligibility</h2>
    <ul><li>The scooter was bought new from an authorised Hazra dealer.</li><li>Warranty was registered on the purchase day with a valid invoice.</li><li>Service has been carried out at authorised Hazra centres.</li><li>Claims are made within the applicable warranty period.</li></ul>

    <h2 id="covered">7. What is covered</h2>
    <p>Repair or replacement, at Hazra's discretion, of a covered component that fails because of a manufacturing defect in material or workmanship during its warranty period. Replaced parts become Hazra's property. Repair or replacement does not extend the original warranty period.</p>

    <h2 id="not-covered">8. What is not covered <small class="mono" style="font-size:var(--fs-label)">draft</small></h2>
    <ul><li>Normal wear and tear: brake pads and shoes, bulbs, fuses, cables, rubber parts, paint and cosmetic finish.</li><li>Gradual, expected loss of battery capacity with age and use.</li><li>Routine service, adjustments, consumables and cleaning.</li></ul>

    <h2 id="exclusions">9. Warranty exclusions <small class="mono" style="font-size:var(--fs-label)">draft</small></h2>
    <ul><li>Damage from accidents, collisions, fire, flood or natural events.</li><li>Damage from misuse, overloading beyond the rated load, racing or stunts.</li><li>Damage from riding through deep water or water entering the motor, battery or controller.</li><li>Damage caused by non-genuine parts, accessories or chargers.</li></ul>

    <h2 id="void">10. Conditions that void the warranty <small class="mono" style="font-size:var(--fs-label)">draft</small></h2>
    <ul><li>Unauthorised modification or tampering with the motor, controller, battery, wiring or software.</li><li>Opening the battery pack or breaking its seals.</li><li>Repairs carried out outside the authorised Hazra network.</li><li>Altered, removed or unreadable chassis, motor or battery serial numbers.</li></ul>

    <h2 id="claim">11. Claim procedure</h2>
    <ol><li>Contact your dealer, an authorised service centre, or Hazra support on <a href="tel:+919829016542">+91 98290 16542</a>.</li><li>Take the scooter (and the charger, for battery or charger claims) to the authorised centre with your documents.</li><li>The technician inspects the scooter and confirms whether the fault is covered.</li><li>Covered repairs are carried out with genuine parts. Anything not covered is quoted for your approval first.</li></ol>
    <p><a href="{{ route('site.service-support') }}#request">Raise a service request →</a></p>

    <h2 id="documents">12. Required documents</h2>
    <ul><li>Original purchase invoice.</li><li>Warranty registration confirmation (and extended warranty certificate, if bought).</li><li>Owner's manual / service record.</li><li>Registration certificate (for registered models).</li></ul>

    <h2 id="transport">13. Transportation &amp; repair responsibility <small class="mono" style="font-size:var(--fs-label)">draft</small></h2>
    <div class="ph" data-ph="Confirm with Hazra">Who pays for bringing the scooter to the centre and back, roadside towing under warranty, and expected repair turnaround time.</div>

    <h2 id="downloads">14. Downloadable policy documents</h2>
    <div class="g2" style="font-size:var(--fs-body-s)">
      <div class="card"><span class="card__ico"><i data-lucide="file-down"></i></span><h3>Warranty policy (PDF)</h3><p>Full terms and conditions.</p><span class="badge badge--none" style="margin-top:12px">PDF to be supplied</span></div>
      <div class="card"><span class="card__ico" style="--c:var(--violet)"><i data-lucide="file-down"></i></span><h3>Extended warranty terms (PDF)</h3><p>Plan terms, eligibility and claims.</p><span class="badge badge--none" style="margin-top:12px">PDF to be supplied</span></div>
    </div>

    <h2 id="faq">15. FAQs</h2>
  </article>
</div>
<section class="faq" style="padding-top:0"><div class="wrap" style="max-width:1080px"><div id="faqList"></div></div></section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'warranty-policy'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'warranty-policy'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'warranty-policy'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script src="{{ asset_v('scripts/warranty.js') }}" defer></script>
<script src="{{ asset_v('scripts/pages/warranty-policy.js') }}" defer></script>
</body>
</html>
