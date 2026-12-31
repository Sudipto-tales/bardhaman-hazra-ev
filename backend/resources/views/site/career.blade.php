<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Careers | Hazra Electrical Bike</title>
<meta name="description" content="Careers at Hazra Electrical Bike — culture, benefits, open roles in sales, service, engineering and marketing, and the job application form.">
<link rel="canonical" href="https://hazraelectricalbike.com/career.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Careers | Hazra Electrical Bike">
<meta property="og:description" content="Careers at Hazra Electrical Bike — culture, benefits, open roles in sales, service, engineering and marketing, and the job application form.">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/dynamo-hero-night.webp">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('assets/hazraev.png') }}" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset_v('styles/site.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/nav.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/site-chrome.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/pages/career.css') }}">
<script src="https://unpkg.com/lucide@0.544.0/dist/umd/lucide.min.js" defer></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="sbar" id="sbar"></div>
<div class="cur" id="cur"></div><div class="cur-ring" id="curRing"></div>
<!-- SITE:NAV -->
@include('site.partials.nav', ['page' => 'career'])
<!-- /SITE:NAV -->
<main id="main">
<section class="phero cr-hero">
  <div class="wrap">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><span aria-current="page">Careers</span></nav>
    <div class="phero__top">
      <h1 data-lines><span class="ln"><span>Build what</span></span><span class="ln"><span>moves</span></span><span class="ln cr-rot"><span class="sr">India.</span><span><span class="cr-rot__w" id="crRot" aria-hidden="true"><b class="it grad">India.</b><b class="it grad">cities.</b><b class="it grad">families.</b><b class="it grad">tomorrow.</b><b class="it grad">India.</b></span></span></span></h1>
      <div class="phero__side" data-anim="up">
        <p>We design, build, sell and service electric scooters for everyday India. Join a team where your work is on the road — and in people's lives — every day.</p>
        <div class="phero__cta"><a class="btn btn--flame" href="#openings">See open roles <i data-lucide="arrow-right"></i></a><a class="btn btn--line" href="#apply">Apply now</a></div>
      </div>
    </div>
    <div class="cr-mosaic">
      <figure data-anim="iris"><img src="{{ site_image('about.png') }}" alt="The Hazra team at work" data-par="0.08"></figure>
      <figure data-anim="clip" style="--d:.12s"><img src="{{ site_image('showroom/area-05.webp') }}" alt="Hazra showroom floor" data-par="0.1"></figure>
      <figure data-anim="rise" style="--d:.24s"><img src="{{ asset('assets/storm.webp') }}" alt="A Hazra scooter on the road" data-par="0.12"></figure>
      <figure data-anim="clip" style="--d:.36s"><img src="{{ site_image('showroom/area-08.webp') }}" alt="Scooters lined up in a showroom" data-par="0.08"></figure>
      <div class="cr-mosaic__tag"><span class="tag tag--flame"><i data-lucide="sparkles"></i>We're hiring</span></div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="kpis" data-anim="up"><div><b data-k="roles">0</b><span>Open roles</span></div><div><b data-k="teams">0</b><span>Teams hiring</span></div><div><b data-k="cities">0</b><span>Locations</span></div><div><b>100%</b><span>Applications answered</span></div></div>
  </div>
</section>

<section class="sec--l">
  <div class="wrap">
    <div class="kicker" style="margin-bottom:26px"><b>01</b> Our culture</div>
    <p class="stmt" data-words>We hire people who *care* about the rider — the student, the delivery partner, the family of four. We move *fast,* own our work and keep it *simple.*</p>
    <div class="g3 cr-vals">
      <div class="cr-val" data-anim="up"><b>01</b><h3>Rider first</h3><p>Every decision starts with the person who rides the scooter every day.</p></div>
      <div class="cr-val" data-anim="up" style="--d:.08s"><b>02</b><h3>Own it</h3><p>Small teams, clear owners. You ship, you learn, you improve.</p></div>
      <div class="cr-val" data-anim="up" style="--d:.16s"><b>03</b><h3>Grow together</h3><p>Technicians become trainers, executives become managers. We promote from within.</p></div>
    </div>
  </div>
