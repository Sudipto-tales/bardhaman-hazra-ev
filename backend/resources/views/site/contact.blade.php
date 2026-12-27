@php
    $coPhone = (string) config('company.phone');
    $coDigits = preg_replace('/\D/', '', $coPhone);
    $coEmail = (string) config('company.email');
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Contact Us | Hazra Electrical Bike</title>
<meta name="description" content="Contact Hazra Electrical Bike — sales, service, dealership and general enquiries. Phone, WhatsApp, email, head office map and directions.">
<link rel="canonical" href="https://hazraelectricalbike.com/contact.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Contact Us | Hazra Electrical Bike">
<meta property="og:description" content="Contact Hazra Electrical Bike — sales, service, dealership and general enquiries. Phone, WhatsApp, email, head office map and directions.">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/dark_scutie.webp">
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
@include('site.partials.nav', ['page' => 'contact'])
<!-- /SITE:NAV -->

<main id="main">
<section class="phero">
  <div class="wrap">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><span aria-current="page">Contact</span></nav>
    <div class="phero__top">
      <h1 data-lines><span class="ln"><span>Let's</span></span><span class="ln"><span><span class="it">talk.</span></span></span></h1>
      <div class="phero__side" data-anim="up">
        <p>Buying, servicing, partnering or just curious — reach the right team directly. We reply within one working day.</p>
        <div class="phero__cta"><a class="btn btn--flame" href="#message">Send a message <i data-lucide="arrow-right"></i></a><a class="btn btn--line" href="https://wa.me/{{ $coDigits }}" target="_blank" rel="noopener"><i data-lucide="message-circle"></i> WhatsApp</a></div>
      </div>
    </div>
  </div>
</section>

<section class="sec" style="padding-top:0" aria-label="Departments">
  <div class="wrap g4">
    <div class="card dept" data-anim="up"><span class="card__ico"><i data-lucide="shopping-bag"></i></span><h3>Sales &amp; Bookings</h3><p>Prices, EMI, availability and test rides.</p><div class="dept__links"><a href="{{ route('site.test-ride') }}">Book a test ride <i data-lucide="arrow-right"></i></a><a href="{{ route('site.showroom') }}">Find a showroom <i data-lucide="arrow-right"></i></a></div></div>
    <div class="card dept" data-anim="up" style="--d:.06s;--c:var(--violet)"><span class="card__ico"><i data-lucide="wrench"></i></span><h3>Service &amp; Support</h3><p>Repairs, warranty, batteries and roadside help.</p><div class="dept__links"><a href="{{ route('site.service-support') }}#request">Book a service <i data-lucide="arrow-right"></i></a><a href="{{ route('site.warranty-policy') }}#check">Check warranty <i data-lucide="arrow-right"></i></a></div></div>
    <div class="card dept" data-anim="up" style="--d:.12s;--c:var(--blue)"><span class="card__ico"><i data-lucide="handshake"></i></span><h3>Dealers &amp; Partnerships</h3><p>Open a Hazra dealership or partner with us.</p><div class="dept__links"><a href="{{ route('site.become-a-dealer') }}">Become a dealer <i data-lucide="arrow-right"></i></a><a href="{{ route('site.become-a-dealer') }}#apply">Dealership enquiry <i data-lucide="arrow-right"></i></a></div></div>
    <div class="card dept" data-anim="up" style="--d:.18s;--c:var(--magenta)"><span class="card__ico"><i data-lucide="mail"></i></span><h3>General Enquiries</h3><p>Press, careers and everything else.</p><div class="dept__links"><a href="mailto:{{ $coEmail }}">{{ $coEmail }} <i data-lucide="arrow-right"></i></a><a href="{{ route('site.career') }}">Careers <i data-lucide="arrow-right"></i></a></div></div>
  </div>
</section>

