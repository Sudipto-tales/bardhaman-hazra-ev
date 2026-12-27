<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Warranty Registration | Hazra Electrical Bike</title>
<meta name="description" content="Register your Hazra electric scooter for free warranty on the day of purchase and unlock a free extended year on chassis, motor and controller.">
<link rel="canonical" href="https://hazraelectricalbike.com/warranty-registration.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Warranty Registration | Hazra Electrical Bike">
<meta property="og:description" content="Register your Hazra electric scooter for free warranty on the day of purchase and unlock a free extended year on chassis, motor and controller.">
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
@include('site.partials.nav', ['page' => 'warranty-registration'])
<!-- /SITE:NAV -->

<main id="main">
<section class="phero">
  <div class="wrap">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><a href="{{ route('site.service-support') }}">Service</a><span>/</span><span aria-current="page">Warranty Registration</span></nav>
    <div class="phero__top">
      <h1 data-lines><span class="ln"><span>Register your</span></span><span class="ln"><span><span class="it">free</span> warranty.</span></span></h1>
      <div class="phero__side" data-anim="up">
        <p>Activate standard cover and unlock a free extra year on chassis, motor and controller. It takes about five minutes — do it on the day you buy.</p>
        <div class="phero__cta"><a class="btn btn--flame" href="#register">Start registration <i data-lucide="arrow-right"></i></a><a class="btn btn--line" href="{{ route('site.warranty-policy') }}">Read the policy</a></div>
      </div>
    </div>
    <div class="phero__plate" data-anim="rise" style="--pos:50% 60%">
      <img src="{{ asset('assets/scutie_light.webp') }}" alt="Hazra electric scooter" data-par="6">
      <div class="cut cut--tl"><span class="tag tag--flame"><i data-lucide="badge-check"></i>Free · no charge</span></div>
      <div class="phero__stats"><div><b>5 MIN</b><span>To register</span></div><div><b>+1 YR</b><span>Free extended*</span></div><div><b>DAY 0</b><span>Register on purchase day</span></div></div>
    </div>
    <div class="note note--err" style="margin-top:22px" data-anim="up"><i data-lucide="alarm-clock"></i><div><b>Register on the day of purchase.</b>Warranty activation requires registration on the purchase day. Without registration, warranty may not apply and the free extended year is not available.</div></div>
  </div>
</section>

<section class="sec sec--alt">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>01</b> Why register</div><h2 class="h2" style="margin-top:14px">What you <span class="it">get.</span></h2></div>
      <p class="lead">Registration is free. It puts your scooter on record, so claims are quick and your extra cover is locked in.</p></div>
    <div class="g4">
      <div class="card" data-anim="up"><span class="card__ico"><i data-lucide="shield-check"></i></span><h3>Standard warranty, activated</h3><p>1 year on chassis, motor, controller, tyres, graphene battery and charger. 3 years on lithium batteries.</p></div>
      <div class="card" data-anim="up" style="--d:.06s;--c:var(--violet)"><span class="card__ico"><i data-lucide="gift"></i></span><h3>Free extended year</h3><p>Up to 1 extra year on chassis, motor and controller, as per prevailing company policy.</p></div>
      <div class="card" data-anim="up" style="--d:.12s;--c:var(--blue)"><span class="card__ico"><i data-lucide="shield-plus"></i></span><h3>Option to extend further</h3><p>Once registered, you can buy 1 or 2 more years within 3 months. <a href="{{ route('site.extended-warranty') }}" style="color:var(--flame)">See plans</a>.</p></div>
      <div class="card" data-anim="up" style="--d:.18s;--c:var(--magenta)"><span class="card__ico"><i data-lucide="zap"></i></span><h3>Faster claims</h3><p>Your details are already on file at every authorised centre.</p></div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap split">
    <div>
      <div class="kicker"><b>02</b> Keep these ready</div>
      <h2 class="h2" style="margin:14px 0 18px">Required <span class="it">documents.</span></h2>
      <p class="lead">Everything is on your invoice, the frame and the battery label. Your dealer can help you find the numbers.</p>
    </div>
    <div class="g2">
      <div class="card" data-anim="up"><span class="card__ico"><i data-lucide="file-text"></i></span><h3>Purchase invoice</h3><p>PDF, JPG or PNG, up to 500 KB.</p></div>
      <div class="card" data-anim="up" style="--d:.06s"><span class="card__ico"><i data-lucide="scan-line"></i></span><h3>Chassis (VIN), motor &amp; controller numbers</h3><p>Stamped on the frame and printed on the invoice.</p></div>
      <div class="card" data-anim="up" style="--d:.12s"><span class="card__ico"><i data-lucide="battery"></i></span><h3>Battery &amp; charger serials</h3><p>On the labels of the battery pack and charger.</p></div>
      <div class="card" data-anim="up" style="--d:.18s"><span class="card__ico"><i data-lucide="smartphone"></i></span><h3>Your mobile phone</h3><p>For the one-time password (OTP) that verifies your number.</p></div>
    </div>
  </div>
