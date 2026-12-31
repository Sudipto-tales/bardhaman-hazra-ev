<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title>Contests | Hazra Electrical Bike</title>
<meta name="description" content="Hazra Electrical Bike contests — ride, create and win. Ongoing and upcoming contests, prizes, how to take part and the entry form.">
<link rel="canonical" href="https://hazraelectricalbike.com/contest.html">
<meta property="og:type" content="website"><meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Contests | Hazra Electrical Bike">
<meta property="og:description" content="Hazra Electrical Bike contests — ride, create and win. Ongoing and upcoming contests, prizes, how to take part and the entry form.">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/dynamo-hero-night.webp">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('assets/hazraev.png') }}" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset_v('styles/site.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/nav.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/site-chrome.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/pages/contest.css') }}">
<script src="https://unpkg.com/lucide@0.544.0/dist/umd/lucide.min.js" defer></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="sbar" id="sbar"></div>
<div class="cur" id="cur"></div><div class="cur-ring" id="curRing"></div>
<!-- SITE:NAV -->
@include('site.partials.nav', ['page' => 'contest'])
<!-- /SITE:NAV -->
<main id="main">
<section class="ct-hero">
  <div class="wrap">
    <nav class="phero__crumb" aria-label="Breadcrumb"><a href="{{ route('site.index') }}">Home</a><span>/</span><span aria-current="page">Contests</span></nav>
    <div class="ct-hero__grid">
      <h1 class="ct-hero__t" data-lines><span class="ln"><span>Ride.</span></span><span class="ln"><span class="ct-out">Create.</span></span><span class="ln"><span><span class="it grad">Win.</span></span></span></h1>
      <div class="ct-badge" aria-hidden="true">
        <svg viewBox="0 0 200 200"><defs><path id="ctCirc" d="M100,100 m-78,0 a78,78 0 1,1 156,0 a78,78 0 1,1 -156,0"/></defs>
          <text><textPath href="#ctCirc">HAZRA CONTESTS ✦ RIDE ✦ CREATE ✦ WIN ✦ HAZRA CONTESTS ✦ RIDE ✦ CREATE ✦ WIN ✦</textPath></text></svg>
        <span><i data-lucide="trophy"></i></span>
      </div>
    </div>
    <div class="ct-hero__foot" data-anim="up">
      <p>Film your rides, share your city and win scooters, accessories and service packs. New contests every season — open to every rider in India.</p>
      <div class="phero__cta"><a class="btn btn--flame" href="#enter">Enter the contest <i data-lucide="arrow-right"></i></a><a class="btn btn--line" href="#contests">All contests</a></div>
    </div>
  </div>
  <div class="ct-spark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
</section>

<section class="sec" style="padding-top:0" aria-labelledby="ctFeatT">
  <div class="wrap">
    <article class="ct-feat" data-anim="iris">
      <video src="{{ asset('assets/1.mp4') }}" poster="{{ site_image('video-poster.png') }}" muted loop playsinline autoplay preload="metadata" aria-hidden="true"></video>
      <div class="ct-feat__in">
        <span class="tag tag--flame ct-live"><i></i><span id="ctFeatState">Live now</span></span>
        <h2 class="ct-feat__t" id="ctFeatT">Winter Reels <span class="it">Challenge</span></h2>
        <p>Shoot a 15–60 second reel of your Hazra ride, post it with <b>#HazraWinterRide</b> and tag <b>@hazraev</b>. Most creative reels win.</p>
        <div class="ct-clock" id="ctClock" role="timer" aria-label="Time left to enter">
          <div><b data-u="d">00</b><span>Days</span></div><div><b data-u="h">00</b><span>Hours</span></div><div><b data-u="m">00</b><span>Min</span></div><div><b data-u="s">00</b><span>Sec</span></div>
        </div>
        <div class="phero__cta"><a class="btn btn--flame" href="#enter">Submit your reel <i data-lucide="arrow-right"></i></a><span class="mono" id="ctFeatDates" style="color:#fffc;align-self:center"></span></div>
      </div>
      <div class="cut cut--br"><a class="rbtn" href="#prizes" aria-label="See the prizes"><i data-lucide="gift"></i></a></div>
    </article>
  </div>
</section>

<section class="sec--l sec--ink" id="prizes">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>01</b> Prizes · Winter Reels</div><h2 class="h2" style="margin-top:14px">What you <span class="it">can win.</span></h2></div>
      <p class="lead" style="color:#a69d92">Winners are picked by a Hazra jury on creativity, storytelling and ride safety. Ten more riders get Hazra merchandise.</p></div>
    <div class="ct-pod">
      <div class="ct-pod__c" data-anim="rise" style="--d:.15s;--h:62%"><div class="ct-pod__p"><i data-lucide="gem"></i><b>Smart helmet + accessories kit</b></div><div class="ct-pod__bar"><span>2</span></div></div>
      <div class="ct-pod__c ct-pod__c--1" data-anim="rise" style="--h:86%"><div class="ct-pod__p"><i data-lucide="crown"></i><b>A brand-new Hazra electric scooter</b></div><div class="ct-pod__bar"><span>1</span></div></div>
      <div class="ct-pod__c" data-anim="rise" style="--d:.3s;--h:44%"><div class="ct-pod__p"><i data-lucide="wrench"></i><b>One year of free service</b></div><div class="ct-pod__bar"><span>3</span></div></div>
    </div>
  </div>
</section>