<section class="sec sec--alt" id="message">
  <div class="wrap split">
    <div class="stickyc">
      <div class="kicker"><b>01</b> Contact information</div>
      <h2 class="h2" style="margin:14px 0 26px">Reach <span class="it">us.</span></h2>
      <ul class="foot__contact" style="list-style:none;display:grid;gap:18px;font-size:var(--fs-body)">
        <li><i data-lucide="phone"></i><div><span class="mono">Call</span><br><a href="tel:+{{ $coDigits }}" style="font-weight:600">{{ $coPhone }}</a></div></li>
        <li><i data-lucide="mail"></i><div><span class="mono">Email</span><br><a href="mailto:{{ $coEmail }}" style="font-weight:600">{{ $coEmail }}</a></div></li>
        <li><i data-lucide="map-pin"></i><div><span class="mono">Head office &amp; showroom</span><br>Ghordourchati More, Below LIC Division Office, Bardhaman, West Bengal 713103</div></li>
        <li><i data-lucide="store"></i><div><span class="mono">Flagship showroom</span><br>Sahibabad Industrial Area, Ghaziabad, Uttar Pradesh 201010</div></li>
      </ul>
      <a class="card card--hov" href="https://wa.me/{{ $coDigits }}?text=Hi%20Hazra%2C%20" target="_blank" rel="noopener" style="display:flex;gap:16px;align-items:center;margin-top:28px;--c:#25d366" data-anim="up">
        <span class="card__ico" style="margin:0"><i data-lucide="message-circle"></i></span><div><h3 style="margin:0">Chat on WhatsApp</h3><p>{{ $coPhone }} · usually the fastest way to reach us</p></div><i data-lucide="arrow-up-right" style="margin-left:auto;font-size:20px"></i></a>
    </div>
    <div>
      <form class="fcard" id="contactForm" data-form="/api/contact" data-done="#contactDone" novalidate data-anim="up">
        <div class="kicker" style="margin-bottom:14px"><b>02</b> Send a message</div>
        <div class="fgrid">
          <label class="fld"><span>Name <em>*</em></span><input name="name" required data-v="name" autocomplete="name"></label>
          <label class="fld"><span>Email <em>*</em></span><input name="email" type="email" required autocomplete="email"></label>
          <label class="fld"><span>Mobile number <em>*</em></span><input name="mobile" type="tel" inputmode="numeric" maxlength="13" required data-v="mobile" autocomplete="tel"></label>
          <label class="fld"><span>Department <em>*</em></span><select name="department" id="dept" required><option value="">Choose a department</option><option value="sales">Sales &amp; Bookings</option><option value="service">Service &amp; Support</option><option value="dealers">Dealers &amp; Partnerships</option><option value="general">General Enquiries</option></select></label>
          <label class="fld full"><span>Subject <em>*</em></span><input name="subject" required minlength="3" maxlength="120"></label>
          <label class="fld full"><span>Message <em>*</em></span><textarea name="message" required minlength="10" maxlength="2000"></textarea></label>
          <label class="cb full"><input type="checkbox" name="consent" required> I agree to be contacted about this enquiry.</label>
        </div>
        <div class="factions"><button class="btn btn--flame" type="submit">Send message <i data-lucide="send"></i></button><small>We reply within one working day.</small></div>
      </form>
      <div class="fcard done" id="contactDone" hidden><span class="done__ic"><i data-lucide="send"></i></span><h3>Message sent</h3><p>Thanks for writing. The right team will get back to you within one working day.</p><div data-proto></div><button class="btn btn--line" type="button" data-reset="#contactForm">Send another</button></div>
    </div>
  </div>
</section>

<section class="sec" id="visit">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>03</b> Visit us</div><h2 class="h2" style="margin-top:14px">Find <span class="it">us.</span></h2></div>
      <div class="chips" role="tablist" aria-label="Location" id="locTabs"><button class="chip on" role="tab" aria-selected="true" data-loc="hq" type="button">Head office · Bardhaman</button><button class="chip" role="tab" aria-selected="false" data-loc="ghz" type="button">Showroom · Ghaziabad</button></div></div>
    <div class="split split--map">
      <div class="map" data-anim="scale">
        <iframe id="mapFrame" title="Map: Hazra head office, Bardhaman" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen
          src="https://www.google.com/maps?q=Ghordourchati+More,+Below+LIC+Division+Office,+Bardhaman,+West+Bengal+713103&z=16&output=embed"></iframe>
        <div class="cut cut--tl"><span class="tag tag--ink" id="mapTag"><i data-lucide="map-pin"></i>Head office</span></div>
        <div class="cut cut--br"><a class="rbtn" id="mapDir" href="https://maps.app.goo.gl/c5sXVm5k3UXsruF26" target="_blank" rel="noopener" aria-label="Get directions (opens Google Maps)"><i data-lucide="navigation"></i></a></div>
      </div>
      <div class="card" style="display:grid;gap:18px;align-content:start" data-anim="up">
        <div><div class="mono">Address</div><p id="locAddr" style="color:var(--ink);font-size:var(--fs-body);margin-top:6px"></p></div>
        <div><div class="mono">Business hours</div><div id="locHours" style="margin-top:6px"></div></div>
        <div class="phero__cta"><a class="btn btn--flame" id="locDir" href="#" target="_blank" rel="noopener">Get directions <i data-lucide="navigation"></i></a><a class="btn btn--line" href="tel:+{{ $coDigits }}"><i data-lucide="phone"></i> Call</a></div>
      </div>
    </div>
  </div>
</section>

<section class="faq">
  <div class="wrap faq__grid">
    <div><div class="kicker"><b>04</b> Quick help</div><h2 class="h2" style="margin-top:14px" data-anim="left">Before you <span class="it">write.</span></h2></div>
    <div id="faqList"></div>
  </div>
</section>
</main>

<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'contact'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'contact'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'contact'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script src="{{ asset_v('scripts/pages/contact.js') }}" defer></script>
</body>
</html>