</section>

<section class="sec sec--alt">
  <div class="wrap">
    <div class="kicker"><b>03</b> How it works</div>
    <h2 class="h2" style="margin:14px 0 36px">Four <span class="it">steps.</span></h2>
    <ol class="hsteps" style="--n:4">
      <li data-anim="up"><h3>Fill in your details</h3><p>Name, contact and address as on the invoice.</p></li>
      <li data-anim="up" style="--d:.08s"><h3>Verify your mobile</h3><p>Enter the OTP we send by SMS.</p></li>
      <li data-anim="up" style="--d:.16s"><h3>Add vehicle details</h3><p>Chassis, motor, battery numbers and your dealer.</p></li>
      <li data-anim="up" style="--d:.24s"><h3>Upload &amp; submit</h3><p>Attach the invoice, accept the terms, and you're registered.</p></li>
    </ol>
  </div>
</section>

<section class="sec" id="register">
  <div class="wrap" style="max-width:1080px">
    <div class="kicker"><b>04</b> Free warranty registration</div>
    <h2 class="h2" style="margin:14px 0 30px">Register <span class="it">now.</span></h2>
    <form class="fcard" id="regForm" data-form="/api/warranty/registrations" data-done="#regDone" novalidate>
      <div class="fgrid">
        <p class="fsec full">Customer</p>
        <label class="fld"><span>Customer name (as on invoice) <em>*</em></span><input name="name" required data-v="name" autocomplete="name"></label>
        <label class="fld"><span>Email <em>*</em></span><input name="email" type="email" required autocomplete="email"></label>
        <div class="fld full" data-otp="regMobile" data-otp-path="/api/otp">
          <span>Mobile number <em>*</em></span>
          <div class="inrow"><input id="regMobile" name="mobile" type="tel" inputmode="numeric" maxlength="13" required data-v="mobile" autocomplete="tel" placeholder="10-digit mobile"><button class="btn btn--ink" type="button" data-otp-send>Send OTP</button></div>
          <span class="otp-ok"><i data-lucide="check-circle-2"></i> Mobile verified</span>
          <small data-otp-note hidden></small>
          <div class="fld" hidden style="margin-top:10px"><span>Enter OTP</span><div class="inrow"><input data-otp-code name="otp" data-v="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code"><button class="btn btn--line" type="button" data-otp-verify>Verify</button></div></div>
        </div>
        <label class="fld full"><span>Address <em>*</em></span><textarea name="address" required minlength="10" style="min-height:90px" autocomplete="street-address" placeholder="House, street, city, state"></textarea></label>
        <label class="fld"><span>PIN code <em>*</em></span><input name="pin" inputmode="numeric" maxlength="6" required data-v="pin" autocomplete="postal-code"></label>

        <p class="fsec full">Vehicle</p>
        <label class="fld"><span>Vehicle model <em>*</em></span><select name="model" required data-models><option value="">Select model</option></select></label>
        <label class="fld"><span>Registration number</span><input name="reg_no" data-v="regno" autocapitalize="characters" placeholder="e.g. WB 02 AB 1234"><small>Leave blank if not issued yet or if your model is licence-free.</small></label>
        <label class="fld"><span>Chassis / VIN number <em>*</em></span><input name="vin" required data-v="vin" autocapitalize="characters"></label>
        <label class="fld"><span>Motor number <em>*</em></span><input name="motor_no" required autocapitalize="characters"></label>
        <label class="fld"><span>Controller number</span><input name="controller_no" autocapitalize="characters"></label>
        <label class="fld"><span>Battery type <em>*</em></span><select name="battery_type" id="battType" required><option value="">Select battery type</option><option value="lithium">Lithium-ion</option><option value="graphene">Graphene</option><option value="na">Not applicable</option></select></label>
        <label class="fld" id="voltFld" hidden><span>Graphene battery voltage <em>*</em></span><select name="battery_voltage" required><option value="">Select voltage</option><option>48V</option><option>60V</option><option>72V</option></select></label>
        <label class="fld batt" hidden><span>Battery serial number <em>*</em></span><input name="battery_serial" required autocapitalize="characters"></label>
        <label class="fld batt" hidden><span>Charger serial number <em>*</em></span><input name="charger_serial" required autocapitalize="characters"></label>

        <p class="fsec full">Purchase</p>
        <label class="fld"><span>Purchase date <em>*</em></span><input name="purchase_date" id="pDate" type="date" required data-v="past"></label>
        <label class="fld"><span>Dealer / showroom <em>*</em></span><select name="dealer" id="dealerSel" required data-centres="showroom"><option value="">Select dealer</option><option value="other">My dealer isn't listed</option></select></label>
        <label class="fld full" id="dealerOther" hidden><span>Dealer name &amp; city <em>*</em></span><input name="dealer_other" required></label>
        <div class="full" id="dateNote" hidden></div>
        <div class="fld full"><span>Purchase invoice <em>*</em></span>
          <label class="file"><input type="file" name="invoice" required accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-max="500"><i data-lucide="upload"></i><div><b>Upload invoice</b><span>PDF, JPG or PNG · max 500 KB</span></div></label></div>
        <label class="cb full"><input type="checkbox" name="terms" required data-msg="Please accept the terms to register."> I confirm these details are correct and accept the <a href="{{ route('site.warranty-policy') }}" target="_blank">warranty terms &amp; conditions</a>.</label>
      </div>
      <div class="factions"><button class="btn btn--flame" type="submit">Submit registration <i data-lucide="arrow-right"></i></button><small><i data-lucide="lock" style="vertical-align:-2px"></i> Your details are only used for warranty and service.</small></div>
    </form>
    <div class="fcard done" id="regDone" hidden>
      <span class="done__ic"><i data-lucide="badge-check"></i></span>
      <h3>You're registered</h3>
      <p id="regDoneMsg">We've received your warranty registration. A confirmation will be sent to your mobile and email once it's verified.</p>
      <dl class="dl" id="regSummary" style="width:min(520px,100%);text-align:left"></dl>
      <div data-proto></div>
      <div class="phero__cta" style="justify-content:center"><a class="btn btn--ink" href="{{ route('site.extended-warranty') }}">Explore extended warranty <i data-lucide="arrow-right"></i></a><a class="btn btn--line" href="{{ route('site.warranty-policy') }}#check">Check warranty status</a></div>
    </div>
  </div>
</section>

<section class="faq" style="padding-top:var(--sec-m)">
  <div class="wrap faq__grid">
    <div><div class="kicker"><b>05</b> Questions</div><h2 class="h2" style="margin-top:14px" data-anim="left">Before you <span class="it">register.</span></h2></div>
    <div id="faqList"></div>
  </div>
</section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'warranty-registration'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'warranty-registration'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'warranty-registration'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script src="{{ asset_v('scripts/pages/warranty-registration.js') }}" defer></script>
</body>
</html>