</section>

<section class="sec sec--alt">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>02</b> Benefits</div><h2 class="h2" style="margin-top:14px">Good work. <span class="it">Good life.</span></h2></div><p class="lead">Hover or tap a card to flip it.</p></div>
    <div class="cr-flips">
      <button class="cr-flip" type="button" data-anim="up" style="--c:var(--flame)"><span class="cr-flip__f"><i data-lucide="heart-pulse"></i><b>Health cover</b></span><span class="cr-flip__b">Medical insurance for you and your family from your first month.</span></button>
      <button class="cr-flip" type="button" data-anim="up" style="--d:.05s;--c:var(--violet)"><span class="cr-flip__f"><i data-lucide="bike"></i><b>Staff scooter offer</b></span><span class="cr-flip__b">Special pricing and easy EMI on a Hazra scooter of your own.</span></button>
      <button class="cr-flip" type="button" data-anim="up" style="--d:.1s;--c:var(--blue)"><span class="cr-flip__f"><i data-lucide="graduation-cap"></i><b>Skill training</b></span><span class="cr-flip__b">EV technology, sales and leadership training, with certificates.</span></button>
      <button class="cr-flip" type="button" data-anim="up" style="--d:.15s;--c:var(--magenta)"><span class="cr-flip__f"><i data-lucide="trending-up"></i><b>Fast growth</b></span><span class="cr-flip__b">Twice-a-year reviews and clear paths from executive to manager.</span></button>
      <button class="cr-flip" type="button" data-anim="up" style="--d:.2s;--c:#16a34a"><span class="cr-flip__f"><i data-lucide="trophy"></i><b>Performance rewards</b></span><span class="cr-flip__b">Incentives for sales and service targets, and recognition every quarter.</span></button>
      <button class="cr-flip" type="button" data-anim="up" style="--d:.25s;--c:var(--orange)"><span class="cr-flip__f"><i data-lucide="calendar-heart"></i><b>Time that's yours</b></span><span class="cr-flip__b">Paid leave, festival holidays and weekly offs that are respected.</span></button>
    </div>
  </div>
</section>

<section class="sec--l" id="openings">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>03</b> Open roles</div><h2 class="h2" style="margin-top:14px">Find your <span class="it">role.</span></h2></div>
      <div class="cr-tools"><label class="cr-search"><i data-lucide="search"></i><span class="sr">Search roles</span><input id="crQ" type="search" placeholder="Search roles or cities"></label></div></div>
    <div class="chips" id="crDept" role="group" aria-label="Filter by team" style="margin-bottom:22px"></div>
    <div class="cr-jobs" id="crJobs" aria-live="polite"></div>
  </div>
</section>

<section class="sec sec--alt">
  <div class="wrap split">
    <div class="stickyc"><div class="kicker"><b>04</b> How we hire</div><h2 class="h2" style="margin-top:14px">Simple, <span class="it">fair,</span> quick.</h2><p class="lead" style="margin-top:18px">No trick questions. We look at what you can do and how you work with people.</p></div>
    <ol class="tline">
      <li><span class="tline__n">01</span><div><h3>Apply</h3><p>Send the form with your CV. Every application is read by a person.</p></div></li>
      <li><span class="tline__n">02</span><div><h3>Phone screen</h3><p>A short call about the role, location and your expectations.</p></div></li>
      <li><span class="tline__n">03</span><div><h3>Skills round</h3><p>A practical task or a hands-on test — a sales role-play, a wiring fault, a campaign brief.</p></div></li>
      <li><span class="tline__n">04</span><div><h3>Team meet</h3><p>Meet your manager and the team you'll work with.</p></div></li>
      <li><span class="tline__n">05</span><div><h3>Offer</h3><p>A clear written offer. Then your first ride on a Hazra.</p></div></li>
    </ol>
  </div>
</section>