<section class="sec--l" id="contests">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>02</b> Contest calendar</div><h2 class="h2" style="margin-top:14px">Every <span class="it">season.</span></h2></div>
      <div class="chips" role="tablist" aria-label="Filter contests" id="ctTabs">
        <button class="chip on" role="tab" aria-selected="true" data-st="live" type="button">Ongoing <em data-n="live"></em></button>
        <button class="chip" role="tab" aria-selected="false" data-st="soon" type="button">Upcoming <em data-n="soon"></em></button>
        <button class="chip" role="tab" aria-selected="false" data-st="past" type="button">Past <em data-n="past"></em></button></div></div>
    <div class="ct-list" id="ctList" role="tabpanel" aria-live="polite"></div>
  </div>
</section>

<section class="sec sec--alt">
  <div class="wrap">
    <div class="head"><div><div class="kicker"><b>03</b> How to take part</div><h2 class="h2" style="margin-top:14px">Four <span class="it">steps.</span></h2></div></div>
    <ol class="hsteps ct-steps" style="--n:4">
      <li data-anim="tilt"><i data-lucide="video"></i><h3>Ride &amp; record</h3><p>Film your ride safely — helmet on, phone mounted or with a friend filming.</p></li>
      <li data-anim="tilt" style="--d:.08s"><i data-lucide="hash"></i><h3>Post publicly</h3><p>Upload to Instagram or YouTube with the contest hashtag and tag @hazraev.</p></li>
      <li data-anim="tilt" style="--d:.16s"><i data-lucide="link"></i><h3>Submit the link</h3><p>Paste your post link in the form below before the contest closes.</p></li>
      <li data-anim="tilt" style="--d:.24s"><i data-lucide="party-popper"></i><h3>Get featured</h3><p>Winners are announced on our socials and contacted by phone.</p></li>
    </ol>
  </div>
</section>

<section class="sec--l" id="enter">
  <div class="wrap split">
    <div class="stickyc">
      <div class="kicker"><b>04</b> Entry form</div>
      <h2 class="h2" style="margin:14px 0 22px">Drop your <span class="it">entry.</span></h2>
      <p class="lead">One entry per person per contest. Your post must stay public until winners are announced.</p>
      <ul class="ticks" style="margin-top:26px"><li>Must be 18+ with a valid licence when riding</li><li>Original content only — no reposts</li><li>Ride safely; stunts are disqualified</li></ul>
    </div>
    <div>
      <form class="fcard" id="ctForm" data-form="/api/contest-entries" data-done="#ctDone" novalidate data-anim="up">
        <div class="fgrid">
          <label class="fld full"><span>Contest <em>*</em></span><select name="contest" id="ctSel" required><option value="">Choose a contest</option></select></label>
          <label class="fld"><span>Full name <em>*</em></span><input name="name" required data-v="name" autocomplete="name"></label>
          <label class="fld"><span>Mobile number <em>*</em></span><input name="mobile" type="tel" inputmode="numeric" maxlength="13" required data-v="mobile" autocomplete="tel"></label>
          <label class="fld"><span>Email <em>*</em></span><input name="email" type="email" required autocomplete="email"></label>
          <label class="fld"><span>City <em>*</em></span><input name="city" required minlength="2" autocomplete="address-level2"></label>
          <label class="fld full"><span>Post link <em>*</em></span><input name="post_url" type="url" required data-v="url" placeholder="https://www.instagram.com/reel/…"><small>Instagram reel or YouTube Short — must be public.</small></label>
          <label class="fld"><span>Social handle <em>*</em></span><input name="handle" required data-v="handle" placeholder="@yourname"></label>
          <label class="fld"><span>Do you own a Hazra?</span><select name="owner"><option value="">Choose one</option><option value="yes">Yes</option><option value="no">Not yet</option></select></label>
          <label class="fld full"><span>Caption / story (optional)</span><textarea name="story" maxlength="600" placeholder="Where did you ride? What's the story?"></textarea></label>
          <label class="cb full"><input type="checkbox" name="terms" required> I'm 18+ and accept the contest rules. Hazra may share my entry on its channels with credit.</label>
        </div>
        <div class="factions"><button class="btn btn--flame" type="submit">Submit entry <i data-lucide="send"></i></button><small>Entries are reviewed within 48 hours.</small></div>
      </form>
      <div class="fcard done" id="ctDone" hidden><span class="done__ic"><i data-lucide="party-popper"></i></span><h3>You're in!</h3><p>Your entry is received. Keep the post public — winners are announced on our socials and contacted by phone.</p><div data-proto></div><button class="btn btn--line" type="button" data-reset="#ctForm">Submit another entry</button></div>
    </div>
  </div>
</section>

<section class="faq">
  <div class="wrap faq__grid">
    <div><div class="kicker"><b>05</b> Rules &amp; FAQ</div><h2 class="h2" style="margin-top:14px" data-anim="left">The fine <span class="it">print.</span></h2></div>
    <div id="faqList"></div>
  </div>
</section>
<canvas class="ct-confetti" id="ctConfetti" aria-hidden="true"></canvas>
</main>
<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'contest'])
<!-- /SITE:FOOT -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'contest'])
<!-- /SITE:DOCK -->
@include('site.partials.api', ['page' => 'contest'])
<script src="{{ asset_v('scripts/chrome.js') }}" defer></script>
<script src="{{ asset_v('scripts/data.js') }}" defer></script>
<script src="{{ asset_v('scripts/site.js') }}" defer></script>
<script src="{{ asset_v('scripts/pages/contest.js') }}" defer></script>
</body>
</html>