<section class="sec--l" id="apply">
  <div class="wrap split">
    <div class="stickyc">
      <div class="kicker"><b>05</b> Application</div>
      <h2 class="h2" style="margin:14px 0 22px">Apply <span class="it">here.</span></h2>
      <p class="lead">Don't see your role? Choose "General application" — we keep good CVs on file and call when something fits.</p>
      <div class="card cr-sel" id="crPicked" hidden><span class="mono">Applying for</span><h3 id="crPickedT"></h3><p id="crPickedM"></p></div>
      <p class="note" style="margin-top:22px"><i data-lucide="shield-check"></i><span>Hazra never charges a fee for jobs or interviews. Report anyone who asks at <a href="mailto:info@hazraev.com" style="text-decoration:underline">info@hazraev.com</a>.</span></p>
    </div>
    <div>
      <form class="fcard" id="crForm" data-form="/api/applications" data-done="#crDone" novalidate data-anim="up">
        <div class="fgrid">
          <label class="fld full"><span>Position <em>*</em></span><select name="position" id="crPos" required><option value="">Choose a role</option></select></label>
          <label class="fld"><span>Full name <em>*</em></span><input name="name" required data-v="name" autocomplete="name"></label>
          <label class="fld"><span>Mobile number <em>*</em></span><input name="mobile" type="tel" inputmode="numeric" maxlength="13" required data-v="mobile" autocomplete="tel"></label>
          <label class="fld"><span>Email <em>*</em></span><input name="email" type="email" required autocomplete="email"></label>
          <label class="fld"><span>Current city <em>*</em></span><input name="city" required minlength="2" autocomplete="address-level2"></label>
          <label class="fld"><span>Experience <em>*</em></span><select name="experience" required><option value="">Choose one</option><option value="0">Fresher</option><option value="1-2">1–2 years</option><option value="3-5">3–5 years</option><option value="6-10">6–10 years</option><option value="10+">10+ years</option></select></label>
          <label class="fld"><span>Notice period <em>*</em></span><select name="notice" required><option value="">Choose one</option><option value="now">Can join now</option><option value="15">Up to 15 days</option><option value="30">30 days</option><option value="60">60 days</option><option value="90">90 days</option></select></label>
          <label class="fld full"><span>LinkedIn / portfolio</span><input name="profile_url" type="url" data-v="url" placeholder="https://"><small>Optional.</small></label>
          <div class="fld full"><span>CV / résumé <em>*</em></span><label class="file"><input type="file" name="resume" accept=".pdf,.doc,.docx" data-max="2048" required><i data-lucide="file-up"></i><div><b>Upload your CV</b><span>PDF or Word · max 2 MB</span></div></label></div>
          <label class="fld full"><span>Why Hazra? (optional)</span><textarea name="note" maxlength="1500" placeholder="A few lines about you and what you're looking for"></textarea></label>
          <label class="cb full"><input type="checkbox" name="consent" required> I confirm the details are correct and agree that Hazra may store my application for hiring.</label>
        </div>
        <div class="factions"><button class="btn btn--flame" type="submit">Send application <i data-lucide="send"></i></button><small>We reply to every application.</small></div>
      </form>
      <div class="fcard done" id="crDone" hidden><span class="done__ic"><i data-lucide="rocket"></i></span><h3>Application sent</h3><p>Thank you for applying. Our hiring team will review your CV and get back to you.</p><div data-proto></div><button class="btn btn--line" type="button" data-reset="#crForm">Apply for another role</button></div>
    </div>
  </div>
</section>

<section class="faq">
  <div class="wrap faq__grid">
    <div><div class="kicker"><b>06</b> Careers FAQ</div><h2 class="h2" style="margin-top:14px" data-anim="left">Before you <span class="it">apply.</span></h2></div>
    <div id="faqList"></div>
  </div>
</section>
</main>
<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'career'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'career'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'career'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script id="career-data" type="application/json">@json($openings ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
<script src="{{ asset_v('scripts/pages/career.js') }}" defer></script>
</body>
</html>
