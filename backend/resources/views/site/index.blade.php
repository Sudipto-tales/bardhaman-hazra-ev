<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="google-site-verification" content="Q4FWGLTexIVX2B-2jie8q39ECbwaq2fqtEXgayv8XW8" />
<script>
(function(){try{var t=localStorage.getItem('theme')||localStorage.getItem('vm-theme');
if(!t)t=matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';
document.documentElement.setAttribute('data-theme',t);}catch(e){}})();
</script>
<title>Hazra Electrical Bike — Follow Elegant</title>
<meta name="description" content="Hazra Electrical Bike — electric scooters built for everyday Indian riding. Compare models, calculate your savings, read rider reviews and book a free test ride.">
<link rel="icon" href="{{ asset('assets/hazraev.png') }}" type="image/png">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Hazra Electrical Bike">
<meta property="og:title" content="Hazra Electrical Bike — Follow Elegant">
<meta property="og:description" content="Hazra Electrical Bike — electric scooters built for everyday Indian riding. Book a test drive or find a dealership near you.">
<meta property="og:url" content="https://hazraelectricalbike.com/">
<meta property="og:image" content="https://hazraelectricalbike.com/assets/dynamo-hero.webp">
<meta name="twitter:card" content="summary_large_image">
<link rel="canonical" href="https://hazraelectricalbike.com/">
<link rel="apple-touch-icon" href="{{ asset('assets/hazraev.png') }}">
<script type="application/ld+json">
{"@@context":"https://schema.org","@type":"Organization",
 "name":"Hazra Electrical Bike",
 "url":"https://hazraelectricalbike.com/",
 "logo":"https://hazraelectricalbike.com/assets/hazraev.png",
 "description":"Electric scooters built for everyday Indian riding."}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<script src="https://unpkg.com/lucide@0.544.0/dist/umd/lucide.min.js"></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js"></script>
<!--
  DESIGN: "Editorial Spec Sheet × Notched Cards"
  Paper + ink, brand flame accent, violet second voice.
  Anton display / Instrument Serif italic / JetBrains Mono numbers / Inter text.
  Signature shape: the NOTCH — an inverted-radius plate cut into a card's
  corner (.cut). The plate is painted in --bg, so a notch inside a card
  sets --bg to whatever surface sits behind that card.
-->
<style>
:root{
  --paper:#f3efe7; --paper-2:#e9e3d7; --card:#fbf9f4;
  --ink:#15110e; --ink-2:#5d564e; --rule:#15110e22;
  --flame:#f0532b; --orange:#f7941d; --violet:#7b2ff7; --blue:#12a5e0; --magenta:#a41fbf; --indigo:#3a1a6b;
  --grad:linear-gradient(96deg,var(--violet),var(--magenta) 30%,var(--flame) 66%,var(--orange));
  --gstar:#fbbc04;
  --display:'Anton',Impact,sans-serif; --serif:'Instrument Serif',Georgia,serif;
  --sans:'Inter',system-ui,sans-serif; --mono:'JetBrains Mono',ui-monospace,monospace;
  --ease:cubic-bezier(.2,.8,.2,1); --gut:clamp(14px,2.2vw,36px); --maxw:1680px;

  /* ── TYPE SCALE — every font size on the page resolves to one of these ──
     text (Inter / JetBrains Mono) */
  --fs-micro:10.5px;   /* tiny mono badges */
  --fs-label:11px;     /* mono labels, tags */
  --fs-meta:12px;      /* mono kickers, meta lines */
  --fs-sm:13px;        /* chips, small UI */
  --fs-body-s:14px;    /* card copy, notes */
  --fs-body:15px;      /* list + card body */
  --fs-base:16px;      /* page body */
  --fs-lead:clamp(16px,.9rem + .3vw,18px);      /* intro paragraphs */
  --fs-title:clamp(16px,.95rem + .2vw,18px);    /* sans card titles */
  --fs-h4:clamp(18px,1rem + .7vw,26px);         /* sans headlines, manifesto */
  --fs-h3:clamp(22px,1.2rem + .9vw,30px);       /* quiz questions */
  /* display (Anton) */
  --fs-d-xs:clamp(24px,1.4rem + .6vw,32px);     /* card names, tile titles */
  --fs-d-s:clamp(26px,1.3rem + 1.2vw,40px);     /* figures in rows, news titles */
  --fs-d-m:clamp(32px,1.4rem + 2.6vw,60px);     /* panel titles */
  --fs-d-l:clamp(38px,1.4rem + 4vw,84px);       /* feature titles */
  --fs-d-xl:clamp(42px,1.2rem + 6.2vw,112px);   /* section titles */
  --fs-d-mega:clamp(60px,14vw,230px);           /* outline words, final CTA */
  /* numbers (Anton) */
  --fs-n-m:clamp(40px,1.8rem + 2.4vw,64px);
  --fs-n-l:clamp(52px,2.6rem + 3.6vw,92px);
  --fs-n-xl:clamp(60px,2.4rem + 7.4vw,140px);

  /* section rhythm */
  --sec-l:clamp(72px,9vw,130px);
  --sec-m:clamp(56px,7vw,100px);
  --sec-s:clamp(36px,4.5vw,60px);
}
@media (prefers-color-scheme:dark){:root:not([data-theme="light"]){
  --paper:#110e0c; --paper-2:#1d1915; --card:#1a1613; --ink:#f3efe7; --ink-2:#a69d92; --rule:#f3efe722;}}
:root[data-theme="dark"]{--paper:#110e0c; --paper-2:#1d1915; --card:#1a1613; --ink:#f3efe7; --ink-2:#a69d92; --rule:#f3efe722;}

*{box-sizing:border-box;margin:0;padding:0}
html.lenis,html.lenis body{height:auto}
.lenis.lenis-smooth{scroll-behavior:auto!important}
body{background:var(--paper);color:var(--ink);font:400 var(--fs-base)/1.6 var(--sans);overflow-x:clip;transition:background .4s,color .4s}
html.intro-on body{overflow:hidden}
img,video{display:block;max-width:100%}
a{color:inherit;text-decoration:none}
button{font:inherit;color:inherit;background:none;border:0;cursor:pointer}
svg.lucide{width:1em;height:1em;stroke-width:2}
.wrap{max-width:var(--maxw);margin:0 auto;padding:0 var(--gut)}
.it{font-family:var(--serif);font-style:italic;font-weight:400;text-transform:none;letter-spacing:0}
.grad{background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent}
.kicker{font:600 var(--fs-meta)/1 var(--mono);letter-spacing:.14em;text-transform:uppercase;display:flex;gap:10px;align-items:center;color:var(--ink-2)}
.kicker b{color:var(--flame);font-weight:600}
.h2{font:400 var(--fs-d-xl)/.92 var(--display);text-transform:uppercase;letter-spacing:-.01em}
.h2 .it{font-size:1.08em}
.head{display:flex;justify-content:space-between;align-items:flex-end;gap:24px;flex-wrap:wrap;margin-bottom:44px}
.head p.lead{max-width:460px;color:var(--ink-2);font-size:var(--fs-lead)}
section{position:relative}

/* ── buttons ── */
.btn{display:inline-flex;align-items:center;gap:10px;padding:16px 26px;border-radius:999px;font:600 var(--fs-body-s)/1 var(--sans);letter-spacing:.02em;transition:transform .3s var(--ease),color .3s;position:relative;overflow:hidden;isolation:isolate;white-space:nowrap}
.btn--ink{background:var(--ink);color:var(--paper)}
.btn--line{border:1.5px solid var(--ink)}
.btn--flame{background:var(--flame);color:#fff}
.btn::before{content:"";position:absolute;inset:0;background:var(--flame);transform:translateY(101%);transition:transform .45s var(--ease);z-index:-1;border-radius:inherit}
.btn--flame::before{background:var(--ink)}
.btn:hover::before{transform:none}
.btn:hover{color:#fff}
.btn--flame:hover{color:var(--paper)}
.btn svg{transition:transform .3s var(--ease)}
.btn:hover svg{transform:translateX(4px) rotate(-45deg)}
.rbtn{width:56px;height:56px;border-radius:50%;background:var(--ink);color:var(--paper);display:grid;place-items:center;font-size:22px;transition:transform .5s var(--ease),background .3s;flex:none}
.rbtn:hover,a:hover>.rbtn{transform:rotate(-45deg);background:var(--flame);color:#fff}

/* ══ THE NOTCH — inverted-radius corner plates ══ */
.cut{position:absolute;background:var(--bg,var(--paper));z-index:3;display:flex;align-items:center;gap:8px;--r:22px}
.cut::before,.cut::after{content:"";position:absolute;width:var(--r);height:var(--r);pointer-events:none}
.cut--br{right:0;bottom:0;padding:10px 0 0 10px;border-top-left-radius:var(--r)}
.cut--br::before{right:0;bottom:100%;background:radial-gradient(circle at 0 0,transparent calc(var(--r) - .5px),var(--bg,var(--paper)) var(--r))}
.cut--br::after{bottom:0;right:100%;background:radial-gradient(circle at 0 0,transparent calc(var(--r) - .5px),var(--bg,var(--paper)) var(--r))}
.cut--tl{left:0;top:0;padding:0 10px 10px 0;border-bottom-right-radius:var(--r)}
.cut--tl::before{left:0;top:100%;background:radial-gradient(circle at 100% 100%,transparent calc(var(--r) - .5px),var(--bg,var(--paper)) var(--r))}
.cut--tl::after{top:0;left:100%;background:radial-gradient(circle at 100% 100%,transparent calc(var(--r) - .5px),var(--bg,var(--paper)) var(--r))}
.cut--tr{right:0;top:0;padding:0 0 10px 10px;border-bottom-left-radius:var(--r)}
.cut--tr::before{right:0;top:100%;background:radial-gradient(circle at 0 100%,transparent calc(var(--r) - .5px),var(--bg,var(--paper)) var(--r))}
.cut--tr::after{top:0;right:100%;background:radial-gradient(circle at 0 100%,transparent calc(var(--r) - .5px),var(--bg,var(--paper)) var(--r))}
.cut--bl{left:0;bottom:0;padding:10px 10px 0 0;border-top-right-radius:var(--r)}
.cut--bl::before{left:0;bottom:100%;background:radial-gradient(circle at 100% 0,transparent calc(var(--r) - .5px),var(--bg,var(--paper)) var(--r))}
.cut--bl::after{bottom:0;left:100%;background:radial-gradient(circle at 100% 0,transparent calc(var(--r) - .5px),var(--bg,var(--paper)) var(--r))}
.tag{font:600 var(--fs-label)/1 var(--mono);letter-spacing:.1em;text-transform:uppercase;padding:10px 14px;border-radius:999px;background:var(--card);color:var(--ink);border:1px solid var(--rule);display:inline-flex;gap:8px;align-items:center;white-space:nowrap}
.tag--ink{background:var(--ink);color:var(--paper);border-color:var(--ink)}
.tag--flame{background:var(--flame);color:#fff;border-color:var(--flame)}

/* ── reveal verbs ── */
[data-anim]{transition:opacity .9s var(--ease),transform .9s var(--ease),filter .9s var(--ease),clip-path 1.1s var(--ease);transition-delay:var(--d,0s)}
[data-anim="up"]{opacity:0;transform:translateY(40px)}
[data-anim="left"]{opacity:0;transform:translateX(-60px)}
[data-anim="right"]{opacity:0;transform:translateX(60px)}
[data-anim="scale"]{opacity:0;transform:scale(.88)}
[data-anim="blur"]{opacity:0;filter:blur(14px);transform:translateY(12px)}
[data-anim="clip"]{clip-path:inset(0 100% 0 0)}
[data-anim="rise"]{clip-path:inset(100% 0 0 0);transform:translateY(30px)}
[data-anim="iris"]{clip-path:circle(0% at 50% 50%)}
[data-anim="tilt"]{opacity:0;transform:perspective(900px) rotateX(35deg) translateY(60px)}
[data-anim].in{opacity:1;transform:none;filter:none;clip-path:inset(0 0 0 0)}
[data-anim="iris"].in{clip-path:circle(75% at 50% 50%)}

/* ══════════ INTRO MOTION GRAPHIC ══════════ */
.intro{position:fixed;inset:0;z-index:200;color:#f3efe7;display:grid;place-items:center;cursor:pointer}
.intro__cols{position:absolute;inset:0;display:grid;grid-template-columns:repeat(5,1fr)}
.intro__cols i{background:#120f0d;margin:0 -1px;transition:transform 1s var(--ease);transition-delay:calc(var(--k)*70ms)}
.intro.out .intro__cols i{transform:translateY(-101%)}
.intro.out .intro__cols i:nth-child(even){transform:translateY(101%)}
.intro__lines{position:absolute;inset:0;overflow:hidden;pointer-events:none;transition:opacity .4s}
.intro.out .intro__lines{opacity:0}
.intro__lines i{position:absolute;left:0;height:2px;border-radius:2px;background:linear-gradient(90deg,transparent,var(--c));animation:streak var(--t) linear infinite;animation-delay:var(--dl);opacity:.7}
@keyframes streak{from{transform:translateX(-40vw)}to{transform:translateX(140vw)}}
.intro__core{position:relative;display:grid;justify-items:center;gap:22px;transition:transform .8s var(--ease),opacity .5s}
.intro.out .intro__core{transform:scale(.7);opacity:0}
.intro__ring{width:170px;height:170px}
.intro__ring circle{fill:none;stroke-width:3}
.intro__ring .trk{stroke:#f3efe71c}
.intro__ring .bar{stroke:url(#ig);stroke-linecap:round;stroke-dasharray:440;stroke-dashoffset:440;transform:rotate(-90deg);transform-origin:center}
.intro__bolt{fill:transparent;stroke:#f7941d;stroke-width:2.5;stroke-linejoin:round;stroke-dasharray:200;stroke-dashoffset:200;animation:draw 1.2s var(--ease) .2s forwards,boltfill .5s ease 1.2s forwards}
@keyframes draw{to{stroke-dashoffset:0}}
@keyframes boltfill{to{fill:#f7941d}}
.intro.full .intro__ring{animation:flash .5s ease}
@keyframes flash{50%{filter:drop-shadow(0 0 30px #f7941d) brightness(1.6)}}
.intro__word{font:400 clamp(56px,10vw,120px)/.9 var(--display);letter-spacing:.06em;display:flex;overflow:hidden}
.intro__word span{display:inline-block;transform:translateY(110%);animation:rise .9s var(--ease) forwards;animation-delay:calc(.5s + var(--i)*70ms)}
.intro__meta{font:600 var(--fs-meta) var(--mono);letter-spacing:.2em;display:flex;gap:14px;align-items:center;opacity:.7}
.intro__meta b{font-size:22px;color:#f7941d;letter-spacing:0;min-width:3ch}
.intro__skip{position:absolute;bottom:26px;right:var(--gut);font:600 var(--fs-label) var(--mono);letter-spacing:.16em;opacity:.5}
.intro__tl{position:absolute;bottom:26px;left:var(--gut);font:600 var(--fs-label) var(--mono);letter-spacing:.16em;opacity:.5}
.intro.out .intro__skip,.intro.out .intro__tl{opacity:0}
@keyframes rise{to{transform:none}}

/* ══════════ CURSOR ══════════ */
.cur,.cur-ring{position:fixed;left:0;top:0;pointer-events:none;z-index:150;border-radius:50%}
.cur{width:8px;height:8px;background:var(--flame)}
.cur-ring{width:38px;height:38px;border:1.5px solid var(--ink);display:grid;place-items:center;transition:width .35s var(--ease),height .35s var(--ease),background .3s,border-color .3s;font:600 var(--fs-label) var(--mono);letter-spacing:.08em;color:transparent;text-transform:uppercase}
.cur-ring.big{width:84px;height:84px;background:var(--flame);border-color:var(--flame);color:#fff}
.cur-ring.hov{width:60px;height:60px;border-color:var(--flame)}
@media (hover:none),(pointer:coarse){.cur,.cur-ring{display:none}}


/* ══════════ HERO ══════════ */
html:not(.ready) .hero, html:not(.ready) .hero *{animation-play-state:paused!important}
.hero{padding:80px 0 0;overflow:hidden}
.hero__stage{position:relative;max-width:var(--maxw);margin:0 auto;padding:0 10px}
.hero__img{--bg:var(--paper);position:relative;height:calc(100svh - 92px);min-height:600px;max-height:980px;border-radius:32px;overflow:hidden;background:var(--paper-2);animation:unveil 1.4s var(--ease) .3s both;color:#fff}
@keyframes unveil{from{clip-path:inset(40% 30% 40% 30% round 32px)}to{clip-path:inset(0 0 0 0 round 32px)}}
.hero__img>img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:62% 60%;will-change:transform;animation:zoomin 2.2s var(--ease) .3s both}
@keyframes zoomin{from{transform:scale(1.35)}}
.hero__img::after{content:"";position:absolute;inset:0;z-index:1;pointer-events:none;background:linear-gradient(90deg,#0b0907d9 0%,#0b090799 32%,#0b090700 62%),linear-gradient(0deg,#0b090780,#0b090700 35%)}
.hero__ov{position:absolute;z-index:2;left:0;top:0;bottom:0;width:min(820px,100%);padding:clamp(64px,9vh,110px) clamp(22px,4vw,64px) clamp(52px,8vh,84px);display:flex;flex-direction:column;justify-content:space-between;gap:24px}
.hero__title{font:400 clamp(54px,min(8.6vw,14.5vh),164px)/.84 var(--display);text-transform:uppercase;letter-spacing:-.02em;margin-top:18px}
.split{display:inline-block;overflow:hidden;vertical-align:top;padding-bottom:.04em}
.split .ch{display:inline-block;transform:translateY(105%);animation:rise 1s var(--ease) forwards;animation-delay:calc(var(--i)*35ms + .1s)}
.hero__title .it{font-size:.9em;color:var(--orange)}
.hero__side{max-width:470px;display:grid;gap:18px}
.hero__ov .kicker,.hero__side>*{opacity:0;animation:fadeup .9s var(--ease) forwards;animation-delay:var(--d)}
.hero__ov .kicker{color:#ffffffc0}
@keyframes fadeup{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:none}}
.hero__side p{color:#ffffffd0;font-size:var(--fs-lead)}
.hero__side .btn--line{color:#fff;border-color:#ffffff99}
.hero__facts{display:flex;gap:clamp(18px,3vw,40px);padding-top:18px;border-top:1px solid #ffffff33}
.hero__facts b{display:block;font:400 var(--fs-d-s)/1 var(--display)}
.hero__facts small{font:600 var(--fs-micro) var(--mono);letter-spacing:.1em;text-transform:uppercase;color:#ffffffa0}
.gchip{display:inline-flex;align-items:center;gap:10px;padding:10px 16px 10px 10px;border-radius:999px;background:#ffffff1f;border:1px solid #ffffff33;backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);width:max-content;font-size:var(--fs-body-s);color:#fff}
.gchip__g{width:28px;height:28px;border-radius:50%;background:#fff;display:grid;place-items:center;box-shadow:0 1px 3px #0002}
.gchip b{font-family:var(--mono)}
.stars{color:var(--gstar);letter-spacing:1px}
.hero__img .cut{z-index:3}
@media (max-width:800px){
  .hero{padding-top:76px}.hero__stage{padding:0 8px}
  .hero__img{height:auto;min-height:calc(100svh - 84px);max-height:none;border-radius:24px}
  .hero__img>img{object-position:72% 50%}
  .hero__img::after{background:linear-gradient(0deg,#0b0907f0 0%,#0b0907b0 55%,#0b090740 100%)}
  .hero__ov{position:relative;width:100%;min-height:calc(100svh - 84px);padding:70px 20px 26px}
  .hero__facts{flex-wrap:wrap}
}
.hero__img .dark{display:none}
:root[data-theme="dark"] .hero__img .light{display:none}
:root[data-theme="dark"] .hero__img .dark{display:block}
.hero__img .cut{opacity:0;animation:fadeup .8s var(--ease) 1.3s forwards}
.hero__orbitwrap{position:relative;width:96px;height:96px;display:grid;place-items:center}
.hero__orbit{position:absolute;inset:0;animation:spin 16s linear infinite}
.hero__orbit text{font:600 9.5px var(--mono);letter-spacing:.28em;fill:var(--ink);text-transform:uppercase}
@keyframes spin{to{transform:rotate(360deg)}}
.spec-tag{position:absolute;font:600 var(--fs-meta)/1.3 var(--mono);background:var(--card);color:var(--ink);padding:8px 12px;border-radius:10px;box-shadow:0 10px 30px #0000001a;opacity:0;animation:pop .7s var(--ease) forwards;z-index:2}
.spec-tag small{display:block;color:var(--ink-2);font-weight:400}
.spec-tag::before{content:"";position:absolute;width:8px;height:8px;border-radius:50%;background:var(--flame);left:-4px;top:50%;margin-top:-4px;box-shadow:0 0 0 6px #f0532b33;animation:ping 2s infinite}
@keyframes pop{from{opacity:0;transform:scale(.6) translateY(10px)}to{opacity:1;transform:none}}
@keyframes ping{50%{box-shadow:0 0 0 12px #f0532b00}}
@media (max-width:1100px){.spec-tag{display:none}}
@media (max-width:700px){.spec-tag{display:none}.hero__orbitwrap{width:60px;height:60px}.hero__orbit{display:none}}

/* ── HERO · glossy glass ──
   Frosted, glossy panels float over the photo (no notched paper plates).
   Each panel: tinted fill + backdrop blur + a top-down gloss highlight
   (::before) + a bright inner rim. Light glass in light theme, smoked
   glass in dark theme. */
.hero{--hg-fill:linear-gradient(150deg,rgba(255,255,255,.66),rgba(255,255,255,.30));--hg-edge:rgba(255,255,255,.75);
  --hg-gloss:linear-gradient(172deg,rgba(255,255,255,.75) 0%,rgba(255,255,255,.18) 34%,rgba(255,255,255,0) 52%);
  --hg-ink:#15110e;--hg-ink-2:#3e3832;--hg-rule:rgba(21,17,14,.14);--hg-pill:rgba(255,255,255,.6)}
:root[data-theme="dark"] .hero{--hg-fill:linear-gradient(150deg,rgba(40,33,28,.62),rgba(18,14,12,.38));--hg-edge:rgba(255,255,255,.18);
  --hg-gloss:linear-gradient(172deg,rgba(255,255,255,.16) 0%,rgba(255,255,255,.04) 34%,rgba(255,255,255,0) 52%);
  --hg-ink:#f6f2ea;--hg-ink-2:#d2c9be;--hg-rule:rgba(255,255,255,.16);--hg-pill:rgba(30,25,21,.55)}
@media (prefers-color-scheme:dark){:root:not([data-theme="light"]) .hero{--hg-fill:linear-gradient(150deg,rgba(40,33,28,.62),rgba(18,14,12,.38));--hg-edge:rgba(255,255,255,.18);
  --hg-gloss:linear-gradient(172deg,rgba(255,255,255,.16) 0%,rgba(255,255,255,.04) 34%,rgba(255,255,255,0) 52%);
  --hg-ink:#f6f2ea;--hg-ink-2:#d2c9be;--hg-rule:rgba(255,255,255,.16);--hg-pill:rgba(30,25,21,.55)}}
.glass{position:relative;isolation:isolate;background:var(--hg-fill);border:1px solid var(--hg-edge);color:var(--hg-ink);
  -webkit-backdrop-filter:blur(26px) saturate(1.8);backdrop-filter:blur(26px) saturate(1.8);
  box-shadow:inset 0 1px 1px rgba(255,255,255,.85),inset 0 -18px 30px -22px rgba(255,255,255,.5),0 30px 70px -28px rgba(8,6,4,.55)}
.glass::before{content:"";position:absolute;inset:0;border-radius:inherit;background:var(--hg-gloss);pointer-events:none;z-index:-1}
:root[data-theme="dark"] .glass{box-shadow:inset 0 1px 1px rgba(255,255,255,.22),0 30px 70px -28px rgba(0,0,0,.7)}

/* lighter scrim: only the title corner is darkened, the rest of the photo stays bright */
.hero__img::after{background:radial-gradient(75% 65% at 0% 0%,#0b0907a6,#0b090700 72%),linear-gradient(0deg,#0b090759,#0b090700 30%)}
.hero__title{color:#fff;text-shadow:0 2px 30px rgba(0,0,0,.25)}

/* the side panel is one glass card that fades in as a whole */
.hero__side{padding:clamp(20px,2vw,28px);border-radius:30px;gap:16px;max-width:480px;opacity:0;animation:fadeup .9s var(--ease) .85s forwards}
.hero__side>*{opacity:1;animation:none}
.hero__side p{color:var(--hg-ink-2);font-size:var(--fs-base)}
.hero__side .btn--line{color:var(--hg-ink);border-color:var(--hg-rule);background:var(--hg-pill)}
.hero__side .btn--flame{box-shadow:inset 0 1px 0 rgba(255,255,255,.45),0 10px 24px -10px #f0532b}
.hero__side .gchip{background:var(--hg-pill);border-color:var(--hg-edge);color:var(--hg-ink);backdrop-filter:none;-webkit-backdrop-filter:none}
.hero__facts{border-top-color:var(--hg-rule);padding-top:16px}
.hero__facts small{color:var(--hg-ink-2)}

/* notch plates become floating glass pieces */
.hero__img .cut{background:none;padding:0;margin:clamp(14px,1.6vw,22px)}
.hero__img .cut::before,.hero__img .cut::after{display:none}
.hero__img .cut .tag--flame{padding:12px 16px;box-shadow:inset 0 1px 0 rgba(255,255,255,.45),0 12px 30px -12px #f0532b}
.hero__orbitwrap{border-radius:50%;width:112px;height:112px}
.hero__orbit{inset:8px;width:calc(100% - 16px);height:calc(100% - 16px)}
.hero__orbit text{fill:var(--hg-ink)}
.spec-tag{background:var(--hg-fill);color:var(--hg-ink);border:1px solid var(--hg-edge);border-radius:14px;
  -webkit-backdrop-filter:blur(18px) saturate(1.7);backdrop-filter:blur(18px) saturate(1.7);
  box-shadow:inset 0 1px 1px rgba(255,255,255,.8),0 14px 34px -14px rgba(8,6,4,.5)}
.spec-tag small{color:var(--hg-ink-2)}
@media (max-width:800px){
  .hero__img::after{background:linear-gradient(180deg,#0b0907a6 0%,#0b090726 45%,#0b090766 100%)}
  .hero__side{max-width:none;border-radius:24px}
}
@media (max-width:700px){.hero__orbitwrap{width:64px;height:64px}}

@keyframes marq{to{transform:translateX(-50%)}}

/* ══════════ STATS (odometer) ══════════ */
.stats{padding:clamp(56px,7vw,96px) 0 80px}
.stats__grid{display:grid;grid-template-columns:repeat(4,1fr);border-top:1px solid var(--ink)}
.stat{padding:28px 22px 10px 0;border-right:1px solid var(--rule)}
.stat + .stat{padding-left:22px}
.stat:last-child{border-right:0}
.odo{font:400 var(--fs-n-l)/1 var(--display);display:flex;align-items:baseline;height:1em;overflow:hidden}
.odo__col{display:inline-flex;flex-direction:column;transition:transform 2s var(--ease);transition-delay:var(--d,0s)}
.odo__col span{height:1em;line-height:1}
.odo sub{font:600 var(--fs-body-s) var(--mono);margin-left:8px;color:var(--flame)}
.odo--txt{font:400 clamp(22px,1rem + 1vw,34px)/1.05 var(--display);flex-direction:column;align-items:flex-start;height:auto;overflow:visible;letter-spacing:.01em}
.odo--txt .odo__txt{display:block;max-width:100%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.odo--txt sub{margin-left:0;margin-top:8px}
.odo--txt .odo__txt,.odo--txt sub{opacity:0;transform:translateY(12px);transition:opacity .6s var(--ease),transform .7s var(--ease)}
.odo--txt sub{transition-delay:.08s}
.stat.in .odo--txt .odo__txt,.stat.in .odo--txt sub{opacity:1;transform:none}
.stat h3{font:600 var(--fs-title)/1.3 var(--sans);margin-top:14px}
.stat p{font-size:var(--fs-body-s);color:var(--ink-2);margin-top:4px}
@media (max-width:800px){.stats__grid{grid-template-columns:1fr 1fr}.stat:nth-child(2){border-right:0}.stat:nth-child(3){padding-left:0}.stat:nth-child(n+3){border-top:1px solid var(--rule)}}

/* ══════════ MANIFESTO ══════════ */
.mani{padding:clamp(40px,6vw,90px) 0 clamp(80px,9vw,130px)}
.mani__grid{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:clamp(14px,1.6vw,24px);align-items:stretch}
.mani__media{position:relative;border-radius:28px;overflow:hidden;background:var(--paper-2);min-height:560px;margin:0}
.mani__media img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.mani__body{display:flex;flex-direction:column;justify-content:center;gap:clamp(18px,2vw,28px);padding:clamp(26px,4vw,64px);border-radius:28px;background:var(--card)}
.mani__h{font:400 var(--fs-d-l)/.95 var(--display);text-transform:uppercase;letter-spacing:-.01em;text-wrap:balance}
.mani__h .it{color:var(--flame)}
.mani__text{font:500 var(--fs-h4)/1.45 var(--sans);letter-spacing:-.01em;max-width:34em}
.mani__text .w{opacity:.18;transition:opacity .25s}
.mani__text .w.on{opacity:1}
.mani__text .w.em{font-family:var(--serif);font-style:italic;font-weight:400;color:var(--flame)}
.mani__pts{list-style:none;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;border-top:1px solid var(--rule);padding-top:clamp(18px,2vw,26px)}
.mani__pts li{display:grid;gap:4px;align-content:start}
.mani__pts b{font:600 var(--fs-title)/1.3 var(--sans);margin-top:8px}
.mani__pts small{font-size:var(--fs-body-s);line-height:1.45;color:var(--ink-2)}
.mani__ic{width:42px;height:42px;border-radius:14px;display:grid;place-items:center;font-size:19px;color:var(--flame);background:color-mix(in srgb,var(--flame) 12%,transparent)}
.mani__body .btn{align-self:flex-start}
@media (max-width:900px){.mani__grid{grid-template-columns:minmax(0,1fr)}.mani__media{min-height:0;aspect-ratio:16/10}}
@media (max-width:560px){.mani__pts{grid-template-columns:minmax(0,1fr)}.mani__pts li{grid-template-columns:42px 1fr;column-gap:14px}.mani__ic{grid-row:span 2}.mani__pts b{margin-top:0}}

/* ══════════ REEL — video plays only while you scroll ══════════ */
.reel{height:520vh}
.reel__pin{position:sticky;top:0;height:100svh;padding:10px;display:flex}
.reel__frame{position:relative;flex:1;max-width:var(--maxw);margin:0 auto;border-radius:32px;overflow:hidden;background:#0b0907;color:#fff;isolation:isolate}
.reel__frame video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transform:scale(calc(1.12 - var(--p,0)*.12));transition:filter .5s}
.reel:not(.is-playing) .reel__frame video{filter:saturate(.55) brightness(.8)}
.reel__shade{position:absolute;inset:0;z-index:1;background:linear-gradient(90deg,#0b0907e6 0%,#0b090780 38%,#0b090700 70%),linear-gradient(0deg,#0b0907cc,#0b090700 40%),linear-gradient(180deg,#0b090799,#0b090700 25%)}
.reel__top{position:absolute;z-index:2;inset:0 0 auto;display:flex;justify-content:space-between;align-items:center;gap:16px;padding:clamp(20px,3vw,40px) clamp(22px,4vw,64px)}
.reel__top .kicker{color:#ffffffc0}
.reel__state{display:inline-flex;align-items:center;gap:10px;font:600 var(--fs-label)/1 var(--mono);letter-spacing:.12em;text-transform:uppercase;padding:10px 14px;border-radius:999px;background:#ffffff1a;border:1px solid #ffffff30;backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
.reel__state i{width:8px;height:8px;border-radius:50%;background:#ffffff80;transition:background .3s,box-shadow .3s}
.reel.is-playing .reel__state i{background:var(--flame);box-shadow:0 0 0 5px #f0532b40;animation:ping 1.4s infinite}
.reel__state .on,.reel.is-playing .reel__state .off{display:none}
.reel.is-playing .reel__state .on{display:inline}
.reel__tc{font-variant-numeric:tabular-nums;opacity:.7}
.reel__panels{position:absolute;z-index:2;left:clamp(22px,4vw,64px);bottom:clamp(70px,11vh,120px);width:min(640px,calc(100% - 44px));display:grid}
.rpanel{grid-area:1/1;align-self:end;opacity:0;transform:translateY(40px);filter:blur(8px);transition:opacity .6s var(--ease),transform .8s var(--ease),filter .6s;pointer-events:none}
.rpanel.on{opacity:1;transform:none;filter:none;pointer-events:auto}
.rpanel.past{transform:translateY(-40px)}
.rpanel__n{font:600 var(--fs-meta) var(--mono);letter-spacing:.14em;color:var(--orange)}
.rpanel h3{font:400 var(--fs-d-xl)/.86 var(--display);text-transform:uppercase;margin:14px 0 18px}
.rpanel h3 .it{color:var(--orange)}
.rpanel p{font-size:var(--fs-lead);color:#ffffffd0;max-width:480px}
.rpanel__stat{display:flex;gap:28px;margin-top:22px;padding-top:18px;border-top:1px solid #ffffff30}
.rpanel__stat b{display:block;font:400 var(--fs-d-s)/1 var(--display)}
.rpanel__stat small{font:600 var(--fs-micro) var(--mono);letter-spacing:.1em;text-transform:uppercase;color:#ffffff99}
.reel__rail{position:absolute;z-index:2;right:clamp(22px,4vw,64px);top:50%;transform:translateY(-50%);display:grid;gap:14px}
.reel__rail button{display:flex;align-items:center;gap:12px;justify-content:flex-end;font:600 var(--fs-label) var(--mono);letter-spacing:.1em;text-transform:uppercase;color:#ffffff80;transition:color .3s}
.reel__rail button::after{content:"";width:26px;height:2px;background:currentColor;transition:width .4s var(--ease)}
.reel__rail button.on{color:#fff}
.reel__rail button.on::after{width:56px;background:var(--flame)}
.reel__bar{position:absolute;z-index:2;left:clamp(22px,4vw,64px);right:clamp(22px,4vw,64px);bottom:clamp(26px,4vh,44px);height:2px;background:#ffffff30}
.reel__bar i{position:absolute;inset:0;background:var(--flame);transform-origin:left;transform:scaleX(var(--p,0))}
.reel__hint{position:absolute;z-index:2;right:clamp(22px,4vw,64px);bottom:calc(clamp(26px,4vh,44px) + 16px);font:600 var(--fs-label) var(--mono);letter-spacing:.12em;text-transform:uppercase;color:#ffffffa0;transition:opacity .4s}
.reel.is-playing .reel__hint{opacity:0}
@media (max-width:800px){.reel{height:440vh}.reel__pin{padding:8px}.reel__frame{border-radius:24px}.reel__rail{display:none}.reel__shade{background:linear-gradient(0deg,#0b0907f0 0%,#0b090799 50%,#0b090740 100%)}.reel__top{flex-direction:column;align-items:flex-start}.reel__hint{display:none}}

/* ══════════ COLLECTION ══════════ */
.coll__pin{position:sticky;top:0;height:100svh;overflow:hidden;display:flex;flex-direction:column;justify-content:center;gap:30px}
.coll__track{display:flex;gap:24px;padding:0 var(--gut);width:max-content;will-change:transform}
.seg{display:inline-flex;position:relative;background:var(--paper-2);border-radius:999px;padding:5px}
.seg button{position:relative;z-index:1;padding:11px 20px;font:600 var(--fs-sm) var(--sans);border-radius:999px;transition:color .3s}
.seg button.on{color:var(--paper)}
.seg i{position:absolute;top:5px;bottom:5px;left:0;border-radius:999px;background:var(--ink);transition:transform .5s var(--ease),width .5s var(--ease)}
.prog{height:2px;background:var(--rule);position:relative;width:200px}
.prog i{position:absolute;inset:0;background:var(--flame);transform-origin:left;transform:scaleX(var(--p,0))}
.pcard{--bg:var(--card);width:min(470px,84vw);background:var(--card);border-radius:28px;padding:22px;display:flex;flex-direction:column;gap:14px;position:relative;overflow:hidden;transition:transform .5s var(--ease)}
.pcard:hover{transform:translateY(-8px)}
.pcard__media{aspect-ratio:16/10;border-radius:18px;background:var(--paper-2);overflow:hidden;position:relative}
.pcard__media::after{content:"";position:absolute;inset:0;background:linear-gradient(0deg,color-mix(in srgb,var(--c) 45%,transparent),transparent 55%);mix-blend-mode:multiply;transition:background .5s}
.pcard__media img{width:100%;height:100%;object-fit:cover;transition:transform .8s var(--ease)}
.pcard:hover .pcard__media img{transform:scale(1.08)}
.pcard__row{display:flex;justify-content:space-between;align-items:center;gap:8px}
.pcard h3{font:400 var(--fs-d-xs)/1 var(--display);text-transform:uppercase}
.pcard__specs{display:grid;grid-template-columns:repeat(3,1fr);border-block:1px solid var(--rule);padding:12px 0}
.pcard__specs div{font:600 var(--fs-lead) var(--mono)}
.pcard__specs small{display:block;font:400 var(--fs-label) var(--sans);color:var(--ink-2);text-transform:uppercase;letter-spacing:.06em}
.pcard__price{font:600 clamp(19px,1rem + .4vw,22px) var(--mono);transition:opacity .25s,transform .35s var(--ease)}
.pcard__price.swap{opacity:0;transform:translateY(-10px)}
.pcard__price small{font:400 var(--fs-meta) var(--sans);color:var(--ink-2);display:block}
.rate{font:600 var(--fs-meta) var(--mono);display:flex;gap:6px;align-items:center}
.rate svg{color:var(--gstar);fill:var(--gstar)}
.sw{display:flex;gap:6px}
.sw button{width:20px;height:20px;border-radius:50%;background:var(--c);border:2px solid var(--card);box-shadow:0 0 0 1px var(--rule);transition:transform .25s}
.sw button.on,.sw button:hover{transform:scale(1.25);box-shadow:0 0 0 1.5px var(--ink)}
.pcard__foot{padding-right:76px;min-height:56px;display:flex;align-items:center}
@media (max-width:800px){
  .coll{height:auto!important}
  .coll__pin{position:static;height:auto;padding:90px 0}
  .coll__track{width:auto;overflow-x:auto;scroll-snap-type:x mandatory;transform:none!important;padding-bottom:12px;scrollbar-width:none}
  .pcard{scroll-snap-align:center;flex:none}
}

/* ══════════ HIGHLIGHTS — stacking cards ══════════ */
.hl{padding:var(--sec-l) 0 var(--sec-s)}
.stack{display:grid;gap:40px}
.scard{position:sticky;top:calc(96px + var(--i)*22px);height:min(76svh,600px);border-radius:36px;overflow:hidden;display:grid;grid-template-columns:1.05fr 1fr;background:var(--sbg);color:var(--sfg);transform-origin:50% 0;will-change:transform;--bg:var(--sbg)}
.scard__txt{padding:clamp(28px,4vw,56px);display:flex;flex-direction:column;justify-content:space-between;gap:20px}
.scard h3{font:400 var(--fs-d-l)/.9 var(--display);text-transform:uppercase}
.scard p{max-width:420px;opacity:.8;font-size:var(--fs-lead)}
.scard__big{font:400 var(--fs-n-xl)/.8 var(--display)}
.scard__big small{font:600 var(--fs-body-s) var(--mono);margin-left:8px}
.scard__img{position:relative;overflow:hidden;margin:14px 14px 14px 0;border-radius:26px}
.scard__img img{width:100%;height:100%;object-fit:cover;transform:scale(1.06);transition:transform 1.4s var(--ease)}
.scard.in .scard__img img{transform:scale(1)}
/* cards 3–4: whole photo, never cropped — blurred copy fills the spare space */
.scard__img--fit::before{content:"";position:absolute;inset:-20px;background:var(--src) center/cover;filter:blur(22px) saturate(1.1);opacity:.55}
.scard__img--fit img,.scard.in .scard__img--fit img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;object-position:50% 50%!important;transform:none}
.scard__no{font:400 var(--fs-d-xs)/1 var(--display);padding:8px 14px 4px 8px}
@media (max-width:800px){.scard{grid-template-columns:1fr;height:auto;min-height:70svh}.scard__img{height:220px;order:-1;margin:12px 12px 0}.scard__img--fit{height:auto;aspect-ratio:var(--ar);max-height:70svh}}

/* ══════════ FINDER QUIZ ══════════ */
.find{padding:var(--sec-l) 0}
.find__box{--bg:var(--paper);background:var(--paper-2);border-radius:40px;padding:clamp(24px,5vw,64px);display:grid;grid-template-columns:1fr 1.2fr;gap:50px;position:relative;overflow:hidden}
.find__steps{display:flex;gap:8px;margin:26px 0 0}
.find__steps i{height:4px;flex:1;border-radius:4px;background:var(--rule);overflow:hidden;position:relative}
.find__steps i::after{content:"";position:absolute;inset:0;background:var(--flame);transform:scaleX(0);transform-origin:left;transition:transform .6s var(--ease)}
.find__steps i.on::after{transform:none}
.find__stage{position:relative;min-height:360px;display:grid}
.q{grid-area:1/1;display:grid;align-content:start;gap:14px;transition:transform .6s var(--ease),opacity .4s}
.q.past{transform:translateX(-40px);opacity:0;pointer-events:none}
.q.next{transform:translateX(40px);opacity:0;pointer-events:none}
.q h3{font:600 var(--fs-h3)/1.2 var(--sans);margin-bottom:6px}
.opt{display:flex;align-items:center;gap:14px;padding:16px 18px;border-radius:18px;background:var(--card);border:1.5px solid transparent;text-align:left;font-weight:600;transition:border-color .3s,transform .3s var(--ease)}
.opt:hover{border-color:var(--flame);transform:translateX(6px)}
.opt span{width:40px;height:40px;border-radius:12px;background:var(--paper-2);display:grid;place-items:center;font-size:18px;color:var(--flame);flex:none}
.opt small{display:block;font-weight:400;color:var(--ink-2);font-size:var(--fs-sm)}
.res{display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:center}
.res img{border-radius:20px;aspect-ratio:1;object-fit:cover;width:100%}
.res h4{font:400 var(--fs-n-m)/.9 var(--display);text-transform:uppercase}
.back{font:600 var(--fs-meta) var(--mono);letter-spacing:.1em;text-transform:uppercase;color:var(--ink-2);display:inline-flex;gap:8px;align-items:center;margin-top:10px}
@media (max-width:900px){.find__box{grid-template-columns:1fr}.find__stage{min-height:420px}.res{grid-template-columns:1fr}.res img{aspect-ratio:16/10}}

/* ══════════ UP CLOSE — hotspots ══════════ */
.close{padding:40px 0 var(--sec-l)}
.close__grid{display:grid;grid-template-columns:1.6fr 1fr;gap:28px;align-items:stretch}
.close__img{position:relative;border-radius:32px;overflow:hidden;aspect-ratio:1208/700;background:var(--paper-2)}
.close__img img{width:100%;height:100%;object-fit:cover;object-position:60% 70%}
.hot{position:absolute;width:44px;height:44px;margin:-22px 0 0 -22px;border-radius:50%;background:#fff;color:#15110e;display:grid;place-items:center;font:600 var(--fs-meta) var(--mono);box-shadow:0 6px 20px #0003;transition:transform .4s var(--ease),background .3s}
.hot::before{content:"";position:absolute;inset:-8px;border-radius:50%;border:2px solid #fff;animation:ring 2.2s var(--ease) infinite}
@keyframes ring{from{transform:scale(.7);opacity:1}to{transform:scale(1.6);opacity:0}}
.hot.on{background:var(--flame);color:#fff;transform:scale(1.15)}
.close__panel{background:#15110e;color:#f3efe7;border-radius:32px;padding:34px;display:flex;flex-direction:column;justify-content:space-between;gap:24px;overflow:hidden}
.close__panel .kicker{color:#f3efe799}
.close__body{transition:opacity .35s,transform .5s var(--ease),filter .5s}
.close__body.swap{opacity:0;transform:translateY(20px);filter:blur(6px)}
.close__body h3{font:400 var(--fs-d-m)/.95 var(--display);text-transform:uppercase;margin:16px 0 12px}
.close__body p{opacity:.75}
.close__val{font:400 var(--fs-n-m)/1 var(--display);color:var(--orange);margin-top:18px}
.close__val small{font:600 var(--fs-sm) var(--mono);margin-left:6px;color:#f3efe7}
.close__nav{display:flex;gap:8px}
.close__nav button{flex:1;height:4px;border-radius:4px;background:#f3efe72a;position:relative;overflow:hidden}
.close__nav button.on::after{content:"";position:absolute;inset:0;background:var(--orange);transform-origin:left;animation:fillbar 5s linear forwards}
@keyframes fillbar{from{transform:scaleX(0)}}
@media (max-width:900px){.close__grid{grid-template-columns:1fr}.hot{width:36px;height:36px;margin:-18px 0 0 -18px}}

/* ══════════ DARK BLOCK: calculator + battery ══════════ */
.dark{background:#120f0d;color:#f3efe7;border-radius:44px 44px 0 0;--rule:#f3efe722}
.dark .kicker{color:#f3efe799}
.calc{padding:var(--sec-l) 0 var(--sec-s)}
.calc__grid{display:grid;grid-template-columns:1fr 1fr;gap:clamp(28px,4vw,60px);margin-top:clamp(28px,4vw,50px);align-items:center}
.calc label{font:600 var(--fs-meta) var(--mono);letter-spacing:.12em;text-transform:uppercase;color:#f3efe799;display:flex;justify-content:space-between}
.calc label output{color:var(--orange);font-size:var(--fs-body-s)}
.range{width:100%;-webkit-appearance:none;appearance:none;height:6px;border-radius:9px;background:linear-gradient(90deg,var(--flame) var(--fill,30%),#f3efe72a var(--fill,30%));margin:16px 0 28px;outline:none}
.range::-webkit-slider-thumb{-webkit-appearance:none;width:26px;height:26px;border-radius:50%;background:#f3efe7;border:6px solid var(--flame);cursor:grab;transition:transform .2s}
.range::-webkit-slider-thumb:active{transform:scale(1.25)}
.range::-moz-range-thumb{width:16px;height:16px;border-radius:50%;background:#f3efe7;border:6px solid var(--flame)}
.calc__out{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:#f3efe722;border-radius:28px;overflow:hidden}
.calc__cell{background:#120f0d;padding:clamp(18px,2vw,26px);container-type:inline-size;min-width:0}
.calc__cell--big{grid-column:1/-1;background:var(--flame);color:#fff}
.calc__cell--big b{font-size:clamp(34px,17cqi,80px)}
.calc__cell b{display:block;font:400 clamp(26px,22cqi,56px)/1 var(--display);margin-top:8px;font-variant-numeric:tabular-nums}
.calc__cell span{font:600 var(--fs-label) var(--mono);letter-spacing:.12em;text-transform:uppercase;opacity:.75}
.calc__note{font-size:var(--fs-meta);color:#f3efe777;margin-top:14px}
.bars{display:grid;gap:12px;margin-top:6px}
.bars div{display:grid;grid-template-columns:90px 1fr 80px;gap:12px;align-items:center;font:600 var(--fs-meta) var(--mono)}
.bars i{height:12px;border-radius:9px;background:#f3efe71c;position:relative;overflow:hidden}
.bars i::after{content:"";position:absolute;inset:0;width:var(--w);background:var(--bc);border-radius:inherit;transition:width .6s var(--ease)}
@media (max-width:900px){.calc__grid{grid-template-columns:1fr}}
.batt{padding:var(--sec-s) 0 var(--sec-l)}
.batt__grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-top:clamp(28px,4vw,50px);perspective:1400px}
.flip{height:420px;position:relative;transform-style:preserve-3d;transition:transform 1s var(--ease);cursor:pointer}
.flip.turn{transform:rotateY(180deg)}
.flip__f,.flip__b{position:absolute;inset:0;backface-visibility:hidden;border-radius:30px;padding:34px;display:flex;flex-direction:column;justify-content:space-between;border:1px solid #f3efe722}
.flip__f{background:linear-gradient(160deg,#ffffff0d,transparent)}
.flip__b{transform:rotateY(180deg);background:#f3efe7;color:#15110e}
.flip h3{font:400 var(--fs-d-m)/.95 var(--display);text-transform:uppercase}
.flip__cta{font:600 var(--fs-meta) var(--mono);letter-spacing:.12em;text-transform:uppercase;display:flex;align-items:center;gap:8px;opacity:.7}
.flip__b ul{list-style:none}
.flip__b li{display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #15110e22;font-size:var(--fs-body)}
.flip__b li b{font-family:var(--mono)}
.cell-ico{width:70px;height:110px;border:3px solid currentColor;border-radius:12px;position:relative;padding:6px;display:flex;flex-direction:column-reverse;gap:4px}
.cell-ico::before{content:"";position:absolute;top:-10px;left:50%;width:24px;height:7px;background:currentColor;border-radius:3px 3px 0 0;transform:translateX(-50%)}
.cell-ico i{height:20%;border-radius:4px;background:var(--c);opacity:.15;animation:charge 2.4s infinite;animation-delay:calc(var(--k)*.3s)}
.batt-photo{height:clamp(124px,15vw,172px);width:auto;object-fit:contain;filter:drop-shadow(0 14px 26px #0007)}
@keyframes charge{40%,80%{opacity:1}}
@media (max-width:800px){.batt__grid{grid-template-columns:1fr}.flip{height:440px}}

/* ══════════ REVIEWS ══════════ */
.rev{padding:var(--sec-l) 0 var(--sec-m);overflow:hidden}
.rev__head{display:grid;grid-template-columns:1.1fr 1fr;gap:60px;align-items:end}
.gscore{background:var(--card);border-radius:30px;padding:30px;display:grid;grid-template-columns:auto 1fr;gap:30px;align-items:center;position:relative}
.gscore__big{text-align:center}
.gscore__big b{font:400 var(--fs-n-l)/1 var(--display);display:block}
.gstars{position:relative;display:inline-block;font-size:22px;letter-spacing:3px;color:#d8d2c7}
.gstars::after{content:"★★★★★";position:absolute;left:0;top:0;color:var(--gstar);width:0;overflow:hidden;white-space:nowrap;transition:width 1.6s var(--ease) .3s}
.gscore.in .gstars::after{width:var(--pct)}
.gscore__big small{display:block;font:500 var(--fs-sm) var(--sans);color:var(--ink-2);margin-top:6px}
.gbars{display:grid;gap:8px}
.gbars div{display:grid;grid-template-columns:18px 1fr 40px;gap:10px;align-items:center;font:600 var(--fs-meta) var(--mono);color:var(--ink-2)}
.gbars i{height:8px;border-radius:9px;background:var(--paper-2);overflow:hidden}
.gbars i::after{content:"";display:block;height:100%;width:0;background:var(--gstar);border-radius:inherit;transition:width 1.4s var(--ease);transition-delay:var(--d)}
.gscore.in .gbars i::after{width:var(--w)}
.gscore__foot{grid-column:1/-1;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;border-top:1px solid var(--rule);padding-top:20px}
.glogo{display:flex;align-items:center;gap:8px;font:600 var(--fs-body-s) var(--sans)}
.sample-note{font:500 var(--fs-label) var(--mono);color:var(--ink-2);margin-top:14px}
.rmarq{margin-top:var(--sec-s);display:grid;gap:20px;-webkit-mask:linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent);mask:linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent)}
.rrow{display:flex;gap:20px;width:max-content;animation:marq 60s linear infinite}
.rrow--rev{animation-direction:reverse;animation-duration:70s}
.rmarq:hover .rrow{animation-play-state:paused}
.rcard{width:360px;background:var(--card);border-radius:22px;padding:22px;display:grid;gap:12px;flex:none}
.rcard__top{display:flex;gap:12px;align-items:center}
.av{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;color:#fff;font:600 var(--fs-base) var(--sans);background:var(--c)}
.rcard__top div{flex:1;line-height:1.3}
.rcard__top b{font-size:var(--fs-body)}
.rcard__top small{display:block;color:var(--ink-2);font-size:var(--fs-meta)}
.rcard p{font-size:var(--fs-body)}
.rcard__meta{display:flex;justify-content:space-between;font:500 var(--fs-label) var(--mono);color:var(--ink-2)}
@media (max-width:900px){.rev__head{grid-template-columns:1fr}.gscore{grid-template-columns:1fr}.rcard{width:290px}}

/* ══════════ JOURNEY ══════════ */
.jour{padding:var(--sec-l) 0}
.jour__wrap{position:relative}
.jour__svg{position:absolute;inset:0;width:100%;height:100%;pointer-events:none;overflow:visible}
.jour__svg path{fill:none;stroke:var(--flame);stroke-width:2.5;stroke-linecap:round;stroke-dasharray:var(--len);stroke-dashoffset:calc(var(--len)*(1 - var(--p,0)))}
.jour__steps{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;position:relative}
.step{background:var(--card);border-radius:24px;padding:26px;display:grid;gap:12px}
.step:nth-child(even){margin-top:90px}
.step__n{font:400 var(--fs-n-m)/1 var(--display);color:transparent;-webkit-text-stroke:1.5px var(--flame)}
.step h3{font:600 var(--fs-title)/1.3 var(--sans)}
.step p{color:var(--ink-2);font-size:var(--fs-body)}
.step__ico{width:46px;height:46px;border-radius:14px;background:var(--paper-2);display:grid;place-items:center;font-size:20px;color:var(--violet)}
@media (max-width:900px){.jour__steps{grid-template-columns:1fr 1fr}.jour__svg{display:none}.step:nth-child(even){margin-top:0}}
@media (max-width:560px){.jour__steps{grid-template-columns:1fr}}

/* ══════════ QUICK ACTIONS ══════════ */
.qa{padding:0 0 var(--sec-l)}
.qa__grid{display:grid;grid-template-columns:repeat(5,1fr);gap:16px}
.qtile{background:var(--card);border-radius:26px;padding:24px;min-height:220px;display:flex;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden;transition:transform .25s ease-out,color .4s;isolation:isolate}
.qtile::before{content:"";position:absolute;width:260px;height:260px;border-radius:50%;left:var(--mx,50%);top:var(--my,50%);transform:translate(-50%,-50%) scale(0);background:var(--qc);transition:transform .6s var(--ease);z-index:-1}
.qtile:hover::before{transform:translate(-50%,-50%) scale(2.2)}
.qtile:hover{color:#fff}
.qtile__ico{width:52px;height:52px;border-radius:16px;background:var(--paper-2);display:grid;place-items:center;font-size:22px;color:var(--qc);transition:transform .6s var(--ease),background .4s,color .4s}
.qtile:hover .qtile__ico{transform:rotate(-12deg) scale(1.1);background:#ffffff26;color:#fff}
.qtile h3{font:400 var(--fs-d-xs)/1 var(--display);text-transform:uppercase}
.qtile small{font:600 var(--fs-label) var(--mono);letter-spacing:.1em;opacity:.6;text-transform:uppercase}
@media (max-width:1000px){.qa__grid{grid-template-columns:repeat(2,1fr)}.qtile:last-child{grid-column:1/-1}.qtile{min-height:170px}}

/* ══════════ OUTLINE FILL TITLE ══════════ */
.fillt{font:400 var(--fs-d-mega)/.82 var(--display);text-transform:uppercase;color:transparent;-webkit-text-stroke:1.5px var(--ink);background:linear-gradient(var(--ink),var(--ink)) no-repeat 0 0/var(--f,0%) 100%;-webkit-background-clip:text;background-clip:text;letter-spacing:-.01em;white-space:nowrap}

/* ══════════ NEWS — notched bento ══════════ */
.news{padding:var(--sec-l) 0}
.bento{display:grid;grid-template-columns:1.3fr 1fr 1fr;grid-template-rows:290px 290px;gap:20px}
.ncard{position:relative;border-radius:30px;overflow:hidden;color:#fff;display:flex;flex-direction:column;justify-content:flex-end;padding:26px;isolation:isolate}
.ncard:first-child{grid-row:span 2}
.ncard:nth-child(2){grid-column:span 2}
.ncard__img{position:absolute;inset:-12% 0;z-index:-2}
.ncard__img img{width:100%;height:100%;object-fit:cover;object-position:var(--pos);transition:scale 1s var(--ease);will-change:transform}
.ncard:hover .ncard__img img{scale:1.08}
.ncard::after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(180deg,transparent 25%,color-mix(in srgb,var(--tint) 55%,#000) 100%);opacity:.92;transition:opacity .5s}
.ncard:hover::after{opacity:1}
.ncard h3{font:400 var(--fs-d-s)/1 var(--display);text-transform:uppercase;max-width:82%;transition:transform .5s var(--ease)}
.ncard p{opacity:.85;font-size:var(--fs-body-s);max-width:420px;margin-top:8px;max-height:0;overflow:hidden;transition:max-height .5s var(--ease);padding-right:60px}
.ncard:hover p{max-height:80px}
.ncard:hover h3{transform:translateY(-6px)}
.ncard .rbtn{width:48px;height:48px;font-size:18px}
.date{font:600 var(--fs-label) var(--mono);letter-spacing:.12em;text-transform:uppercase;opacity:.8;margin-bottom:10px}
@media (max-width:900px){.bento{grid-template-columns:1fr;grid-template-rows:none}.ncard{min-height:300px}.ncard:first-child{grid-row:auto;min-height:420px}.ncard:nth-child(2){grid-column:auto}.ncard p{max-height:80px}}

/* ══════════ JOURNAL (blog) ══════════ */
.blog{padding:40px 0 var(--sec-l)}
.chips{display:flex;gap:8px;flex-wrap:wrap}
.chip{padding:10px 18px;border-radius:999px;border:1px solid var(--rule);font:600 var(--fs-sm) var(--sans);transition:background .3s,color .3s,border-color .3s}
.chip.on,.chip:hover{background:var(--ink);color:var(--paper);border-color:var(--ink)}
.blist{list-style:none;border-top:1px solid var(--ink);margin-top:30px}
.brow{display:grid;grid-template-columns:120px 110px 1fr 110px 48px;gap:24px;align-items:center;padding:26px 0;border-bottom:1px solid var(--rule);transition:opacity .4s,transform .5s var(--ease),padding .4s var(--ease)}
.brow.hide{display:none}
.brow.enter{opacity:0;transform:translateY(16px)}
.brow time,.brow .cat,.brow .rt{font:600 var(--fs-meta) var(--mono);letter-spacing:.08em;text-transform:uppercase;color:var(--ink-2)}
.brow .cat{color:var(--flame)}
.brow h3{font:600 var(--fs-h4)/1.25 var(--sans);letter-spacing:-.01em}
.brow .arr{width:48px;height:48px;border-radius:50%;border:1px solid var(--rule);display:grid;place-items:center;transition:background .3s,color .3s,transform .5s var(--ease)}
.brow:hover{padding-left:14px}
.brow:hover .arr{background:var(--flame);color:#fff;border-color:var(--flame);transform:rotate(-45deg)}
.brow .thumb{display:none}
.bfloat{position:fixed;left:0;top:0;width:300px;height:210px;border-radius:20px;overflow:hidden;pointer-events:none;z-index:40;clip-path:inset(50% 50% 50% 50% round 20px);transition:clip-path .45s var(--ease)}
.bfloat.on{clip-path:inset(0 0 0 0 round 20px)}
.bfloat img{width:100%;height:100%;object-fit:cover;transform:scale(1.2);transition:transform .6s var(--ease)}
.bfloat.on img{transform:scale(1)}
@media (max-width:900px){.brow{grid-template-columns:84px 1fr 44px;gap:14px}.brow time,.brow .rt,.brow .cat{display:none}.brow .thumb{display:block;width:84px;height:64px;border-radius:12px;object-fit:cover}.brow .arr{width:44px;height:44px}.bfloat{display:none}}

/* ══════════ FAQ ══════════ */
.faq{padding:40px 0 var(--sec-l)}
.faq__grid{display:grid;grid-template-columns:1fr 1.4fr;gap:60px}
.faq__item{border-bottom:1px solid var(--rule)}
.faq__q{width:100%;display:flex;justify-content:space-between;gap:20px;padding:24px 0;text-align:left;font:600 var(--fs-title)/1.35 var(--sans)}
.faq__q i{width:34px;height:34px;flex:none;border-radius:50%;border:1px solid var(--rule);position:relative;transition:background .3s,transform .5s var(--ease)}
.faq__q i::before,.faq__q i::after{content:"";position:absolute;left:50%;top:50%;width:12px;height:1.5px;background:currentColor;transform:translate(-50%,-50%)}
.faq__q i::after{transform:translate(-50%,-50%) rotate(90deg)}
.faq__q[aria-expanded="true"] i{background:var(--flame);color:#fff;border-color:var(--flame);transform:rotate(135deg)}
.faq__a{display:grid;grid-template-rows:0fr;transition:grid-template-rows .5s var(--ease)}
.faq__a>div{overflow:hidden;color:var(--ink-2)}
.faq__a p{padding-bottom:24px;max-width:60ch;font-size:var(--fs-body)}
.faq__q[aria-expanded="true"]+.faq__a{grid-template-rows:1fr}
@media (max-width:900px){.faq__grid{grid-template-columns:1fr;gap:20px}}

/* ══════════ CTA ══════════ */
.cta{padding:0 0 var(--sec-l)}
.cta__box{border-radius:44px;overflow:hidden;position:relative;background:var(--flame);color:#fff;padding:clamp(40px,7vw,100px) clamp(20px,5vw,72px);display:grid;grid-template-columns:1.2fr 1fr;gap:40px;align-items:center;isolation:isolate}
.cta__box::before{content:"";position:absolute;width:700px;height:700px;right:-200px;top:-260px;border-radius:50%;background:radial-gradient(circle,var(--orange),transparent 60%);animation:bob 6s ease-in-out infinite;z-index:-1}
@keyframes bob{50%{transform:translateY(30px)}}
.cta h2{font:400 var(--fs-d-xl)/.9 var(--display);text-transform:uppercase}
.type{white-space:nowrap;border-right:4px solid #fff;padding-right:6px;animation:caret 1s steps(1) infinite}
@keyframes caret{50%{border-color:transparent}}
.form{background:var(--paper);color:var(--ink);border-radius:28px;padding:26px;display:grid;gap:12px}
.form input:not([type=radio]):not([type=checkbox]),.form select{width:100%;padding:15px 16px;border-radius:14px;border:1px solid var(--rule);background:var(--card);font:500 var(--fs-base) var(--sans);color:var(--ink)}
.form input:focus,.form select:focus{outline:2px solid var(--flame);outline-offset:1px}
.form .btn{justify-content:center}
.form small{font-size:var(--fs-meta);color:var(--ink-2);text-align:center}
.int{display:flex;gap:6px;flex-wrap:wrap}
.int label{cursor:pointer;position:relative}
.int input{position:absolute;opacity:0;width:1px;height:1px}
.int span{display:inline-block;padding:9px 14px;border-radius:999px;border:1px solid var(--rule);font:600 var(--fs-meta) var(--sans);transition:all .3s}
.int input:checked+span{background:var(--ink);color:var(--paper);border-color:var(--ink)}
.int input:focus-visible+span{outline:2px solid var(--flame)}
@media (max-width:900px){.cta__box{grid-template-columns:1fr}}

/* ══════════ FOOTER ══════════ */
.foot{border-top:1px solid var(--ink);padding:70px 0 0;overflow:hidden}
.foot__grid{display:grid;grid-template-columns:1.4fr repeat(3,1fr);gap:40px}
.foot h4{font:600 var(--fs-meta) var(--mono);letter-spacing:.12em;text-transform:uppercase;color:var(--ink-2);margin-bottom:16px}
.foot ul{list-style:none;display:grid;gap:10px}
.foot li a:hover{color:var(--flame)}
.foot__contact li{display:flex;gap:10px;align-items:flex-start}
.foot__contact svg{margin-top:5px;color:var(--flame);flex:none}
.mark{display:flex;justify-content:space-between;font:400 clamp(60px,17vw,290px)/.8 var(--display);text-transform:uppercase;margin-top:70px;user-select:none}
.mark span{display:inline-block;transition:transform .4s var(--ease),color .3s}
.mark span:hover{transform:translateY(-14%);color:var(--flame)}
.foot__base{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;padding:20px 0 30px;font:500 var(--fs-meta) var(--mono);color:var(--ink-2);border-top:1px solid var(--rule);margin-top:10px}
@media (max-width:900px){.foot__grid{grid-template-columns:1fr 1fr}}
@media (max-width:520px){.foot__grid{grid-template-columns:1fr}}

/* ══════════ FLOATING ACTION DOCK ══════════ */

.sbar{position:fixed;top:0;left:0;right:0;height:3px;background:var(--grad);transform-origin:left;transform:scaleX(var(--sp,0));z-index:60}

/* ══════════ ROADS — sticky image, scrolling text ══════════ */
.roads{padding:40px 0 var(--sec-m)}
.roads__grid{display:grid;grid-template-columns:1.1fr 1fr;gap:60px}
.roads__sticky{position:sticky;top:96px;height:calc(100svh - 130px);max-height:720px}
.roads__frame{--bg:var(--paper);position:relative;height:100%;border-radius:32px;overflow:hidden;background:var(--paper-2)}
.roads__frame img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;clip-path:inset(100% 0 0 0);transform:scale(1.18);z-index:0}
.roads__frame img.on{clip-path:inset(0 0 0 0);transform:scale(1);z-index:2;transition:clip-path 1s var(--ease),transform 1.6s var(--ease)}
.roads__frame img.was{clip-path:inset(0 0 0 0);transform:scale(1);z-index:1}
.roads__read{position:absolute;right:18px;bottom:18px;z-index:4;background:#15110ed9;color:#f3efe7;backdrop-filter:blur(10px);border-radius:22px;padding:16px 22px;min-width:190px;transition:opacity .3s,transform .45s var(--ease)}
.roads__read.swap{opacity:0;transform:translateY(12px)}
.roads__read b{font:400 var(--fs-n-m)/1 var(--display);display:block;color:var(--orange);margin:6px 0 2px}
.roads__read span{font:600 var(--fs-label) var(--mono);letter-spacing:.12em;text-transform:uppercase;opacity:.75;display:block}
.roads__steps{display:grid}
.rstep{min-height:72svh;display:flex;flex-direction:column;justify-content:center;gap:16px;opacity:.2;transition:opacity .6s var(--ease)}
.rstep.on{opacity:1}
.rstep__n{font:400 clamp(64px,3rem + 3.6vw,96px)/.8 var(--display);color:transparent;-webkit-text-stroke:1.5px var(--ink);transition:color .6s,-webkit-text-stroke-color .6s}
.rstep.on .rstep__n{color:var(--flame);-webkit-text-stroke-color:var(--flame)}
.rstep h3{font:400 var(--fs-d-m)/.95 var(--display);text-transform:uppercase}
.rstep p{color:var(--ink-2);max-width:440px;font-size:var(--fs-lead)}
.rstep ul{list-style:none;display:flex;flex-wrap:wrap;gap:8px}
@media (max-width:900px){.roads__grid{grid-template-columns:1fr;gap:10px}.roads__sticky{top:72px;height:44svh;z-index:2}.rstep{min-height:62svh}.rstep__n{font-size:64px}.roads__read{min-width:0;padding:12px 16px}.roads__read b{font-size:40px}}

/* ══════════ PACK — drag-to-rotate 3D battery ══════════ */
.pack{padding:var(--sec-s) 0}
.pack__grid{display:grid;grid-template-columns:1fr 1.1fr;gap:60px;align-items:center}
.pack__read{border-left:2px solid var(--orange);padding:4px 0 4px 16px;min-height:96px;margin-bottom:26px}
.pack__read b{font:600 var(--fs-meta) var(--mono);letter-spacing:.12em;text-transform:uppercase;color:var(--orange)}
.pack__read p{opacity:.75;margin-top:6px;max-width:420px}
.pack__specs{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:#f3efe722;border-radius:22px;overflow:hidden;max-width:460px}
.pack__specs div{background:#120f0d;padding:18px 20px}
.pack__specs b{display:block;font:400 var(--fs-d-s)/1 var(--display)}
.pack__specs b small{font:600 var(--fs-meta) var(--mono);color:var(--orange);margin-left:4px}
.pack__specs span{font:600 var(--fs-label) var(--mono);letter-spacing:.12em;text-transform:uppercase;opacity:.6}
.pack__stage{position:relative;height:540px;perspective:1400px;display:grid;place-items:center;cursor:grab;touch-action:pan-y;user-select:none;-webkit-user-select:none;outline:none}
.pack__stage:active{cursor:grabbing}
.pack__stage:focus-visible{outline:2px dashed var(--orange);outline-offset:-10px;border-radius:30px}
.pack__stage::after{content:"";position:absolute;bottom:34px;left:50%;width:320px;height:46px;transform:translateX(-50%);background:radial-gradient(closest-side,#f0532b66,transparent);filter:blur(8px);pointer-events:none}
.box{--w:220px;--h:320px;--d:130px;position:relative;width:var(--w);height:var(--h);transform-style:preserve-3d;will-change:transform}
.face{position:absolute;left:0;top:0;border:1px solid #ffffff1f;border-radius:16px;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;padding:18px;color:#f3efe7;background:linear-gradient(160deg,#2b2521,#141110)}
.f-front,.f-back{width:var(--w);height:var(--h)}
.f-front{transform:translateZ(calc(var(--d)/2));background:linear-gradient(165deg,#332a25,#120f0d)}
.f-back{transform:rotateY(180deg) translateZ(calc(var(--d)/2))}
.f-right,.f-left{width:var(--d);height:var(--h);left:calc((var(--w) - var(--d))/2)}
.f-right{transform:rotateY(90deg) translateZ(calc(var(--w)/2))}
.f-left{transform:rotateY(-90deg) translateZ(calc(var(--w)/2))}
.f-top,.f-bot{width:var(--w);height:var(--d);top:calc((var(--h) - var(--d))/2)}
.f-top{transform:rotateX(90deg) translateZ(calc(var(--h)/2))}
.f-bot{transform:rotateX(-90deg) translateZ(calc(var(--h)/2))}
.fhead b{display:block;font:400 26px/1 var(--display);letter-spacing:.06em}
.fhead small{font:600 9px var(--mono);letter-spacing:.16em;opacity:.6}
.fbig{font:400 124px/.8 var(--display);color:var(--orange)}
.fbig small{font:600 18px var(--mono);margin-left:4px;color:#f3efe7}
.fstripe{height:10px;border-radius:9px;background:var(--grad)}
.frow2{display:flex;justify-content:space-between;font:600 12px var(--mono);letter-spacing:.08em}
.fins{background:repeating-linear-gradient(0deg,#3a322c 0 7px,#1a1613 7px 14px);align-items:center;justify-content:center}
.vlab{writing-mode:vertical-rl;font:600 11px var(--mono);letter-spacing:.3em;opacity:.75}
.f-left{align-items:center;padding:22px 0}
.leds{display:grid;gap:8px}
.leds i{width:10px;height:10px;border-radius:50%;background:#3ddc84;opacity:.2;animation:charge 2.4s infinite;animation-delay:calc(var(--k)*.3s)}
.plate{list-style:none;font-size:12px}
.plate li{display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid #f3efe71f}
.plate b{font-family:var(--mono)}
.barcode{height:44px;border-radius:4px;opacity:.8;background:repeating-linear-gradient(90deg,#f3efe7 0 2px,transparent 2px 4px,#f3efe7 4px 5px,transparent 5px 9px)}
.f-top{flex-direction:row;align-items:center;justify-content:center;gap:16px}
.handle{width:118px;height:34px;border-radius:999px;background:#0b0908;box-shadow:inset 0 4px 10px #000}
.pins{display:grid;gap:6px}.pins i{width:14px;height:8px;border-radius:2px;background:#c9a24a}
.f-bot{align-items:center;justify-content:center;font:400 22px var(--display);letter-spacing:.1em;color:var(--orange)}
.pack__hint{position:absolute;bottom:0;left:50%;transform:translateX(-50%);font:600 var(--fs-label) var(--mono);letter-spacing:.14em;text-transform:uppercase;display:flex;gap:8px;align-items:center;opacity:.65;transition:opacity .5s}
.pack__hint svg{animation:nudge 1.6s var(--ease) infinite}
.pack__hint.off{opacity:0}
@keyframes nudge{50%{transform:translateX(8px) rotate(-10deg)}}
@media (max-width:900px){.pack__grid{grid-template-columns:1fr;gap:20px}.pack__stage{height:420px;order:-1}.box{--w:170px;--h:250px;--d:100px}.fbig{font-size:92px}}

/* ══════════ SMART — live instrument cluster ══════════ */
.smart{padding:var(--sec-s) 0 var(--sec-l)}
.smart__grid{display:grid;grid-template-columns:1fr 1.15fr;gap:clamp(28px,4vw,60px);margin-top:clamp(28px,4vw,50px);align-items:center}
.sfeat{display:grid;grid-template-columns:48px 1fr;gap:4px 16px;padding:18px 0;border-bottom:1px solid #f3efe722;text-align:left;width:100%;position:relative;opacity:.45;transition:opacity .4s}
.sfeat.on,.sfeat:hover{opacity:1}
.sfeat>span{grid-row:span 2;width:48px;height:48px;border-radius:14px;background:#f3efe712;display:grid;place-items:center;font-size:20px;color:var(--orange);transition:background .4s,color .4s}
.sfeat.on>span{background:var(--flame);color:#fff}
.sfeat b{font:400 var(--fs-d-xs)/1.05 var(--display);text-transform:uppercase;letter-spacing:.01em;font-weight:400}
.sfeat small{display:block;font-size:var(--fs-body-s);opacity:.7;max-height:0;overflow:hidden;transition:max-height .5s var(--ease)}
.sfeat.on small{max-height:64px}
.sfeat::after{content:"";position:absolute;left:0;bottom:-1px;height:2px;width:100%;background:var(--orange);transform:scaleX(0);transform-origin:left}
.sfeat.on::after{animation:fillbar 4.5s linear forwards}
.sfeat.on.hold::after{animation:none;transform:scaleX(1)}
.dash{perspective:1200px}
.dash__body{aspect-ratio:16/10;border-radius:40px;background:linear-gradient(160deg,#2a2420,#0b0908);padding:16px;box-shadow:inset 0 1px 0 #ffffff1a,0 0 0 1px #ffffff0d;transform:rotateX(10deg) rotateY(-12deg);transition:transform .9s var(--ease)}
.dash:hover .dash__body{transform:none}
.dash__screen{--mc:#f7941d;position:relative;height:100%;border-radius:28px;background:radial-gradient(120% 90% at 50% 100%,color-mix(in srgb,var(--mc) 26%,#050404),#050404 70%);overflow:hidden;padding:20px 26px;display:flex;flex-direction:column;color:#f3efe7;transition:background .6s}
.dash__top,.dash__bot{display:flex;justify-content:space-between;align-items:center;font:600 var(--fs-sm) var(--mono);letter-spacing:.08em}
.dash__bot b{color:var(--mc);transition:color .6s}
.dash__icons{display:flex;gap:12px;align-items:center}
.dash__ico{display:grid;opacity:.22;transition:opacity .3s,color .3s}
.dash__ico.lit{opacity:1;color:var(--mc)}
.dash__ico.alarm{opacity:1;color:#ff3b3b;animation:blink .6s steps(1) infinite}
@keyframes blink{50%{opacity:.15}}
.dash__mid{flex:1;display:grid;place-items:center;position:relative}
.dash__arc{width:min(74%,380px);overflow:visible}
.dash__arc path{fill:none;stroke-width:12;stroke-linecap:round}
.dash__arc .trk{stroke:#f3efe714}
.dash__arc .val{stroke:var(--mc);stroke-dasharray:252;stroke-dashoffset:var(--off,252);transition:stroke .6s;filter:drop-shadow(0 0 8px var(--mc))}
.dash__read{position:absolute;left:50%;bottom:4%;transform:translateX(-50%);text-align:center}
.dash__read b{font:400 var(--fs-n-l)/1 var(--display);font-variant-numeric:tabular-nums}
.dash__read small{display:block;font:600 var(--fs-label) var(--mono);letter-spacing:.2em;opacity:.6}
.dash__mode{display:flex;gap:4px}
.dash__mode i{padding:6px 10px;border-radius:8px;font-style:normal;opacity:.3;transition:all .4s}
.dash__mode i.on{opacity:1;background:var(--mc);color:#050404}
.dash__msg{position:absolute;left:50%;top:6%;transform:translate(-50%,-14px);opacity:0;background:#f3efe7;color:#15110e;font:600 var(--fs-sm) var(--sans);padding:9px 16px;border-radius:999px;white-space:nowrap;transition:opacity .4s,transform .5s var(--ease);z-index:2}
.dash__msg::before{content:"";display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--mc);margin-right:8px;vertical-align:1px}
.dash__msg.on{opacity:1;transform:translate(-50%,0)}
@media (max-width:900px){.smart__grid{grid-template-columns:1fr}.dash__body{aspect-ratio:4/3;transform:none;border-radius:30px;padding:10px}.dash__screen{padding:16px;border-radius:22px}.dash__bot{font-size:var(--fs-micro)}.dash__mode i{padding:5px 6px}}

/* ══════════ LINE-UP — spec ledger ══════════ */
.lineup{padding:var(--sec-l) 0 var(--sec-s)}
.lrows{border-top:1px solid var(--ink);margin-top:30px}
.lrow,.lhead{display:grid;grid-template-columns:40px 1.3fr 1.1fr 1.6fr .7fr .7fr 1.1fr 48px;gap:18px;align-items:center;padding:20px 0;border-bottom:1px solid var(--rule)}
.lhead{font:600 var(--fs-label) var(--mono);letter-spacing:.12em;text-transform:uppercase;color:var(--ink-2);padding:14px 0}
.lrow{transition:padding .4s var(--ease)}
.lrow:hover{padding-left:12px}
.lrow.hide{display:none}
.lrow__n{font:600 var(--fs-meta) var(--mono);color:var(--ink-2)}
.lrow__name{display:flex;align-items:center;gap:12px;font:400 var(--fs-d-xs)/1 var(--display);text-transform:uppercase}
.lrow__name i{width:12px;height:12px;border-radius:50%;background:var(--c);flex:none}
.lrow__cat{display:flex;gap:6px;flex-wrap:wrap}
.lrow__cat span{font:600 var(--fs-micro) var(--mono);letter-spacing:.08em;text-transform:uppercase;padding:6px 9px;border-radius:999px;border:1px solid var(--rule);white-space:nowrap}
.lbar{display:grid;grid-template-columns:1fr 70px;gap:12px;align-items:center;font:600 var(--fs-body-s) var(--mono)}
.lbar i{height:8px;border-radius:9px;background:var(--paper-2);overflow:hidden}
.lbar i::after{content:"";display:block;height:100%;width:0;background:var(--c);border-radius:inherit;transition:width 1.2s var(--ease);transition-delay:var(--d)}
.lrows.in .lbar i::after{width:var(--w)}
.lrow__v{font:600 var(--fs-body) var(--mono)}
.lrow__v small{display:block;font:400 var(--fs-label) var(--sans);color:var(--ink-2)}
.lrow .arr{width:48px;height:48px;border-radius:50%;border:1px solid var(--rule);display:grid;place-items:center;transition:background .3s,color .3s,transform .5s var(--ease)}
.lrow:hover .arr{background:var(--flame);color:#fff;border-color:var(--flame);transform:rotate(-45deg)}
@media (max-width:900px){.lhead{display:none}.lrow{grid-template-columns:1fr 1fr 1fr;gap:12px}.lrow__n,.lrow__cat{display:none}.lrow__name{grid-row:1;grid-column:1/3}.lrow .arr{grid-row:1;grid-column:3;justify-self:end;width:44px;height:44px}.lbar{grid-row:2;grid-column:1/-1}.lrow:hover{padding-left:0}}

/* ══════════ STANDARD — self-drawing icons ══════════ */
.std{padding:var(--sec-s) 0 var(--sec-l)}
.std__grid{display:grid;grid-template-columns:repeat(4,1fr);border-top:1px solid var(--ink)}
.stile{padding:30px 24px 34px;border-bottom:1px solid var(--rule);border-right:1px solid var(--rule);display:grid;gap:12px;align-content:start}
.stile:nth-child(4n){border-right:0}
.stile:nth-child(4n+1){padding-left:0}
.stile__n{font:600 var(--fs-label) var(--mono);color:var(--ink-2);letter-spacing:.1em}
.stile__ico{font-size:46px;height:46px;color:var(--flame);transition:transform .6s var(--ease)}
.stile:hover .stile__ico{transform:translateY(-4px) rotate(-6deg)}
.stile__ico svg.lucide{stroke-width:1.4}
.stile__ico svg *{stroke-dasharray:1;stroke-dashoffset:1;transition:stroke-dashoffset 1.6s var(--ease);transition-delay:var(--d)}
.std__grid.in .stile__ico svg *{stroke-dashoffset:0}
.stile h3{font:400 var(--fs-d-xs)/1 var(--display);text-transform:uppercase}
.stile p{font-size:var(--fs-body-s);color:var(--ink-2)}
@media (max-width:900px){.std__grid{grid-template-columns:1fr 1fr}.stile{padding:24px 16px!important;border-right:0!important}.stile:nth-child(odd){border-right:1px solid var(--rule)!important;padding-left:0!important}}

/* ══════════ WHY — comparison ══════════
   ≥901px: full 4-column table, Hazra column lifted on a glossy dark slab.
   ≤900px: fits the screen (no sideways scroll).
   ≤640px: Hazra vs ONE rival at a time, picked with a switch; the row label
           sits on top so the two values get the full width. */
.why{padding:0 0 var(--sec-l)}
.cmpwrap{padding:18px 0}
.cmp{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1.15fr) minmax(0,1fr) minmax(0,1fr);position:relative}
.cmp__hl{grid-column:2;border-radius:28px;transform:scaleY(0);transform-origin:top;transition:transform 1.1s var(--ease);margin:-14px 0;
  background:linear-gradient(170deg,rgba(255,255,255,.1),rgba(255,255,255,0) 30%),linear-gradient(180deg,#2a211b,#15110e);
  box-shadow:inset 0 1px 0 rgba(255,255,255,.16),0 0 0 1px rgba(255,255,255,.05),0 34px 70px -26px #000000a0}
.cmp.in .cmp__hl{transform:none}
.cmp__c{position:relative;z-index:1;min-height:66px;padding:14px 22px;border-bottom:1px solid var(--rule);display:flex;align-items:center;gap:12px;font:500 var(--fs-body)/1.35 var(--sans);opacity:0;transform:translateY(10px);transition:opacity .5s,transform .6s var(--ease);transition-delay:var(--d)}
.cmp.in .cmp__c{opacity:1;transform:none}
.cmp__c.h{min-height:0;padding-block:6px 18px;font:600 var(--fs-label) var(--mono);letter-spacing:.12em;text-transform:uppercase;color:var(--ink-2);align-items:flex-end}
.cmp__c.k{font-weight:600}
.cmp__ic{width:36px;height:36px;border-radius:12px;flex:none;display:grid;place-items:center;font-size:17px;color:var(--flame);background:color-mix(in srgb,var(--flame) 11%,transparent)}
.cmp__c.us{color:#f3efe7;border-bottom-color:rgba(255,255,255,.08);font-weight:600}
.cmp__c.us.h{color:#fff;font:400 var(--fs-d-s)/1 var(--display);letter-spacing:.04em;flex-direction:column;align-items:flex-start;gap:8px;padding-top:4px}
.cmp__best{font:600 var(--fs-micro)/1 var(--mono);letter-spacing:.12em;padding:6px 9px;border-radius:999px;background:var(--flame);color:#fff}
.cmp__c[data-last]{border-bottom:0}
.ok,.no{width:28px;height:28px;border-radius:50%;display:grid;place-items:center;font-size:14px;flex:none}
.ok{background:var(--flame);color:#fff;box-shadow:0 6px 14px -6px #f0532b}
.no{background:var(--paper-2);color:var(--ink-2)}
.cmp.in .ok{animation:popin .5s cubic-bezier(.3,1.6,.5,1) both;animation-delay:calc(var(--d) + .25s)}
@keyframes popin{from{transform:scale(0)}}
@keyframes cmpswap{from{opacity:0;transform:translateX(14px)}}
.cmp__vs{display:none}
@media (max-width:1100px){
  .cmp__c{padding:12px 16px;font-size:var(--fs-body-s)}
  .cmp__ic{width:32px;height:32px;font-size:15px;border-radius:10px}
}
@media (max-width:900px){
  .cmp{grid-template-columns:minmax(0,1.3fr) minmax(0,1.1fr) minmax(0,1fr) minmax(0,1fr)}
  .cmp__c{padding:12px;gap:8px;font-size:var(--fs-sm);min-height:58px}
  .cmp__ic{display:none}
  .cmp__hl{border-radius:22px;margin:-10px 0}
  .ok,.no{width:24px;height:24px;font-size:12px}
}
@media (max-width:640px){
  .cmp__vs{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 22px;flex-wrap:wrap}
  .cmp__vs>span{font:600 var(--fs-body) var(--sans)}
  .cmp__vs .seg button{padding:11px 16px;min-height:44px}
  .cmp{grid-template-columns:minmax(0,1fr) minmax(0,1fr);row-gap:0}
  .cmp__hl{display:none}
  .cmp__c{grid-row:auto!important;min-height:0}
  .cmp__c.h{display:none}
  .cmp__c.k{grid-column:1 / -1!important;padding:22px 2px 12px;border-bottom:0;font-size:var(--fs-sm);color:var(--ink-2)}
  .cmp__c[data-c="2"]{grid-column:1!important;padding:16px 14px 14px;border:0;border-radius:16px 0 0 16px;
    background:linear-gradient(170deg,rgba(255,255,255,.1),rgba(255,255,255,0) 40%),#1d1713}
  .cmp__c[data-c="3"],.cmp__c[data-c="4"]{grid-column:2!important;padding:16px 14px 14px;border:1px solid var(--rule);border-left:0;border-radius:0 16px 16px 0;
    background:color-mix(in srgb,var(--card) 70%,transparent)}
  .cmp[data-vs="3"] .cmp__c[data-c="4"],.cmp[data-vs="4"] .cmp__c[data-c="3"]{display:none}
  .cmp__c[data-c="2"]::before,.cmp__c[data-c="3"]::before,.cmp__c[data-c="4"]::before{content:attr(data-who);position:absolute;top:0;left:12px;transform:translateY(-50%);
    font:600 var(--fs-micro)/1 var(--mono);letter-spacing:.1em;text-transform:uppercase;padding:4px 7px;border-radius:999px}
  .cmp__c[data-c="2"]::before{background:var(--flame);color:#fff}
  .cmp__c[data-c="3"]::before,.cmp__c[data-c="4"]::before{background:var(--paper-2);color:var(--ink-2)}
  .cmp.swap .cmp__c[data-c="3"],.cmp.swap .cmp__c[data-c="4"]{animation:cmpswap .45s var(--ease)}
}
@media (prefers-reduced-motion:reduce){.cmp.swap .cmp__c{animation:none}}

/* ══════════ PROOF — stamped seals ══════════ */
.proof{padding:20px 0 var(--sec-l)}
.proof__row{display:grid;grid-template-columns:repeat(4,1fr);gap:24px}
.proof__row.thud{animation:thud .28s ease-out}
@keyframes thud{35%{transform:translateY(4px)}}
.seal{display:grid;justify-items:center;gap:14px;text-align:center}
.seal__disc{position:relative;container-type:inline-size;width:min(210px,100%);aspect-ratio:1;display:grid;place-items:center;color:var(--flame);opacity:0;filter:url(#ink)}
.proof__row.in .seal__disc{animation:stamp .55s cubic-bezier(.3,1.5,.5,1) forwards;animation-delay:var(--d)}
@keyframes stamp{0%{opacity:0;transform:scale(1.9) rotate(-24deg)}55%{opacity:1}100%{opacity:1;transform:scale(1) rotate(var(--r))}}
.seal__ring{position:absolute;inset:0;width:100%;height:100%;animation:spin 36s linear infinite}
.seal__ring text{font:600 11px var(--mono);letter-spacing:0;fill:currentColor;text-transform:uppercase}
.seal__ring circle{fill:none;stroke:currentColor}
.seal__core{font:400 clamp(26px,26cqi,62px)/.9 var(--display);text-transform:uppercase}
.seal__core small{display:block;font:600 var(--fs-micro) var(--mono);letter-spacing:.14em;margin-top:6px}
.seal h3{font:600 var(--fs-title)/1.3 var(--sans);margin-top:6px}
.seal p{font-size:var(--fs-body-s);color:var(--ink-2);max-width:240px}
@media (max-width:900px){.proof__row{grid-template-columns:1fr 1fr;gap:40px 16px}}

/* ══════════ FINAL CTA — scroll-scrubbed zoom ══════════ */
.fin{height:200svh}
.fin__pin{position:sticky;top:0;height:100svh;overflow:hidden;display:grid;place-items:center;color:#f3efe7}
.fin__img{position:absolute;inset:0;background:#120f0d;clip-path:inset(calc((1 - var(--p,0))*16%) calc((1 - var(--p,0))*24%) round calc((1 - var(--p,0))*48px))}
.fin__img img{width:100%;height:100%;object-fit:cover;transform:scale(calc(1.5 - var(--p,0)*.5));filter:brightness(.5)}
.fin__txt{position:relative;text-align:center;display:grid;justify-items:center;gap:26px}
.fin__h{font:400 var(--fs-d-mega)/.86 var(--display);text-transform:uppercase}
.fin__h .ln{display:block;overflow:hidden;padding-bottom:.04em}
.fin__h .ln>span{display:inline-block;transform:translateY(105%);transition:transform 1.1s var(--ease)}
.fin__h .ln:nth-child(2)>span{transition-delay:.12s}
.fin__h .it{color:var(--orange)}
.fin.on .fin__h .ln>span{transform:none}
.fin__txt .kicker,.fin__cta{opacity:0;transform:translateY(20px);transition:opacity .8s .3s,transform .8s .3s var(--ease)}
.fin__txt .kicker{color:#f3efe7b3}
.fin.on .fin__txt .kicker,.fin.on .fin__cta{opacity:1;transform:none}
.fin__cta{display:flex;gap:12px;flex-wrap:wrap;justify-content:center}
.fin__line{border:1.5px solid #f3efe7;color:#f3efe7}
@media (max-width:800px){.fin{height:auto}.fin__pin{position:relative;height:88svh}}

/* form + footer additions */
.frow{display:grid;grid-template-columns:1.4fr 1fr;gap:12px}
.cb{display:flex;gap:10px;align-items:center;font-size:var(--fs-sm);color:var(--ink-2);cursor:pointer}
.cb input{accent-color:var(--flame);width:18px;height:18px}
.foot__cities{margin-top:50px;display:grid;grid-template-columns:200px 1fr;gap:20px;align-items:center;border-top:1px solid var(--rule);padding-top:30px}
.foot__cities h4{margin:0}
.foot__base a:hover{color:var(--flame)}
.foot__base nav{display:flex;gap:18px;flex-wrap:wrap}
@media (max-width:700px){.foot__cities{grid-template-columns:1fr}}

/* ══════════ RESPONSIVE PASS ══════════ */
/* line-up ledger: drop the category column before the row gets cramped */
@media (max-width:1200px) and (min-width:901px){
  .lrow,.lhead{grid-template-columns:36px 1.3fr 1.7fr .7fr .7fr 1.1fr 44px;gap:14px}
  .lrow__cat,.lhead span:nth-child(3){display:none}
  .lrow .arr{width:44px;height:44px}
}
/* tablet */
@media (max-width:900px){
  .head{margin-bottom:32px}
  .close__panel{padding:26px}
  .flip__f,.flip__b{padding:26px}
}
/* phones */
@media (max-width:640px){
  .head{gap:16px;margin-bottom:26px}
  .btn{padding:15px 22px}
  .stat h3{font-size:var(--fs-body)}
  .mani__body{padding:22px 18px}
  .opt{padding:14px;gap:12px}
  .gscore{padding:22px;gap:20px}
  .gscore__foot .btn{width:100%;justify-content:center}
  .qtile{padding:18px;min-height:150px}
  .form{padding:18px}
  .frow{grid-template-columns:1fr}
  .fin__cta .btn{flex:1 1 220px;justify-content:center}
  .foot__base{flex-direction:column;align-items:flex-start;gap:12px}
  .pcard__specs div{font-size:var(--fs-body)}
  .rcard{width:min(290px,80vw)}
}
/* small phones: long labels may wrap instead of pushing the page wide */
@media (max-width:400px){
  .btn{white-space:normal;text-align:left;line-height:1.25}
  .hero__facts{gap:14px}
  .hero__side .btn{flex:1 1 100%;justify-content:center}
  .proof__row{grid-template-columns:1fr 1fr;gap:28px 10px}
  .chip{padding:9px 14px}
}

/* ══════════ FIT EVERY WIDTH — nothing may push the page wider than the screen ══════════ */
html{overflow-x:hidden}
@supports (overflow:clip){html{overflow-x:clip}}
.rmarq{overflow:hidden}
.rev,.news,.blog,.coll,.hl,.pack,.smart,.why,.std,.lineup,.find,.roads,.close,.calc,.batt,.proof,.jour,.qa,.faq,.cta,.stats,.mani{overflow-x:clip}
.fillt{max-width:100%;font-size:clamp(44px,14vw,230px)}
.gchip{max-width:100%}
.pack__stage::after{width:min(320px,80%)}
@media (max-width:900px){.foot__cities{grid-template-columns:1fr}}
@media (max-width:640px){
  [data-anim="left"]{transform:translateX(-24px)}
  [data-anim="right"]{transform:translateX(24px)}
  [data-anim].in{transform:none}
  .btn{white-space:normal;line-height:1.25}
}

/* ══════════ MOBILE PASS — layout ══════════ */
/* hero card: its column may never grow past the card (the Google chip used to force it wider) */
.hero__side{grid-template-columns:minmax(0,1fr)}
.hero__side>*{min-width:0}
/* narrow phones: the one-line chip doesn't fit → two lines (logo · rating + stars / review count), still only as wide as its text */
@media (max-width:30em){
  .gchip{display:inline-grid;grid-template-columns:auto auto auto;justify-content:start;column-gap:8px;row-gap:3px;border-radius:22px}
  .gchip__g{grid-row:span 2;align-self:center}
  .gchip>span:last-child{grid-column:2/-1}
}
@media (max-width:640px){
  :root{--sec-l:56px;--sec-s:30px}
  .hero__ov{padding:64px 16px 20px;gap:18px}
  .hero__side{padding:18px;gap:14px}
  .hero__side .btn{flex:1 1 100%;justify-content:center}
  .gchip{width:auto;justify-self:start}
  .cut--br{display:none} /* scroll arrow sat on top of the WhatsApp / call buttons */
  .reel{height:260vh}
  .scard{min-height:0}
  .scard__txt{padding:24px 20px}
  .sw{gap:10px}.sw button{width:26px;height:26px}
  .cmp__vs .seg{flex:1}.cmp__vs .seg button{flex:1}
  .faq__q{padding:18px 0}
  .seal__disc{filter:none}
}

/* ══════════ MOBILE PASS — touch motion ══════════ */
@media (hover:none){
  .btn,.pcard,.opt,.qtile,.rcard,.ncard,.chip,.faq__q,.rbtn,.sw button{-webkit-tap-highlight-color:transparent}
  .pcard:hover,.opt:hover{transform:none}
  .btn:active,.opt:active,.chip:active,.rbtn:active{transform:scale(.96)}
  .pcard:active,.qtile:active,.ncard:active,.rcard:active{transform:scale(.98)}
  .pcard,.qtile,.ncard,.rcard,.opt,.chip{transition:transform .25s var(--ease)}
}
/* collection swipe hint: first card nudges left twice when the row comes into view, until swiped */
@keyframes nudge{40%{transform:translateX(-22px)}}
@media (max-width:800px){
  .coll.hint .coll__track:not(.swiped) .pcard:first-child{animation:nudge 1.3s var(--ease) .3s 2}
}

@media (prefers-reduced-motion:reduce){
  *,*::before,*::after{animation-duration:.001s!important;animation-iteration-count:1!important;transition-duration:.001s!important}
  [data-anim]{opacity:1!important;transform:none!important;filter:none!important;clip-path:none!important}
  .intro{display:none}
}
</style>
<link rel="stylesheet" href="{{ asset_v('styles/bento-glass.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/nav.css') }}">
<link rel="stylesheet" href="{{ asset_v('styles/components/site-chrome.css') }}">
</head>
<body>
<script>document.documentElement.classList.add('intro-on')</script>

<!-- ══════════ INTRO MOTION GRAPHIC ══════════
     Charging ring + self-drawing bolt + speed streaks + letter rise,
     counter 000→100, then a 5-column curtain splits away.
     Once per session; click anywhere to skip. -->
<div class="intro" id="intro" aria-hidden="true">
  <div class="intro__cols"><i style="--k:0"></i><i style="--k:1"></i><i style="--k:2"></i><i style="--k:3"></i><i style="--k:4"></i></div>
  <div class="intro__lines" id="streaks"></div>
  <div class="intro__core">
    <svg class="intro__ring" viewBox="0 0 170 170">
      <defs><linearGradient id="ig" x1="0" x2="1"><stop offset="0" stop-color="#7b2ff7"/><stop offset=".5" stop-color="#f0532b"/><stop offset="1" stop-color="#f7941d"/></linearGradient></defs>
      <circle class="trk" cx="85" cy="85" r="70"/>
      <circle class="bar" id="introBar" cx="85" cy="85" r="70"/>
      <path class="intro__bolt" d="M92 40 L62 92 H84 L76 130 L110 74 H88 Z"/>
    </svg>
    <div class="intro__word" id="introWord">HAZRA</div>
    <div class="intro__meta"><span>CHARGING</span><b id="introPct">000</b><span>%</span></div>
  </div>
  <span class="intro__tl">ELECTRIC · MADE FOR INDIA</span>
  <span class="intro__skip">CLICK TO SKIP →</span>
</div>

<div class="sbar" id="sbar"></div>
<div class="cur" id="cur"></div><div class="cur-ring" id="curRing"></div>
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <filter id="ink"><feTurbulence type="fractalNoise" baseFrequency=".85" numOctaves="2" result="n"/><feDisplacementMap in="SourceGraphic" in2="n" scale="3"/></filter>
  <defs><path id="sealp" d="M100,100 m-80,0 a80,80 0 1,1 160,0 a80,80 0 1,1 -160,0"/></defs>
</svg>
<div class="bfloat" id="bfloat"><img alt="" id="bfloatImg" src="{{ site_image('dynamo-hero.webp') }}"></div>

<!-- ══════════ NAV ══════════ -->
<!-- SITE:NAV -->
@include('site.partials.nav', ['page' => 'index'])
<!-- /SITE:NAV -->

<!-- ══════════ HERO ══════════ -->
<section class="hero">
  <div class="hero__stage">
    <div class="hero__img" id="heroImg">
      <img class="light" src="{{ site_image('dynamo-hero.webp') }}" alt="Storm, Lima and Neon electric scooters" style="object-position:50% 48%">
      <img class="dark" src="{{ site_image('dynamo-hero-night.webp') }}" alt="" aria-hidden="true" style="object-position:50% 48%">
      <div class="cut cut--tl"><a class="tag tag--flame" href="{{ route('site.models') }}"><i data-lucide="sparkles"></i>Just launched · NJA ~ 7</a></div>

      <div class="hero__ov">
        <div>
          <div class="kicker" style="--d:.6s"><b>●</b> Electric scooters for everyday India</div>
          <h1 class="hero__title">
            <span class="split" data-split>Ride</span><br>
            <span class="split" data-split>quiet.</span> <span class="split it" data-split>elegant</span>
          </h1>
        </div>
        <div class="hero__side glass">
          <p>Up to 180&nbsp;km per charge, 4–5 hour wall-socket charging and 400+ dealers across India. Built a few hundred at a time, serviced by the people who sold it to you.</p>
          <div style="display:flex;gap:10px;flex-wrap:wrap;--d:1s">
            <a class="btn btn--flame mag" href="#ride">Book a test ride <i data-lucide="arrow-right"></i></a>
            <a class="btn btn--line mag" href="#collection">See models</a>
          </div>
          <a class="gchip" href="#reviews" style="--d:1.1s">
          <span class="gchip__g"><svg width="16" height="16" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.4 30.2 0 24 0 14.6 0 6.6 5.4 2.6 13.2l7.8 6C12.3 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.1 24.6c0-1.6-.1-3.1-.4-4.6H24v9h12.4c-.5 2.9-2.2 5.3-4.6 7l7.4 5.7c4.3-4 6.9-9.9 6.9-17.1z"/><path fill="#FBBC05" d="M10.4 28.8a14.5 14.5 0 0 1 0-9.6l-7.8-6A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.8-6z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.4-5.7c-2.1 1.4-4.8 2.3-8.5 2.3-6.3 0-11.7-4.1-13.6-9.7l-7.8 6C6.6 42.6 14.6 48 24 48z"/></svg></span>
          <b>4.8</b><span class="stars">★★★★★</span><span>1,284 Google reviews</span>
        </a>
          <div class="hero__facts" style="--d:1.25s">
            <div><b>180 KM</b><small>Range / charge</small></div>
            <div><b>4–5 H</b><small>Wall-socket charge</small></div>
            <div><b>Dynamo</b><small>Westbengal Dealer</small></div>
          </div>
        </div>
      </div>

      <div class="cut cut--br" style="--r:28px">
        <a class="hero__orbitwrap glass" href="#collection" aria-label="Scroll to models">
          <svg class="hero__orbit" viewBox="0 0 96 96" aria-hidden="true">
            <defs><path id="circ" d="M48,48 m-38,0 a38,38 0 1,1 76,0 a38,38 0 1,1 -76,0"/></defs>
            <text><textPath href="#circ">Zero petrol • Zero noise • Zero excuses •</textPath></text>
          </svg>
          <span class="rbtn" style="width:50px;height:50px"><i data-lucide="arrow-down"></i></span>
        </a>
      </div>
      <!-- <div class="spec-tag" style="left:70%;top:24%;animation-delay:1.7s">LED<small>projector headlamp</small></div>
      <div class="spec-tag" style="left:84%;top:52%;animation-delay:1.9s">200 KM<small>top range / charge</small></div>
      <div class="spec-tag" style="left:58%;top:66%;animation-delay:2.1s">HYDRAULIC<small>front + rear suspension</small></div> -->
    </div>
  </div>
</section>

<!-- ══════════ STATS ══════════ -->
<section class="stats">
  <div class="wrap">
    <div class="stats__grid">

      <div class="stat" style="--c:var(--flame)">
        <span class="stat__ic" aria-hidden="true">
          <i data-lucide="map-pin"></i>
        </span>
        <div class="odo" data-odo="Bardhaman">
          <sub>WEST BENGAL</sub>
        </div>
        <h3>Our Home Ground</h3>
        <p>Driving the electric mobility revolution from Bardhaman.</p>
      </div>

      <div class="stat" style="--c:var(--violet)">
        <span class="stat__ic" aria-hidden="true">
          <i data-lucide="award"></i>
        </span>
        <div class="odo" data-odo="Dynamo">
          <sub>MAIN DEALER HUB</sub>
        </div>
        <h3>Hazra Electric Bike</h3>
        <p>Official West Bengal main dealer hub for Dynamo electric scooters.</p>
      </div>

      <div class="stat" style="--c:var(--blue)">
        <span class="stat__ic" aria-hidden="true">
          <i data-lucide="bike"></i>
        </span>
        <div class="odo" data-odo="Multiple">
          <sub>EV MODELS</sub>
        </div>
        <h3>Electric Mobility</h3>
        <p>Explore Dynamo electric scooters designed for everyday journeys.</p>
      </div>

      <div class="stat" style="--c:var(--magenta)">
        <span class="stat__ic" aria-hidden="true">
          <i data-lucide="wrench"></i>
        </span>
        <div class="odo" data-odo="360°">
          <sub>SUPPORT</sub>
        </div>
        <h3>Sales & After-Sales Care</h3>
        <p>Test rides, expert assistance and dependable service support.</p>
      </div>

    </div>
  </div>
</section>

<!-- ══════════ MANIFESTO ══════════ -->
<section class="mani" id="about">
  <div class="wrap mani__grid">
    <figure class="mani__media" data-anim="iris">
      <img src="{{ site_image('about.png') }}" alt="Hazra electric scooter" loading="lazy">
      <div class="cut cut--bl"><a class="tag" href="#reel">▶ Scroll the reel</a></div>
    </figure>
    <div class="mani__body">
      <div class="kicker scr"><b>01</b> Why we exist</div>
      <h2 class="mani__h">One frame. One battery. <span class="it">One stubborn idea.</span></h2>
      <p class="mani__text" id="mani">Hazra started with a simple belief — that an electric scooter should feel like something you *want* to ride, not something you settle for. So every model shares the same spine, and we publish the range we *actually* measured.</p>
      <ul class="mani__pts">
        <li><span class="mani__ic"><i data-lucide="battery-charging"></i></span><b>Swappable pack</b><small>The same battery under every highway-speed model.</small></li>
        <li><span class="mani__ic"><i data-lucide="gauge"></i></span><b>City torque map</b><small>Written for stop-start Indian traffic.</small></li>
        <li><span class="mani__ic"><i data-lucide="shield"></i></span><b>One-piece body</b><small>Pressed in one go, so nothing rattles loose.</small></li>
      </ul>
      <a class="btn btn--ink mag" href="{{ route('site.our-story') }}">Read our story <i data-lucide="arrow-right"></i></a>
    </div>
  </div>
</section>

<!-- ══════════ REEL — the video only rolls while you scroll ══════════ -->
<section class="reel" id="reel" aria-label="Hazra in motion">
  <div class="reel__pin">
    <div class="reel__frame">
      <video id="reelVid" muted playsinline preload="auto"><source src="{{ asset('assets/1.webm') }}" type="video/webm"><source src="{{ asset('assets/1.mp4') }}" type="video/mp4"></video>
      <div class="reel__shade"></div>
      <div class="reel__top">
        <div class="kicker"><b>▶</b> Hazra in motion</div>
        <span class="reel__state" aria-live="polite"><i></i><span class="on">Rolling</span><span class="off">Paused · keep scrolling</span><span class="reel__tc" id="reelTc">00:00</span></span>
      </div>
      <div class="reel__panels">
        <article class="rpanel on">
          <div class="rpanel__n">01 / 04 · Silent start</div>
          <h3>Twist and <span class="it">glide.</span></h3>
          <p>No kick, no choke, no clatter at the signal. A torque map written for stop-start Indian traffic pulls you off the line the moment you ask.</p>
        </article>
        <article class="rpanel">
          <div class="rpanel__n">02 / 04 · Range</div>
          <h3>200 km on <span class="it">one</span> charge.</h3>
          <p>The range we actually measured on real city roads — not a lab number. Most riders charge twice a week.</p>
          <div class="rpanel__stat"><div><b>200 KM</b><small>Top range</small></div><div><b>4–5 H</b><small>Wall-socket charge</small></div></div>
        </article>
        <article class="rpanel">
          <div class="rpanel__n">03 / 04 · Built tight</div>
          <h3>Nothing <span class="it">rattles</span> loose.</h3>
          <p>One-piece pressed body, hydraulic suspension front and rear, LED projector headlamp and the same swappable pack under every highway-speed model.</p>
        </article>
        <article class="rpanel">
          <div class="rpanel__n">04 / 04 · Near you</div>
          <h3>Ride it <span class="it">today.</span></h3>
          <p>400+ dealers across India, up to five years of after-sales cover, and service from the people who sold it to you.</p>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:22px"><a class="btn btn--flame mag" href="#ride">Book a test ride <i data-lucide="arrow-right"></i></a></div>
        </article>
      </div>
      <nav class="reel__rail" aria-label="Reel chapters">
        <button class="on" data-reel="0">Start</button><button data-reel="1">Range</button><button data-reel="2">Build</button><button data-reel="3">Ride</button>
      </nav>
      <div class="reel__hint">Scroll to play ↓</div>
      <div class="reel__bar"><i></i></div>
    </div>
  </div>
</section>

<!-- ══════════ COLLECTION ══════════ -->
<section class="coll" id="collection">
  <div class="coll__pin">
    <div class="wrap head" style="margin:0">
      <div>
        <div class="kicker scr"><b>02</b> The electric family</div>
        <h2 class="h2" style="margin-top:14px">Six models. <span class="it grad">One</span> spine.</h2>
      </div>
      <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <span style="font:600 var(--fs-meta) var(--mono)" id="collCount">01 / 06</span>
        <div class="prog" id="collProg"><i></i></div>
      </div>
    </div>
    <div class="coll__track" id="collTrack"></div>
  </div>
</section>

<!-- ══════════ HIGHLIGHTS — stacking cards ══════════ -->
<section class="hl" id="highlights">
  <div class="wrap">
    <div class="head">
      <div><div class="kicker scr"><b>03</b> Get the highlights</div>
      <h2 class="h2" style="margin-top:14px" data-anim="rise">Five reasons, <span class="it" style="color:var(--violet)">stacked.</span></h2></div>
      <p class="lead" data-anim="up">Keep scrolling. Each card settles on the one before it, the way a good commute settles into routine.</p>
    </div>
    <div class="stack" id="stack"></div>
  </div>
</section>

<!-- ══════════ FINDER QUIZ ══════════ -->
<section class="find" id="finder">
  <div class="wrap">
    <div class="find__box" data-anim="scale">
      <div class="cut cut--tr"><span class="tag tag--ink"><i data-lucide="timer"></i>30 seconds</span></div>
      <div>
        <div class="kicker scr"><b>04</b> Find my scooter</div>
        <h2 class="h2" style="margin-top:14px;font-size:var(--fs-d-l)">Three questions. <span class="it" style="color:var(--flame)">One match.</span></h2>
        <p style="color:var(--ink-2);margin-top:16px;max-width:360px">Tell us how you ride and we'll point you to the model that fits — no sales call needed.</p>
        <div class="find__steps" id="fsteps"><i></i><i></i><i></i><i></i></div>
      </div>
      <div class="find__stage" id="fstage"></div>
    </div>
  </div>
</section>

<!-- ══════════ MADE FOR THE WAY INDIA MOVES — sticky image, scrolling text ══════════ -->
<section class="roads" id="roads">
  <div class="wrap">
    <div class="head">
      <div><div class="kicker scr"><b>05</b> Everyday rides · Thoughtful design · Electric freedom</div>
      <h2 class="h2" style="margin-top:14px" data-anim="rise">Made for the way <span class="it" style="color:var(--flame)">India moves.</span></h2></div>
      <p class="lead" data-anim="up">From daily office commutes to quick city errands, Dynamo electric scooters bring together distinctive styling, practical comfort and an effortless riding experience for everyday journeys.</p>
    </div>
    <div class="roads__grid">
      <div class="roads__sticky">
        <div class="roads__frame" id="roadsFrame">
          <img src="{{ site_image('dynamo-storm.webp') }}" alt="Dynamo Storm electric scooter" style="object-position:60% 70%">
          <img src="{{ site_image('dynamo-lima-mint.webp') }}" alt="Dynamo Lima electric scooter" style="object-position:30% 70%" loading="lazy">
          <img src="{{ site_image('dynamo-hero.webp') }}" alt="The Dynamo electric scooter lineup" style="object-position:50% 50%" loading="lazy">
          <div class="cut cut--tl"><span class="tag" id="roadsTag">01 / 03</span></div>
          <div class="roads__read" id="roadsRead"></div>
        </div>
      </div>
      <div class="roads__steps" id="roadsSteps"></div>
    </div>
  </div>
</section>

<!-- ══════════ UP CLOSE — hotspots ══════════ -->
<section class="close" id="upclose">
  <div class="wrap">
    <div class="head">
      <div><div class="kicker scr"><b>06</b> Up close</div>
      <h2 class="h2" style="margin-top:14px" data-anim="clip">The parts you <span class="it grad">feel.</span></h2></div>
      <p class="lead" data-anim="up">Tap a hotspot — or just watch, it walks itself through.</p>
    </div>
    <div class="close__grid">
      <div class="close__img" id="cimg" data-anim="iris" data-cursor="Tap">
        <img src="{{ site_image('dynamo-hero.webp') }}" alt="Hazra scooter detail view">
      </div>
      <div class="close__panel" data-anim="right">
        <div class="close__body" id="cbody"></div>
        <div class="close__nav" id="cnav"></div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ DARK BLOCK ══════════ -->
<div class="dark">
<section class="calc" id="savings">
  <div class="wrap">
    <div class="kicker scr"><b>07</b> Running-cost calculator</div>
    <h2 class="h2" style="margin-top:14px" data-anim="clip">What petrol is <span class="it" style="color:var(--orange)">really</span> costing you.</h2>
    <div class="calc__grid">
      <div data-anim="left">
        <label>Daily ride <output id="oKm">40 km</output></label>
        <input class="range" id="km" type="range" min="5" max="150" value="40">
        <label>Petrol price <output id="oPet">₹105 / L</output></label>
        <input class="range" id="pet" type="range" min="90" max="120" value="105">
        <label>Electricity tariff <output id="oUnit">₹8 / unit</output></label>
        <input class="range" id="unit" type="range" min="4" max="14" value="8">
        <label>Years of riding <output id="oYr">4 years</output></label>
        <input class="range" id="yrs" type="range" min="1" max="10" value="4">
        <div class="bars">
          <div><span>Petrol</span><i style="--bc:#f3efe7;--w:100%"></i><span id="tP">₹0</span></div>
          <div><span>Hazra EV</span><i style="--bc:var(--flame);--w:10%" id="bE"></i><span id="tE">₹0</span></div>
        </div>
        <p class="calc__note">Monthly running cost at 30 riding days. Assumes a petrol scooter at 45 km/L and an EV using ~3 units per 100 km. Estimate only.</p>
      </div>
      <div class="calc__out" data-anim="scale">
        <div class="calc__cell calc__cell--big"><span>What you keep in <em id="yrTxt" style="font-style:normal">4 years</em></span><b id="sYears">₹0</b></div>
        <div class="calc__cell"><span>Per month</span><b id="sMonth">₹0</b></div>
        <div class="calc__cell"><span>Cost per km</span><b id="sKm">₹0</b></div>
        <div class="calc__cell"><span>CO₂ avoided / yr</span><b id="sCo2">0 kg</b></div>
        <div class="calc__cell"><span>Trees' worth</span><b id="sTree">0</b></div>
      </div>
    </div>
  </div>
</section>

<section class="batt">
  <div class="wrap">
    <div class="kicker scr"><b>08</b> Choose your battery</div>
    <h2 class="h2" style="margin-top:14px" data-anim="blur">Graphene or <span class="it grad">lithium?</span></h2>
    <div class="batt__grid">
      <div class="flip" tabindex="0" role="button" aria-label="Lead-graphene details" data-anim="left" data-cursor="Flip">
        <div class="flip__f">
          <img class="batt-photo" src="{{ site_image('batt-lead.webp') }}" alt="Lead-graphene battery pack" loading="lazy">
          <div><h3>Lead<br>Graphene</h3><p style="opacity:.7;margin:10px 0 18px">The value pick. Lower upfront price, tough in heat, easy to replace.</p><span class="flip__cta"><i data-lucide="rotate-3d"></i> Tap to compare</span></div>
        </div>
        <div class="flip__b">
          <h3 style="font-size:var(--fs-d-s)">Graphene</h3>
          <ul><li>Typical pack <b>60V / 32AH</b></li><li>Charge time <b>6–8 h</b></li><li>Cycle life <b>~600</b></li><li>Weight <b>Heavier</b></li></ul>
          <span class="flip__cta"><i data-lucide="rotate-ccw"></i> Tap to flip back</span>
        </div>
      </div>
      <div class="flip" tabindex="0" role="button" aria-label="Lithium-ion details" data-anim="right" data-cursor="Flip">
        <div class="flip__f">
          <img class="batt-photo" src="{{ site_image('batt-li.webp') }}" alt="Lithium-ion battery pack" loading="lazy">
          <div><h3>Lithium<br>Ion</h3><p style="opacity:.7;margin:10px 0 18px">The range pick. Lighter, faster to charge, lasts years longer.</p><span class="flip__cta"><i data-lucide="rotate-3d"></i> Tap to compare</span></div>
        </div>
        <div class="flip__b">
          <h3 style="font-size:var(--fs-d-s)">Li‑ion</h3>
          <ul><li>Typical pack <b>72V / 45AH</b></li><li>Charge time <b>4–5 h</b></li><li>Cycle life <b>~1,500+</b></li><li>Weight <b>Lighter</b></li></ul>
          <span class="flip__cta"><i data-lucide="rotate-ccw"></i> Tap to flip back</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ HOLD THE PACK — drag-to-rotate 3D battery (pure CSS 3D) ══════════ -->
<section class="pack" id="pack">
  <div class="wrap">
    <div class="kicker scr"><b>09</b> Hold the pack</div>
    <div class="pack__grid">
      <div>
        <h2 class="h2" style="margin:14px 0 18px" data-anim="blur">Turn it <span class="it" style="color:var(--orange)">over.</span></h2>
        <p style="opacity:.7;margin-bottom:26px;max-width:440px">The same swappable lithium pack sits under every highway-speed Hazra. Grab it, spin it, look for the seams. There aren't many.</p>
        <div class="pack__read" id="packRead" aria-live="polite"></div>
        <div class="pack__specs">
          <div><b>72<small>V</small></b><span>Nominal</span></div>
          <div><b>45<small>AH</small></b><span>Capacity</span></div>
          <div><b>3.24<small>KWH</small></b><span>Energy</span></div>
          <div><b>1,500<small>+</small></b><span>Charge cycles</span></div>
        </div>
      </div>
      <div class="pack__stage" id="packStage" tabindex="0" role="img" aria-label="3D battery pack. Drag, or use the arrow keys, to rotate." data-cursor="Drag">
        <div class="box" id="box">
          <div class="face f-front"><div class="fhead"><b>HAZRA</b><small>LI‑ION · SWAPPABLE</small></div><div class="fbig">72<small>V</small></div><div><div class="fstripe"></div><div class="frow2" style="margin-top:12px"><span>45 AH</span><span>3.24 KWH</span></div></div></div>
          <div class="face f-back"><div class="fhead"><b>SPEC PLATE</b><small>SN HZ‑72‑0045‑2611</small></div><ul class="plate"><li>Nominal<b>72 V</b></li><li>Capacity<b>45 Ah</b></li><li>Charge<b>84 V · 8 A</b></li><li>Rating<b>IP67</b></li></ul><div class="barcode"></div></div>
          <div class="face f-right fins"><span class="vlab">COOLING FINS</span></div>
          <div class="face f-left"><span class="vlab">BMS · 20S</span><div class="leds"><i style="--k:0"></i><i style="--k:1"></i><i style="--k:2"></i><i style="--k:3"></i></div></div>
          <div class="face f-top"><div class="handle"></div><div class="pins"><i></i><i></i><i></i></div></div>
          <div class="face f-bot">IP67 · SEALED</div>
        </div>
        <span class="pack__hint" id="packHint"><i data-lucide="hand"></i> Drag to rotate</span>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ SMART FEATURES — live instrument cluster ══════════ -->
<section class="smart" id="smart">
  <div class="wrap">
    <div class="kicker scr"><b>10</b> Smart features</div>
    <h2 class="h2" style="margin-top:14px" data-anim="clip">A dash that <span class="it grad">talks back.</span></h2>
    <div class="smart__grid">
      <div id="sfeats" role="tablist" aria-label="Smart features"></div>
      <div class="dash" data-anim="tilt"><div class="dash__body"><div class="dash__screen" id="dash">
        <div class="dash__top"><span id="dClock">09:41</span><span class="dash__icons"><span class="dash__ico" id="dBt"><i data-lucide="bluetooth"></i></span><span class="dash__ico" id="dLock"><i data-lucide="lock"></i></span><span class="dash__ico" id="dApp"><i data-lucide="smartphone"></i></span><span>87%</span></span></div>
        <div class="dash__mid">
          <div class="dash__msg" id="dMsg"></div>
          <svg class="dash__arc" viewBox="0 0 200 115" aria-hidden="true"><path class="trk" d="M20,105 A80,80 0 0 1 180,105"/><path class="val" id="dArc" d="M20,105 A80,80 0 0 1 180,105"/></svg>
          <div class="dash__read"><b id="dSpd">0</b><small>KM/H</small></div>
        </div>
        <div class="dash__bot"><span>ODO <b>03,812</b></span><span class="dash__mode" id="dMode"><i>ECO</i><i>CITY</i><i>SPORT</i></span><span>RANGE <b id="dRng">142</b></span></div>
      </div></div></div>
    </div>
  </div>
</section>
</div>

<!-- ══════════ COMPLETE LINE-UP — spec ledger ══════════ -->
<section class="lineup" id="lineup">
  <div class="wrap">
    <div class="head" style="margin-bottom:0">
      <div><div class="kicker scr"><b>11</b> Complete line-up</div>
      <h2 class="h2" style="margin-top:14px" data-anim="rise">Every model, <span class="it" style="color:var(--violet)">one sheet.</span></h2></div>
      <div class="chips" id="lchips" role="group" aria-label="Filter by category"></div>
    </div>
    <div class="lrows" id="lrows"><div class="lhead"><span>#</span><span>Model</span><span>Built for</span><span>Range</span><span>Load</span><span>Charge</span><span>Warranty</span><span></span></div></div>
    <p class="sample-note">Claimed range figures · prices on request · hover a row to preview</p>
  </div>
</section>

<!-- ══════════ STANDARD FEATURES — self-drawing icons ══════════ -->
<section class="std" id="standard">
  <div class="wrap">
    <div class="head">
      <div><div class="kicker scr"><b>12</b> Standard on every Hazra</div>
      <h2 class="h2" style="margin-top:14px" data-anim="clip">No <span class="it grad">add-on</span> list.</h2></div>
      <p class="lead" data-anim="up">The cheapest Hazra gets the same safety and convenience kit as the flagship. Here's what comes with every one.</p>
    </div>
    <div class="std__grid" id="stdGrid"></div>
  </div>
</section>

<!-- ══════════ WHY CHOOSE HAZRA — comparison ══════════ -->
<section class="why" id="why">
  <div class="wrap">
    <div class="head">
      <div><div class="kicker scr"><b>13</b> Why choose Hazra</div>
      <h2 class="h2" style="margin-top:14px" data-anim="left">Side by <span class="it" style="color:var(--flame)">side.</span></h2></div>
      <p class="lead" data-anim="up">How a Hazra compares with a typical electric scooter and a petrol one.</p>
    </div>
    <div class="cmpwrap">
      <div class="cmp__vs" role="group" aria-label="Compare Hazra with">
        <span>Hazra vs</span>
        <div class="seg" id="cmpVs"><button type="button" class="on" data-vs="3" aria-pressed="true">Typical EV</button><button type="button" data-vs="4" aria-pressed="false">Petrol</button><i aria-hidden="true"></i></div>
      </div>
      <div class="cmp" id="cmp" data-vs="3"></div>
    </div>
    <p class="sample-note">Indicative figures for the prototype. Confirm before launch.</p>
  </div>
</section>

<!-- ══════════ GOOGLE RATING + REVIEWS ══════════ -->
<section class="rev" id="reviews">
  <div class="wrap rev__head">
    <div>
      <div class="kicker scr"><b>14</b> What riders say</div>
      <h2 class="h2" style="margin-top:14px" data-anim="up">Rated by riders, <span class="it" style="color:var(--flame)">not ads.</span></h2>
      <!-- PROTOTYPE: rating + reviews are SAMPLE content. Replace with the live
           Google Places feed (rating, user_ratings_total, reviews) via website/api. -->
      <p class="sample-note">Sample data · connect Google Places for live reviews</p>
    </div>
    <div class="gscore" id="gscore" data-anim="scale">
      <div class="gscore__big">
        <b>4.8</b>
        <span class="gstars" style="--pct:96%">★★★★★</span>
        <small>1,284 reviews</small>
      </div>
      <div class="gbars">
        <div>5<i style="--w:84%;--d:.1s"></i>84%</div>
        <div>4<i style="--w:10%;--d:.2s"></i>10%</div>
        <div>3<i style="--w:3%;--d:.3s"></i>3%</div>
        <div>2<i style="--w:1%;--d:.4s"></i>1%</div>
        <div>1<i style="--w:2%;--d:.5s"></i>2%</div>
      </div>
      <div class="gscore__foot">
        <span class="glogo"><svg width="20" height="20" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.4 30.2 0 24 0 14.6 0 6.6 5.4 2.6 13.2l7.8 6C12.3 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.1 24.6c0-1.6-.1-3.1-.4-4.6H24v9h12.4c-.5 2.9-2.2 5.3-4.6 7l7.4 5.7c4.3-4 6.9-9.9 6.9-17.1z"/><path fill="#FBBC05" d="M10.4 28.8a14.5 14.5 0 0 1 0-9.6l-7.8-6A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.8-6z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.4-5.7c-2.1 1.4-4.8 2.3-8.5 2.3-6.3 0-11.7-4.1-13.6-9.7l-7.8 6C6.6 42.6 14.6 48 24 48z"/></svg>Google Reviews</span>
        <a class="btn btn--ink mag" href="#" style="padding:12px 18px">Write a review <i data-lucide="pen-line"></i></a>
      </div>
    </div>
  </div>
  <div class="rmarq" id="rmarq" data-cursor="Pause"></div>
</section>

<!-- ══════════ PROOF OVER PROMISES — stamped seals ══════════ -->
<section class="proof" id="proof">
  <div class="wrap">
    <div class="head">
      <div><div class="kicker scr"><b>15</b> Proof over promises</div>
      <h2 class="h2" style="margin-top:14px" data-anim="blur">Stamped, <span class="it" style="color:var(--flame)">not claimed.</span></h2></div>
      <p class="lead" data-anim="up">The certificates, the warranty and the number of riders still on the road.</p>
    </div>
    <!-- PROTOTYPE: certifications are placeholders. Owner to confirm before launch. -->
    <div class="proof__row" id="proofRow"></div>
  </div>
</section>

<!-- ══════════ JOURNEY ══════════ -->
<section class="jour">
  <div class="wrap">
    <div class="head">
      <div><div class="kicker scr"><b>16</b> From showroom to street</div>
      <h2 class="h2" style="margin-top:14px" data-anim="clip">Four steps to <span class="it grad">your keys.</span></h2></div>
    </div>
    <div class="jour__wrap" id="jour">
      <svg class="jour__svg" preserveAspectRatio="none" viewBox="0 0 1000 400"><path id="jpath" vector-effect="non-scaling-stroke" d="M60,80 C200,80 220,320 380,320 S560,80 640,80 S820,320 960,320"/></svg>
      <div class="jour__steps">
        <div class="step" data-anim="tilt" style="--d:0s"><span class="step__n">01</span><span class="step__ico"><i data-lucide="calendar-check"></i></span><h3>Book a test ride</h3><p>Pick a model and a dealer. We call back within a working day.</p></div>
        <div class="step" data-anim="tilt" style="--d:.12s"><span class="step__n">02</span><span class="step__ico"><i data-lucide="bike"></i></span><h3>Ride it your way</h3><p>Your route, your traffic. Bring the person who'll ride pillion.</p></div>
        <div class="step" data-anim="tilt" style="--d:.24s"><span class="step__n">03</span><span class="step__ico"><i data-lucide="file-check-2"></i></span><h3>Finance &amp; paperwork</h3><p>EMI options, registration and insurance handled at the dealership.</p></div>
        <div class="step" data-anim="tilt" style="--d:.36s"><span class="step__n">04</span><span class="step__ico"><i data-lucide="shield-check"></i></span><h3>Register warranty</h3><p>Activate free or extended cover in the app and you're set.</p></div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ QUICK ACTIONS ══════════ -->
<section class="qa">
  <div class="wrap">
    <div class="qa__grid">
      <a class="qtile" href="#ride" style="--qc:var(--flame)" data-anim="up" data-cursor="Go"><span class="qtile__ico"><i data-lucide="bike"></i></span><div><small>Free · 20 min</small><h3>Book test ride</h3></div></a>
      <a class="qtile" href="{{ route('site.models') }}" style="--qc:var(--violet);--d:.06s" data-anim="up" data-cursor="Go"><span class="qtile__ico"><i data-lucide="git-compare-arrows"></i></span><div><small>Side by side</small><h3>Compare models</h3></div></a>
      <a class="qtile" href="{{ route('site.warranty-registration') }}" style="--qc:var(--blue);--d:.12s" data-anim="up" data-cursor="Go"><span class="qtile__ico"><i data-lucide="shield-check"></i></span><div><small>Takes 2 min</small><h3>Register warranty</h3></div></a>
      <a class="qtile" href="#contact" style="--qc:var(--magenta);--d:.18s" data-anim="up" data-cursor="Go"><span class="qtile__ico"><i data-lucide="headset"></i></span><div><small>Mon–Sat</small><h3>Get support</h3></div></a>
      <a class="qtile" href="{{ route('site.become-a-dealer') }}" style="--qc:var(--orange);--d:.24s" data-anim="up" data-cursor="Go"><span class="qtile__ico"><i data-lucide="store"></i></span><div><small>Grow with us</small><h3>Become a dealer</h3></div></a>
    </div>
  </div>
</section>

<!-- ══════════ NEWSROOM ══════════ -->
<section class="news" id="news">
  <div class="wrap">
    <div class="fillt" data-fill>Newsroom</div>
    <div class="head" style="margin-top:26px">
      <div class="kicker scr"><b>17</b> EV news &amp; local updates</div>
      <a class="btn btn--line mag" href="{{ route('site.news') }}">All news <i data-lucide="arrow-right"></i></a>
    </div>
    <!-- Live newsroom (#home-data news, latest 4); the news array below is the standalone fallback. -->
    <div class="bento" id="bento"></div>
  </div>
</section>

<!-- ══════════ JOURNAL (blog) ══════════ -->
<section class="blog" id="journal">
  <div class="wrap">
    <div class="fillt" data-fill>Journal</div>
    <div class="head" style="margin-top:26px;margin-bottom:0">
      <div class="kicker scr"><b>18</b> Guides &amp; stories</div>
      <div class="chips" id="chips"></div>
    </div>
    <ul class="blist" id="blist"></ul>
    <div style="margin-top:34px"><a class="btn btn--ink mag" href="{{ route('site.blog') }}">Read the journal <i data-lucide="arrow-right"></i></a></div>
  </div>
</section>

<!-- ══════════ FAQ ══════════ -->
<section class="faq" id="faq">
  <div class="wrap faq__grid">
    <div>
      <div class="kicker scr"><b>19</b> Questions</div>
      <h2 class="h2" style="margin-top:14px" data-anim="left">Asked <span class="it">often.</span></h2>
    </div>
    <div id="faqList"></div>
  </div>
</section>

<!-- ══════════ CTA ══════════ -->
<section class="cta" id="ride">
  <div class="wrap">
    <div class="cta__box" data-anim="iris">
      <div><div class="kicker" style="color:#ffffffcc;margin-bottom:18px"><b style="color:#fff">20</b> Get in touch</div>
      <h2>Ride it to<br><span class="type" id="type">work</span></h2></div>
      <form class="form" id="rideForm">
        <input required placeholder="Your name" autocomplete="name">
        <input required type="tel" inputmode="numeric" placeholder="Mobile number" autocomplete="tel">
        <div class="frow"><input required placeholder="City" autocomplete="address-level2"><input required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="PIN code" autocomplete="postal-code"></div>
        <select required id="rideModel"><option value="">Model you'd like to try</option><option>Matic S1</option><option>Matic Pro</option><option>Matic Eco</option><option>Matic City</option><option>Matic Lite</option><option>Matic X</option></select>
        <div class="int" role="radiogroup" aria-label="Interested in">
          <label><input type="radio" name="int" checked><span>Test ride</span></label>
          <label><input type="radio" name="int"><span>Price / EMI</span></label>
          <label><input type="radio" name="int"><span>Buy</span></label>
          <label><input type="radio" name="int"><span>Dealership</span></label>
        </div>
        <label class="cb"><input type="checkbox" checked> Call me back within one working day</label>
        <button class="btn btn--ink" type="submit">Book my free test ride <i data-lucide="arrow-right"></i></button>
        <small>No spam. A dealer calls you within one working day.</small>
      </form>
    </div>
  </div>
</section>

<!-- ══════════ FINAL CTA — scroll-scrubbed zoom ══════════ -->
<section class="fin" id="final">
  <div class="fin__pin">
    <div class="fin__img"><img src="{{ site_image('feature-scooters-rider.webp') }}" alt="" loading="lazy"></div>
    <div class="fin__txt wrap">
      <div class="kicker"><b>●</b> Free · 20 minutes · no obligation</div>
      <h2 class="fin__h"><span class="ln"><span>Try one</span></span><span class="ln"><span><span class="it">out</span> today.</span></span></h2>
      <div class="fin__cta">
        <a class="btn btn--flame mag" href="#ride">Book a free test ride <i data-lucide="arrow-right"></i></a>
        <a class="btn fin__line mag" href="{{ route('site.showroom') }}">Find a dealer</a>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ FOOTER ══════════ -->
<!-- SITE:FOOT -->
@include('site.partials.footer', ['page' => 'index'])
<!-- /SITE:FOOT -->

<!-- ══════════ FLOATING ACTION DOCK ══════════ -->
<!-- SITE:DOCK -->
@include('site.partials.dock', ['page' => 'index'])
<!-- /SITE:DOCK -->

@include('site.partials.api', ['page' => 'index'])
<script id="home-data" type="application/json">@json($homeData ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
<script src="{{ asset_v('scripts/chrome.js') }}"></script>
<script>
const $=s=>document.querySelector(s), $$=s=>[...document.querySelectorAll(s)];
const reduce=matchMedia('(prefers-reduced-motion:reduce)').matches;
const fine=matchMedia('(hover:hover) and (pointer:fine)').matches;
const clamp=(v,a=0,b=1)=>Math.min(Math.max(v,a),b);
const root=document.documentElement;

/* ───────── DATA (prototype content — confirm before launch) ───────── */
const models=[
 {n:'Matic S1',c:'#7b2ff7',r:4.8,rv:212,spd:55,tag:'Bestseller',img:'dynamo-hero',pos:'50% 48%',sw:['#7b2ff7','#12a5e0','#f0532b'],v:{gr:['₹61,062',110],li:['₹72,679',120]}},
 {n:'Matic Pro',c:'#3a1a6b',r:4.9,rv:388,spd:65,tag:'Top range',img:'dynamo-hero-night',pos:'50% 48%',sw:['#3a1a6b','#f7941d','#a41fbf'],v:{gr:null,li:['₹79,400',200]}},
 {n:'Matic Eco',c:'#f0532b',r:4.7,rv:156,spd:50,tag:'Value',img:'dynamo-hero',pos:'50% 48%',sw:['#f0532b','#efeaf8','#12a5e0'],v:{gr:['₹54,900',100],li:['₹66,300',110]}},
 {n:'Matic City',c:'#a41fbf',r:4.6,rv:94,spd:45,tag:'Commuter',img:'dynamo-hero-night',pos:'50% 48%',sw:['#a41fbf','#3a1a6b','#7b2ff7'],v:{gr:['₹49,750',90],li:['₹58,900',95]}},
 {n:'Matic Lite',c:'#f7941d',r:4.5,rv:61,spd:25,tag:'No licence',img:'dynamo-hero',pos:'50% 48%',sw:['#f7941d','#efeaf8','#f0532b'],v:{gr:['₹42,400',80],li:['₹51,100',85]}},
 {n:'Matic X',c:'#12a5e0',r:5.0,rv:28,spd:70,tag:'Flagship',img:'storm',pos:'50% 50%',sw:['#efeaf8','#3a1a6b','#12a5e0'],v:{gr:null,li:['₹1,04,900',180]}}];
const CHG={gr:'6–8h',li:'4–5h'};
const CATS={'Matic S1':['City smart','Family'],'Matic Pro':['Everyday','Family'],'Matic Eco':['Everyday'],'Matic City':['City smart'],'Matic Lite':['No licence'],'Matic X':['High-speed']};
/* EMI is indicative: ex-showroom +10%, over 24 months */
const emi=p=>'₹'+(Math.round(+p.replace(/\D/g,'')*1.1/24/10)*10).toLocaleString('en-IN');
const priceHTML=(v,only)=>`${v[0]}<small>${only?'Li‑ion · ':''}ex-showroom · EMI ${emi(v[0])}/mo</small>`;

const roads=[
 {k:'Design',t:'Bold by design',d:'Meet a striking road presence with modern styling and a distinctive look.',v:'Storm',u:'Dynamo Storm',tags:['Modern styling','Distinctive look','Dynamo Storm']},
 {k:'Comfort',t:'Comfort in every ride',d:'A thoughtfully styled scooter for everyday travel around your city.',v:'Lima',u:'Dynamo Lima',tags:['Everyday travel','City rides','Dynamo Lima']},
 {k:'Lineup',t:'More ways to go electric',d:'Explore a growing range of electric scooters designed around different riding preferences.',v:'17',u:'Dynamo models',tags:['Growing range','Every kind of rider','Dynamo lineup']}];

const packFaces={front:['Front · cell label','72V / 45Ah lithium-ion. One pack powers every highway-speed model, from Storm to Thunder.'],
 right:['Right · cooling fins','Aluminium ribs draw heat out of the cells on long summer climbs.'],
 back:['Back · spec plate','Serial, chemistry and charge rating. These are the numbers your dealer scans at service.'],
 left:['Left · BMS window','The battery-management system balances 20 cell groups and cuts power before anything overheats.']};

const stdF=[
 ['clock','Digital time display','Clock, trip and range on a sunlight-readable cluster.'],
 ['bluetooth','Bluetooth','Pair your phone for calls and music alerts.'],
 ['octagon-x','Side-stand cut-off','The motor won\'t engage with the stand down.'],
 ['shield-check','Up to 5-yr warranty','Motor, controller and battery, covered.'],
 ['usb','USB charging port','Top up your phone on the way.'],
 ['lightbulb','All-LED lighting','Headlamp, tail-lamp and indicators.'],
 ['refresh-ccw','Regenerative braking','Puts a little charge back at every stop.'],
 ['bell-ring','Anti-theft alarm','Remote lock with a motion-triggered siren.']];

const cmpCols=['Hazra','Typical EV','Petrol scooter'];
const cmpIcons=['indian-rupee','shield-check','battery-charging','plug-zap','id-card','store','volume-x','leaf'];
const cmpRows=[
 ['Running cost / km','₹0.24','₹0.30','₹2.30'],
 ['Warranty','Up to 5 yrs','3 yrs','2 yrs'],
 ['Battery choice','Li‑ion or graphene','Li‑ion only','—'],
 ['Charges from a wall socket',1,1,0],
 ['Licence‑free model',1,0,0],
 ['Service network','400+ dealers','Metro‑first','Everywhere'],
 ['Silent at the lights',1,1,0],
 ['Tailpipe emissions','Zero','Zero','~2.3 kg CO₂ / L']];

const seals=[
 {c:'ARAI',s:'type approved',ring:'Homologated · tested · road legal · ',h:'ARAI type approval',p:'Every highway-speed model is tested and certified before it reaches a showroom.',r:-6},
 {c:'ISO',s:'9001 : 2015',ring:'Quality managed · audited plant · ',h:'ISO-certified assembly',p:'Audited processes on the Sahibabad line, from frame weld to final check.',r:5},
 {c:'5 YR',s:'warranty',ring:'Motor · controller · battery · ',h:'Up to five years of cover',p:'Free warranty on the big three components, with paid extensions.',r:-3},
 {c:'26K+',s:'riders',ring:'Eighteen states · and counting · ',h:'Riders, not renders',p:'Twenty-six thousand scooters delivered, and still on the road.',r:7}];

const highlights=[
 {t:'100% electric',d:'No petrol, no oil changes, no exhaust. Just a Dynamo motor that is silent at the lights and strong off them.',big:'0',u:'LITRES / YR',bg:'#15110e',fg:'#f3efe7',img:'dynamo-storm',pos:'50% 55%'},
 {t:'Real‑world range',d:'Up to 180 km on a single charge — measured on real roads, with the headlamp on and a pillion aboard.',big:'180',u:'KM',bg:'#f0532b',fg:'#fff',img:'dynamo-lima-cream',pos:'32% 62%'},
 {t:'Low running cost',d:'Charge at home and a kilometre costs paise, not rupees. Your monthly fuel bill turns into a rounding error.',big:'₹0.24',u:'/ KM',bg:'#2f5a4e',fg:'#fff',img:'dynamo-lima-mint',pos:'50% 55%',ar:'1000/1245'},
 {t:'Fast charging',d:'Li‑ion packs fill in 4–5 hours from an ordinary wall socket. Plug in at dinner, ride by breakfast.',big:'4–5',u:'HOURS',bg:'#e9e3d7',fg:'#15110e',img:'batt-li',pos:'50% 50%',ar:'434/440'},
 {t:'Service you can reach',d:'Dynamo\'s West Bengal main dealer hub in Bardhaman — sales, test rides, service and genuine parts, all in‑house.',big:'360°',u:'IN‑HOUSE',bg:'#12a5e0',fg:'#fff',img:'dynamo-hero',pos:'50% 48%'}];

const reviews=[
 ['Rohit S.','Ghaziabad','Matic Pro',5,'Three months, 3,800 km. Office and back on one charge with range to spare. Service at the dealer was quick too.','2 weeks ago'],
 ['Priya M.','Lucknow','Matic S1',5,'So quiet I hear birds on my morning ride. My petrol bill went from ₹2,500 to basically nothing.','1 month ago'],
 ['Arjun K.','Jaipur','Matic Eco',4,'Good value. Graphene battery is heavy but has been totally reliable through a 45° summer.','3 weeks ago'],
 ['Sneha D.','Kolkata','Matic City',5,'Test ride was booked in 10 minutes and the dealer explained everything about charging. Very happy.','5 days ago'],
 ['Imran A.','Delhi','Matic X',5,'Fit and finish feel premium. Projector headlamp is brilliant on unlit roads.','1 week ago'],
 ['Kavita R.','Patna','Matic Lite',4,'Perfect for my daughter for college. No licence needed and easy to handle.','2 months ago'],
 ['Vikram P.','Indore','Matic Pro',5,'Hydraulic suspension handles our potholes better than my old petrol scooter.','1 month ago'],
 ['Ananya B.','Bhopal','Matic S1',5,'Got the violet colour. Everyone asks about it at the parking!','4 days ago']];

const news=[
 {d:'Nov 2026',k:'Launch',t:'NJA ~ 7 arrives with a 72V platform',p:'Our quickest scooter yet, with a new controller and projector lighting.',img:'storm',pos:'50% 50%',tint:'#7b2ff7',href:'nja-7.html'},
 {d:'Oct 2026',k:'Network',t:'400 dealerships and counting',p:'New showrooms across Bihar, Odisha and Madhya Pradesh this quarter.',img:'dynamo-hero',pos:'50% 48%',tint:'#f0532b',href:'news-single.html'},
 {d:'Sep 2026',k:'Battery',t:'A second life for old packs',p:'Trade in a used battery and get credit toward a new Li‑ion pack.',img:'dynamo-hero-night',pos:'50% 48%',tint:'#12a5e0',href:'news-single.html'},
 {d:'Aug 2026',k:'Community',t:'Reels contest winners announced',p:'Fifty riders, fifty cities — the best rides of the monsoon.',img:'dynamo-hero',pos:'50% 48%',tint:'#a41fbf',href:'contest.html'}];

const posts=[
 {c:'Battery',t:'How to make your EV battery last five years or more',d:'Nov 18, 2026',r:6,img:'dynamo-hero-night'},
 {c:'Ownership',t:'Graphene vs lithium‑ion: which pack is right for your commute?',d:'Nov 04, 2026',r:8,img:'dynamo-hero'},
 {c:'Battery',t:'Charging at home: wiring, safety and what it really costs',d:'Oct 22, 2026',r:5,img:'storm'},
 {c:'Ownership',t:'Licence‑free scooters: what the rules actually say',d:'Oct 09, 2026',r:4,img:'dynamo-hero'},
 {c:'Stories',t:'1,000 km in a week: a Kolkata delivery rider\'s log',d:'Sep 28, 2026',r:7,img:'dynamo-hero-night'},
 {c:'EV Future',t:'Why India\'s two‑wheelers will go electric first',d:'Sep 12, 2026',r:9,img:'storm'},
 {c:'Stories',t:'Five monsoon riding tips from our service team',d:'Aug 30, 2026',r:5,img:'dynamo-hero'}];

const faqs=[
 ['Which scooter suits daily city commuting?','Matic S1 and Matic Pro are the steady city picks. The right one comes down to daily distance, where you charge, rider load and how much comfort you want on broken roads.'],
 ['Can I charge at home?','Yes. Every Hazra charges from a normal 5A/15A wall socket. Li-ion packs take 4–5 hours, lead-graphene 6–8 hours.'],
 ['Do I need a licence or registration?','Low-speed models like Matic Lite (25 km/h) need no licence or registration. Higher-speed models need both — your dealer handles the RTO paperwork.'],
 ['What does the warranty cover?','Motor, controller and battery are covered under the free warranty, with paid extensions up to five years. Register in the app or online after delivery.'],
 ['Is finance available?','Yes. Most dealers offer EMI through partner banks and NBFCs, with low down-payment options.'],
 ['How do I become a dealer?','Fill in the dealership enquiry. Our team calls within a week to talk through investment, space and territory.']];

/* hotspot x/y are % of the photo as cropped at object-position 60% 70% */
const spots=[
 {x:60,y:24,k:'Lighting',t:'Projector LED headlamp',d:'A sharp, wide beam with a clean cut-off, so you see the pothole before you feel it.',v:'LED',u:'ALL-ROUND'},
 {x:57,y:78,k:'Braking',t:'Front disc brake',d:'Confident, progressive stopping in the wet — paired with a combi-brake on the rear.',v:'220',u:'MM DISC'},
 {x:82,y:32,k:'Comfort',t:'Long, cushioned seat',d:'Room for two adults and a helmet-sized boot underneath.',v:'24',u:'L BOOT'},
 {x:87,y:74,k:'Drive',t:'Rear hub motor',d:'Direct drive with no chain to oil and almost nothing to wear out.',v:'85',u:'% EFFICIENT'}];

/* ───────── SMOOTH SCROLL ───────── */
let lenis=null;
function startLenis(){
  if(lenis||reduce||typeof Lenis==='undefined')return;
  lenis=window.lenis=new Lenis({lerp:.1,smoothWheel:true});
  (function raf(t){lenis.raf(t);requestAnimationFrame(raf)})(performance.now());
}
document.addEventListener('click',e=>{const a=e.target.closest('a[href^="#"]');if(!a||a.getAttribute('href').length<2)return;
  const t=document.querySelector(a.getAttribute('href'));if(!t)return;e.preventDefault();
  lenis?lenis.scrollTo(t,{offset:-10}):t.scrollIntoView({behavior:'smooth'})});

/* ───────── INTRO ───────── */
const intro=$('#intro');
function ready(){root.classList.remove('intro-on');root.classList.add('ready');if(intro)intro.remove();startLenis()}
(function(){
  let seen=false;try{seen=sessionStorage.getItem('hz-intro')}catch(e){}
  if(reduce||seen||!intro){ready();return}
  try{sessionStorage.setItem('hz-intro','1')}catch(e){}
  $('#introWord').innerHTML=[...'HAZRA'].map((c,i)=>`<span style="--i:${i}">${c}</span>`).join('');
  const sc=['#7b2ff7','#f0532b','#f7941d','#12a5e0','#a41fbf'];
  $('#streaks').innerHTML=Array.from({length:18},(_,i)=>`<i style="top:${(i*53)%100}%;width:${15+(i*37)%35}vw;--c:${sc[i%5]};--t:${.9+(i%5)*.3}s;--dl:${-(i*.23)}s"></i>`).join('');
  const bar=$('#introBar'),pct=$('#introPct'),T=2300,t0=performance.now();let done=false;
  function finish(){if(done)return;done=true;intro.classList.add('full');pct.textContent='100';bar.style.strokeDashoffset=0;
    setTimeout(()=>{intro.classList.add('out');root.classList.add('ready')},350);setTimeout(ready,1500)}
  (function tick(now){if(done)return;const p=clamp((now-t0)/T),e=1-Math.pow(1-p,3);
    pct.textContent=String(Math.round(e*100)).padStart(3,'0');bar.style.strokeDashoffset=440*(1-e);
    p<1?requestAnimationFrame(tick):finish()})(t0);
  intro.addEventListener('click',finish);
})();

/* ───────── text splitting ───────── */
let ci=0;$$('[data-split]').forEach(el=>{el.innerHTML=[...el.textContent].map(c=>`<span class="ch" style="--i:${ci++}">${c===' '?'&nbsp;':c}</span>`).join('')});
$('#mark').innerHTML=[...$('#mark').textContent].map(c=>`<span>${c}</span>`).join('');
$$('[data-odo]').forEach(el=>{const sub=el.querySelector('sub');const val=el.dataset.odo;
  if(/^\d+$/.test(val)){el.innerHTML=val.split('').map((d,i)=>`<span class="odo__col" data-v="${d}" style="--d:${i*.12}s">${Array.from({length:10},(_,n)=>`<span>${n}</span>`).join('')}</span>`).join('');}
  else{el.classList.add('odo--txt');el.innerHTML=`<span class="odo__txt">${val}</span>`;}
  el.appendChild(sub)});
const mani=$('#mani');
mani.innerHTML=mani.textContent.split(/\s+/).map(w=>{const em=w.startsWith('*');return `<span class="w${em?' em':''}">${w.replace(/\*/g,'')}</span>`}).join(' ');
const words=$$('#mani .w');

/* scramble-decode the kicker text when it enters */
const GLYPH='ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789#%&';
function scramble(el){const node=[...el.childNodes].find(n=>n.nodeType===3&&n.textContent.trim());if(!node||reduce)return;
  const final=node.textContent;let f=0;const total=final.length+10;
  (function step(){node.textContent=final.split('').map((c,i)=>c===' '?' ':i<f-10?c:(i<f?GLYPH[Math.random()*GLYPH.length|0]:c)).join('');
    if(++f<=total)setTimeout(step,28);else node.textContent=final})()}

/* ───────── COLLECTION ───────── */
const homeData=(()=>{try{return JSON.parse(document.getElementById('home-data').textContent)}catch(e){return null}})();
const family=(homeData&&homeData.family)||models.slice(0,6).map(m=>({id:m.n,n:m.n,c:m.c,tag:m.tag,cat:(CATS[m.n]||[])[0]||'',img:`assets/${m.img}.webp`,pos:m.pos,km:(m.v.li||m.v.gr)[1],chg:'4–5 hrs',warr:'Up to 5 yr',sw:m.sw}));
$('#collTrack').innerHTML=family.map(m=>`
 <article class="pcard" style="--c:${m.c}" data-cursor="View">
  <div class="pcard__media"><img src="${m.img}" alt="${m.n}" loading="lazy" style="object-position:${m.pos||'50% 50%'}">
    <div class="cut cut--tl"><span class="tag">${m.tag}</span></div></div>
  <h3>${m.n}</h3>
  <div class="pcard__specs"><div>${m.km||'—'}<small>km range</small></div><div>${m.chg||'4–5 hrs'}<small>charge</small></div><div>${m.warr||'—'}<small>warranty</small></div></div>
  <div class="pcard__row"><div class="pcard__price">${m.p?`From ₹${(+m.p).toLocaleString('en-IN')}<small>Ex-showroom</small>`:'Price on request<small>Contact your dealer</small>'}</div>
   <div class="sw">${(m.sw||[]).map((s,k)=>{const a=Array.isArray(s),im=a?s[2]||'':'';return `<button class="${(im?im===m.img:!k)?'on':''}" style="--c:${a?s[0]:s}" data-img="${im}" title="${a?s[1]||'':''}" aria-label="${a&&s[1]?s[1]:'Colour '+(k+1)}"></button>`}).join('')}</div></div>
  <div class="pcard__foot"><a class="btn btn--ink" style="padding:14px 20px" href="#ride">Test ride</a></div>
  <div class="cut cut--br" style="--r:20px"><a class="rbtn" href="{{ route('site.models') }}" aria-label="Explore ${m.n}"><i data-lucide="arrow-up-right"></i></a></div>
 </article>`).join('');
$('#collTrack').addEventListener('click',e=>{const b=e.target.closest('.sw button');if(!b)return;
  b.parentElement.querySelectorAll('button').forEach(x=>x.classList.remove('on'));b.classList.add('on');
  const card=b.closest('.pcard');card.style.setProperty('--c',b.style.getPropertyValue('--c'));
  const im=b.dataset.img,ph=card.querySelector('.pcard__media img');if(!im||!ph||ph.getAttribute('src')===im)return;
  const pre=new Image();pre.onload=pre.onerror=()=>{ph.src=im;ph.alt=`${card.querySelector('h3').textContent} in ${b.title||'this colour'}`};pre.src=im});
function segMove(){const on=$('#chem .on');if(!on)return;const ind=$('#chem i');ind.style.width=on.offsetWidth+'px';ind.style.transform=`translateX(${on.offsetLeft}px)`}

/* ───────── HIGHLIGHTS stack ───────── */
$('#stack').innerHTML=highlights.map((h,i)=>`
 <article class="scard" style="--i:${i};--sbg:${h.bg};--sfg:${h.fg}">
  <div class="scard__txt"><div><h3>${h.t}</h3><p style="margin-top:16px">${h.d}</p></div>
   <div class="scard__big">${h.big}<small>${h.u}</small></div></div>
  <div class="scard__img${h.ar?' scard__img--fit':''}" style="${h.ar?`--ar:${h.ar};--src:url({{ asset('assets/${h.img}.webp') }})`:''}"><img src="{{ asset('assets/${h.img}.webp') }}" alt="" loading="lazy" style="object-position:${h.pos}">
   <div class="cut cut--tl"><span class="scard__no">0${i+1}</span></div></div>
 </article>`).join('');
const scards=$$('.scard');

/* ───────── FINDER ───────── */
const quiz=[
 {q:'How far do you ride on a typical day?',o:[['map-pin','Under 20 km','Errands, college, the market'],['route','20–50 km','Office and back'],['milestone','50 km +','Deliveries, long commutes']]},
 {q:'Who will ride it most?',o:[['user','Just me','Light load, quick trips'],['users','Me and a pillion','Two adults, most days'],['graduation-cap','A student','New rider, under 18']]},
 {q:'What matters most?',o:[['wallet','Lowest price','Keep the upfront cost down'],['battery-full','Most range','Charge as rarely as possible'],['sparkles','Premium feel','Finish, lights, ride quality']]}];
let ans=[],qi=0;
function pick(){const [km,who,pri]=ans;
  if(who===2)return 4; if(km===2||pri===1)return 1; if(pri===2)return 5; if(pri===0)return km===0?3:2; return 0}
/* live catalogue (#home-data): no prices or top speeds, so the match is picked by use, range and tier */
function pickLive(){const [km,who,pri]=ans,L=homeData.models||[],F=homeData.family||L,cat=c=>L.find(m=>m.cat===c);
  if(who===2)return cat('Entry Level')||cat('12″ Entry')||L[L.length-1];
  if(km===2||pri===1)return [...F].sort((a,b)=>(b.km||0)-(a.km||0))[0];
  if(pri===2)return who===0?(F[1]||F[0]):F[0];
  if(pri===0)return cat('Premium Entry')||cat('12″ Entry')||F[F.length-1];
  return F[2]||F[0]}
if(homeData&&homeData.models&&homeData.models.length)$('#rideModel').innerHTML='<option value="">Model you\'d like to try</option>'+homeData.models.map(m=>`<option>${m.n}</option>`).join('');
function renderQuiz(){
  $$('#fsteps i').forEach((s,i)=>s.classList.toggle('on',i<=qi));
  let html=quiz.map((q,i)=>`<div class="q ${i<qi?'past':i>qi?'next':''}"><h3>${q.q}</h3>
    ${q.o.map((o,k)=>`<button class="opt" data-q="${i}" data-k="${k}"><span><i data-lucide="${o[0]}"></i></span><div>${o[1]}<small>${o[2]}</small></div></button>`).join('')}
    ${i?'<button class="back" data-back><i data-lucide="arrow-left"></i>Back</button>':''}</div>`).join('');
  if(qi===3&&homeData&&homeData.models&&homeData.models.length){const m=pickLive();html+=`<div class="q"><div class="res">
     ${m.img?`<img src="${m.img}" alt="${m.n}" style="object-fit:contain;padding:6%;background:var(--paper-2)">`:''}
     <div><div class="kicker"><b>●</b> Your match</div><h4 style="margin:12px 0">${m.n}</h4>
     <p style="color:var(--ink-2)">${[m.km&&`Up to ${m.km} km range`,m.chg&&`${m.chg} charge`,m.warr&&`${m.warr} warranty`].filter(Boolean).join(' · ')} · ${m.p?`From ₹${(+m.p).toLocaleString('en-IN')}`:'Price on request'}</p>
     <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-top:18px"><a class="btn btn--flame" href="#ride" data-model="${m.n}">Test ride it <i data-lucide="arrow-right"></i></a>
     <a class="back" style="margin:0" href="ev-details.html?model=${m.id}">Full specs</a>
     <button class="back" style="margin:0" data-restart><i data-lucide="rotate-ccw"></i>Start over</button></div></div></div></div>`}
  else if(qi===3){const m=models[pick()],v=m.v.li;html+=`<div class="q"><div class="res">
     <img src="{{ asset('assets/${m.img}.webp') }}" alt="${m.n}" style="object-position:${m.pos}">
     <div><div class="kicker"><b>●</b> Your match</div><h4 style="margin:12px 0">${m.n}</h4>
     <p style="color:var(--ink-2)">${v[1]} km range · ${m.spd} km/h · from ${(m.v.gr||v)[0]}</p>
     <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-top:18px"><a class="btn btn--flame" href="#ride" data-model="${m.n}">Test ride it <i data-lucide="arrow-right"></i></a>
     <button class="back" style="margin:0" data-restart><i data-lucide="rotate-ccw"></i>Start over</button></div></div></div></div>`}
  $('#fstage').innerHTML=html;lucide.createIcons();
}
$('#fstage').addEventListener('click',e=>{const o=e.target.closest('.opt');
  if(o){ans[+o.dataset.q]=+o.dataset.k;qi=+o.dataset.q+1;renderQuiz();return}
  if(e.target.closest('[data-back]')){qi=Math.max(qi-1,0);renderQuiz();return}
  if(e.target.closest('[data-restart]')){ans=[];qi=0;renderQuiz();return}
  const m=e.target.closest('[data-model]');if(m)$('#rideModel').value=m.dataset.model});
renderQuiz();

/* ───────── UP CLOSE ───────── */
let si=0,sTimer;
$('#cimg').insertAdjacentHTML('beforeend',spots.map((s,i)=>`<button class="hot" style="left:${s.x}%;top:${s.y}%" data-i="${i}" aria-label="${s.t}">0${i+1}</button>`).join(''));
$('#cnav').innerHTML=spots.map((_,i)=>`<button data-i="${i}" aria-label="Detail ${i+1}"></button>`).join('');
function showSpot(i){si=i;const s=spots[i],b=$('#cbody');b.classList.add('swap');
  $$('.hot').forEach((h,k)=>h.classList.toggle('on',k===i));
  $$('#cnav button').forEach((h,k)=>{h.classList.remove('on');void h.offsetWidth;h.classList.toggle('on',k===i)});
  setTimeout(()=>{b.innerHTML=`<div class="kicker"><b>0${i+1}</b> ${s.k}</div><h3>${s.t}</h3><p>${s.d}</p><div class="close__val">${s.v}<small>${s.u}</small></div>`;b.classList.remove('swap')},300);
  clearTimeout(sTimer);if(!reduce)sTimer=setTimeout(()=>showSpot((si+1)%spots.length),5000)}
$('#upclose').addEventListener('click',e=>{const h=e.target.closest('[data-i]');if(h)showSpot(+h.dataset.i)});
showSpot(0);

/* ───────── REVIEWS ───────── */
const avc=['#7b2ff7','#f0532b','#12a5e0','#a41fbf','#f7941d','#3a1a6b'];
const rc=r=>`<article class="rcard"><div class="rcard__top"><span class="av" style="--c:${avc[r[0].length%6]}">${r[0][0]}</span><div><b>${r[0]}</b><small>${r[1]} · Local Guide</small></div><span class="stars">${'★'.repeat(r[3])}${'☆'.repeat(5-r[3])}</span></div><p>“${r[4]}”</p><div class="rcard__meta"><span>Rode: ${r[2]}</span><span>${r[5]}</span></div></article>`;
const row=a=>a.map(rc).join('');
$('#rmarq').innerHTML=`<div class="rrow">${row(reviews.slice(0,4)).repeat(2)}</div><div class="rrow rrow--rev">${row(reviews.slice(4)).repeat(2)}</div>`;

/* ───────── NEWS ───────── */
$('#bento').innerHTML=((homeData&&homeData.news&&homeData.news.length)?homeData.news:news).map((n,i)=>`
 <a class="ncard" href="${n.href}" style="--pos:${n.pos};--tint:${n.tint};--d:${i*.08}s" data-anim="${['rise','clip','up','up'][i]}" data-cursor="Read">
  <div class="ncard__img"><img src="${n.src||`{{ asset('assets/${n.img}.webp') }}`}" alt="" loading="lazy" data-par></div>
  <div class="cut cut--tl"><span class="tag">${n.k}</span></div>
  <div class="date">${n.d}</div><h3>${n.t}</h3><p>${n.p}</p>
  <div class="cut cut--br"><span class="rbtn"><i data-lucide="arrow-up-right"></i></span></div>
 </a>`).join('');

/* ───────── JOURNAL ───────── */
const cats=['All',...new Set(posts.map(p=>p.c))];
$('#chips').innerHTML=cats.map((c,i)=>`<button class="chip ${i?'':'on'}" data-c="${c}">${c}</button>`).join('');
$('#blist').innerHTML=posts.map(p=>`<li class="brow" data-c="${p.c}" data-img="assets/${p.img}.webp">
  <img class="thumb" src="{{ asset('assets/${p.img}.webp') }}" alt="" loading="lazy">
  <time>${p.d}</time><span class="cat">${p.c}</span><a href="{{ route('site.blog-single') }}"><h3>${p.t}</h3></a><span class="rt">${p.r} min read</span>
  <a class="arr" href="{{ route('site.blog-single') }}" aria-label="Read: ${p.t}"><i data-lucide="arrow-up-right"></i></a></li>`).join('');
$('#chips').addEventListener('click',e=>{const b=e.target.closest('.chip');if(!b)return;
  $$('#chips .chip').forEach(x=>x.classList.toggle('on',x===b));
  let k=0;$$('.brow').forEach(r=>{const show=b.dataset.c==='All'||r.dataset.c===b.dataset.c;r.classList.toggle('hide',!show);
    if(show){r.classList.add('enter');setTimeout(()=>r.classList.remove('enter'),30+k++*70)}})});
const bf=$('#bfloat'),bfi=$('#bfloatImg');
$('#blist').addEventListener('mouseover',e=>{const r=e.target.closest('.brow');if(!r)return;if(!bfi.src.endsWith(r.dataset.img))bfi.src=r.dataset.img;bf.classList.add('on')});
$('#blist').addEventListener('mouseleave',()=>bf.classList.remove('on'));

/* ───────── FAQ ───────── */
$('#faqList').innerHTML=faqs.map(([q,a],i)=>`<div class="faq__item" data-anim="up" style="--d:${i*.06}s"><button class="faq__q" aria-expanded="${i===0}"><span>${q}</span><i></i></button><div class="faq__a"><div><p>${a}</p></div></div></div>`).join('');
$('#faqList').addEventListener('click',e=>{const b=e.target.closest('.faq__q');if(!b)return;
  const open=b.getAttribute('aria-expanded')==='true';$$('.faq__q').forEach(x=>x.setAttribute('aria-expanded','false'));b.setAttribute('aria-expanded',String(!open))});

$('#rideForm').addEventListener('submit',e=>{e.preventDefault();e.target.querySelector('button').innerHTML='Request sent ✓'});

/* ───────── ROADS — sticky frame, active step picks the photo ───────── */
$('#roadsSteps').innerHTML=roads.map((r,i)=>`<article class="rstep"><span class="rstep__n">0${i+1}</span>
  <div class="kicker"><b>●</b> ${r.k}</div><h3>${r.t}</h3><p>${r.d}</p>
  <ul>${r.tags.map(t=>`<li class="tag">${t}</li>`).join('')}</ul></article>`).join('');
const rsteps=$$('.rstep'),rimgs=$$('#roadsFrame img');let rOn=-1;
function showRoad(i){if(i===rOn)return;
  rimgs.forEach((im,k)=>{im.classList.toggle('was',k===rOn);im.classList.toggle('on',k===i)});
  rOn=i;rsteps.forEach((s,k)=>s.classList.toggle('on',k===i));
  $('#roadsTag').textContent=`0${i+1} / 0${roads.length} · ${roads[i].k}`;
  const rr=$('#roadsRead'),s=roads[i];rr.classList.add('swap');
  setTimeout(()=>{rr.innerHTML=`<span>${s.k}</span><b>${s.v}</b><span>${s.u}</span>`;rr.classList.remove('swap')},250)}
function roadsTick(){let best=0,bd=1e9;rsteps.forEach((s,i)=>{const r=s.getBoundingClientRect(),d=Math.abs(r.top+r.height/2-innerHeight*.5);if(d<bd){bd=d;best=i}});showRoad(best)}
showRoad(0);

/* ───────── PACK — drag to rotate, inertia, idle spin ───────── */
const box=$('#box'),stage=$('#packStage');
let prx=-14,pry=-32,pvx=0,pvy=0,pdrag=false,ppx=0,ppy=0,pidle=0,packVis=false,pFace='';
const pHint=()=>$('#packHint').classList.add('off');
stage.addEventListener('pointerdown',e=>{pdrag=true;ppx=e.clientX;ppy=e.clientY;pvx=pvy=0;stage.setPointerCapture(e.pointerId)});
stage.addEventListener('pointermove',e=>{if(!pdrag)return;pvx=(e.clientX-ppx)*.5;pvy=(e.clientY-ppy)*.35;ppx=e.clientX;ppy=e.clientY;
  pry+=pvx;prx=clamp(prx-pvy,-35,35);pHint()});
['pointerup','pointercancel'].forEach(t=>stage.addEventListener(t,()=>{pdrag=false;pidle=performance.now()}));
stage.addEventListener('keydown',e=>{const k={ArrowLeft:[0,-20],ArrowRight:[0,20],ArrowUp:[10,0],ArrowDown:[-10,0]}[e.key];if(!k)return;
  e.preventDefault();prx=clamp(prx+k[0],-35,35);pry+=k[1];pidle=performance.now();pHint()});
function packFrame(){
  const a=((pry%360)+360)%360,face=a<45||a>=315?'front':a<135?'left':a<225?'back':'right';
  box.style.transform=`rotateX(${prx}deg) rotateY(${pry}deg)`;
  if(face!==pFace){pFace=face;const [h,d]=packFaces[face];$('#packRead').innerHTML=`<b>${h}</b><p>${d}</p>`}}
(function packLoop(){if(packVis&&!pdrag){pry+=pvx;prx=clamp(prx-pvy,-35,35);pvx*=.94;pvy*=.88;
    if(!reduce&&Math.abs(pvx)<.05&&performance.now()-pidle>2500)pry+=.18}
  if(packVis||pdrag)packFrame();requestAnimationFrame(packLoop)})();
packFrame();
new IntersectionObserver(([e])=>{packVis=e.isIntersecting}).observe(stage);

/* ───────── SMART — instrument cluster states ───────── */
const MODES=[['ECO',45,'#12a5e0',168],['CITY',55,'#f7941d',142],['SPORT',70,'#f0532b',118]];
let spdNow=0,spdRaf,smI=0,smTimer,smSub,smHold=false,smVis=false;
function setSpd(t){cancelAnimationFrame(spdRaf);const s=spdNow,t0=performance.now();
  (function f(n){const p=reduce?1:clamp((n-t0)/700),e=1-Math.pow(1-p,3);spdNow=s+(t-s)*e;
    $('#dSpd').textContent=Math.round(spdNow);$('#dArc').style.setProperty('--off',252*(1-spdNow/80));if(p<1)spdRaf=requestAnimationFrame(f)})(t0)}
function dashState(o){$('#dash').style.setProperty('--mc',o.c);setSpd(o.s);
  $('#dBt').className='dash__ico'+(o.bt?' lit':'');$('#dApp').className='dash__ico'+(o.app?' lit':'');
  $('#dLock').className='dash__ico'+(o.alarm?' alarm':o.lock?' lit':'');
  const m=$('#dMsg');m.classList.remove('on');if(o.msg)setTimeout(()=>{m.textContent=o.msg;m.classList.add('on')},220);
  $$('#dMode i').forEach(x=>x.classList.toggle('on',x.textContent===o.mode));if(o.rng)$('#dRng').textContent=o.rng}
function setMode(k){const [n,s,c,r]=MODES[k];dashState({mode:n,s,c,rng:r,msg:`${n} mode · top ${s} km/h`})}
const smart=[
 {i:'gauge',t:'Three ride modes',d:'Eco stretches range, City balances, Sport opens up the full torque map.',run(){let k=0;setMode(0);smSub=setInterval(()=>{k=(k+1)%3;setMode(k)},1500)}},
 {i:'bluetooth',t:'Bluetooth cluster',d:'Calls and music alerts on the dash. Your phone stays in your pocket.',run(){dashState({mode:'CITY',s:32,c:'#7b2ff7',bt:1,rng:142,msg:'Incoming call · Priya M.'})}},
 {i:'siren',t:'Anti-theft alarm',d:'Motion sensor, remote lock and a loud siren if anyone tries their luck.',run(){dashState({mode:'',s:0,c:'#ff3b3b',alarm:1,msg:'Alarm armed · motion detected'})}},
 {i:'monitor-smartphone',t:'Digital display',d:'Speed, range, trip, battery and the time, readable at noon.',run(){dashState({mode:'CITY',s:48,c:'#f3efe7',rng:142,msg:'Auto-brightness · readable at noon'})}},
 {i:'smartphone',t:'Hazra app',d:'Track rides, find your scooter, book a service and register your warranty.',run(){dashState({mode:'ECO',s:0,c:'#a41fbf',app:1,lock:1,rng:168,msg:'Ride synced · 12.4 km · 0.36 kWh'})}}];
$('#sfeats').innerHTML=smart.map((f,i)=>`<button class="sfeat" role="tab" data-s="${i}"><span><i data-lucide="${f.i}"></i></span><b>${f.t}</b><small>${f.d}</small></button>`).join('');
function showSmart(i,user){clearInterval(smSub);clearTimeout(smTimer);smI=i;if(user)smHold=true;
  $$('.sfeat').forEach((b,k)=>{b.classList.remove('on');void b.offsetWidth;b.classList.toggle('on',k===i);b.classList.toggle('hold',smHold||reduce);b.setAttribute('aria-selected',k===i)});
  smart[i].run();if(!smHold&&smVis&&!reduce)smTimer=setTimeout(()=>showSmart((i+1)%smart.length),4500)}
$('#sfeats').addEventListener('click',e=>{const b=e.target.closest('.sfeat');if(b)showSmart(+b.dataset.s,true)});
$('#dClock').textContent=new Date().toTimeString().slice(0,5);
new IntersectionObserver(([e])=>{smVis=e.isIntersecting;if(smVis)showSmart(smI);else{clearTimeout(smTimer);clearInterval(smSub)}},{threshold:.3}).observe($('#smart'));
showSmart(0);

/* ───────── LINE-UP — FLIP-animated category filter ───────── */
const lineup=((homeData&&homeData.models)||models.map(m=>({n:m.n,c:m.c,cat:CATS[m.n]||[],img:`assets/${m.img}.webp`,km:(m.v.li||m.v.gr)[1],chg:'4–5 hrs',warr:'Up to 5 yr',load:'200 kg'})))
 .map(m=>({n:m.n,c:m.c,img:m.img,km:m.km,chg:m.chg||'4–5 hrs',warr:m.warr||'—',load:m.load||'—',cat:Array.isArray(m.cat)?m.cat:(m.cat?[m.cat]:[])}));
const lcats=['All',...new Set(lineup.flatMap(m=>m.cat))];
$('#lchips').innerHTML=lcats.map((c,i)=>`<button class="chip ${i?'':'on'}" data-c="${c}">${c}</button>`).join('');
$('#lrows').insertAdjacentHTML('beforeend',lineup.map((m,i)=>`
 <a class="lrow" href="{{ route('site.models') }}" style="--c:${m.c}" data-c="${m.cat.join('|')}" data-img="${m.img}">
  <span class="lrow__n">${String(i+1).padStart(2,'0')}</span>
  <span class="lrow__name"><i></i>${m.n}</span>
  <span class="lrow__cat">${m.cat.map(c=>`<span>${c}</span>`).join('')}</span>
  <span class="lbar"><i style="--w:${Math.min(m.km/200*100,100)}%;--d:${i*.08}s"></i>${m.km} km</span>
  <span class="lrow__v">${m.load}<small>max load</small></span>
  <span class="lrow__v">${m.chg}<small>charge</small></span>
  <span class="lrow__v">${m.warr}<small>warranty</small></span>
  <span class="arr"><i data-lucide="arrow-up-right"></i></span></a>`).join(''));
$('#lchips').addEventListener('click',e=>{const b=e.target.closest('.chip');if(!b||b.classList.contains('on'))return;
  $$('#lchips .chip').forEach(x=>x.classList.toggle('on',x===b));
  const rows=$$('.lrow'),first=new Map(rows.map(r=>[r,r.getBoundingClientRect()])),c=b.dataset.c,lr=$('#lrows');
  rows.forEach(r=>r.classList.toggle('hide',!(c==='All'||r.dataset.c.split('|').includes(c))));
  lr.classList.remove('in');void lr.offsetWidth;lr.classList.add('in');
  if(reduce)return;let k=0;
  rows.forEach(r=>{if(r.classList.contains('hide'))return;const a=first.get(r),z=r.getBoundingClientRect();
    if(!a.height)r.animate([{opacity:0,transform:'translateY(24px)'},{opacity:1,transform:'none'}],{duration:550,delay:k++*60,easing:'cubic-bezier(.2,.8,.2,1)',fill:'backwards'});
    else if(a.top!==z.top)r.animate([{transform:`translateY(${a.top-z.top}px)`},{transform:'none'}],{duration:650,easing:'cubic-bezier(.2,.8,.2,1)'})})});

/* ───────── STANDARD — icons draw themselves ───────── */
$('#stdGrid').innerHTML=stdF.map(([ic,t,d],i)=>`<div class="stile" style="--d:${i*.1}s"><span class="stile__n">0${i+1}</span><span class="stile__ico"><i data-lucide="${ic}"></i></span><h3>${t}</h3><p>${d}</p></div>`).join('');

/* ───────── WHY — comparison grid (cells placed explicitly so they sit over the highlight column) ───────── */
const cmpLast=cmpRows.length+1;
const cell=(v,r,c,cls='')=>{const body=v===1?'<span class="ok">✓</span>Yes':v===0?'<span class="no">✕</span>No':
    cls==='k'?`<span class="cmp__ic"><i data-lucide="${cmpIcons[r-2]}"></i></span>${v}`:(cls==='h'&&c===2)?`${v}<span class="cmp__best">Best value</span>`:v;
  return `<div class="cmp__c ${cls}${c===2?' us':''}" data-c="${c}"${c>1?` data-who="${cmpCols[c-2]}"`:''}${r===cmpLast?' data-last':''} style="grid-row:${r};grid-column:${c};--d:${(r-1)*.07+(c-1)*.05}s">${body}</div>`};
$('#cmp').innerHTML=`<div class="cmp__hl" style="grid-row:1 / span ${cmpRows.length+1}"></div>`
  +['',...cmpCols].map((h,c)=>cell(h,1,c+1,'h')).join('')
  +cmpRows.map((row,r)=>row.map((v,c)=>cell(v,r+2,c+1,c?'':'k')).join('')).join('');
/* phone: Hazra vs one rival at a time */
const cmpEl=$('#cmp'),vsBtns=$$('#cmpVs button'),vsInd=$('#cmpVs i');
function vsMove(){const on=$('#cmpVs .on');if(!on.offsetWidth)return;vsInd.style.width=on.offsetWidth+'px';vsInd.style.transform=`translateX(${on.offsetLeft}px)`}
function vsPick(b){if(b.classList.contains('on'))return;
  vsBtns.forEach(x=>{x.classList.toggle('on',x===b);x.setAttribute('aria-pressed',x===b)});
  cmpEl.dataset.vs=b.dataset.vs;cmpEl.classList.toggle('swap',false);void cmpEl.offsetWidth;cmpEl.classList.add('swap');vsMove()}
vsBtns.forEach(b=>b.addEventListener('click',()=>vsPick(b)));
const vsRO=new ResizeObserver(vsMove);vsRO.observe($('#cmpVs'));

/* ───────── PROOF — stamped seals ───────── */
$('#proofRow').innerHTML=seals.map((s,i)=>`<div class="seal">
  <div class="seal__disc" style="--d:${i*.35}s;--r:${s.r}deg">
   <svg class="seal__ring" viewBox="0 0 200 200" aria-hidden="true"><circle cx="100" cy="100" r="97" stroke-width="3"/><circle cx="100" cy="100" r="64" stroke-width="1.5"/>
    <text><textPath href="#sealp" textLength="498" lengthAdjust="spacing">${s.ring}</textPath></text></svg>
   <div class="seal__core">${s.c}<small>${s.s}</small></div></div>
  <h3>${s.h}</h3><p>${s.p}</p></div>`).join('');
const proofRow=$('#proofRow');
proofRow.addEventListener('animationend',e=>{if(e.animationName!=='stamp')return;proofRow.classList.remove('thud');void proofRow.offsetWidth;proofRow.classList.add('thud')});

/* ───────── FINAL CTA ───────── */
const fin=$('#final');
if(reduce){fin.style.setProperty('--p',1);fin.classList.add('on')}

/* row hover preview (line-up reuses the journal's floating image) */
$('#lrows').addEventListener('mouseover',e=>{const r=e.target.closest('.lrow');if(!r)return;if(!bfi.src.endsWith(r.dataset.img))bfi.src=r.dataset.img;bf.classList.add('on')});
$('#lrows').addEventListener('mouseleave',()=>bf.classList.remove('on'));

lucide.createIcons();
$$('.stile__ico svg *').forEach(s=>s.setAttribute('pathLength','1'));
segMove();
document.fonts&&document.fonts.ready.then(()=>{segMove();sizeColl();onScroll()});

$$('.flip').forEach(f=>{const t=()=>f.classList.toggle('turn');f.onclick=t;f.onkeydown=e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();t()}}});

/* ───────── REVEAL observer ─────────
   clip / iris / rise targets start with zero visible area, so the
   observer would never see them — watch their parent instead. */
const proxy=new Map();
const io=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;(proxy.get(e.target)||[e.target]).forEach(t=>{t.classList.add('in');
  if(t.matches('.stat'))t.querySelectorAll('.odo__col').forEach(c=>c.style.transform=`translateY(-${c.dataset.v}em)`);
  if(t.matches('.scr'))scramble(t)});
  io.unobserve(e.target)}),{threshold:.15,rootMargin:'0px 0px -8% 0px'});
$$('[data-anim],.stat,.scr,.scard,.lrows,.std__grid,.cmp,.proof__row').forEach(el=>{if(/clip|iris|rise/.test(el.dataset.anim||'')){const p=el.parentElement;proxy.set(p,[...(proxy.get(p)||[]),el]);io.observe(p)}else io.observe(el)});

/* ───────── typewriter ───────── */
(function(){const w=['work','college','the market','the hills','anywhere'];let i=0,c=0,del=false;const el=$('#type');
  if(reduce)return;(function tick(){const word=w[i];el.textContent=word.slice(0,c);
    if(!del&&c<word.length)c++;else if(del&&c>0)c--;else{del=!del;if(!del)i=(i+1)%w.length;return setTimeout(tick,del?1400:300)}
    setTimeout(tick,del?50:110)})()})();

/* ───────── calculator ───────── */
const fmt=n=>'₹'+Math.round(n).toLocaleString('en-IN');
function calc(){const km=+$('#km').value,pet=+$('#pet').value,unit=+$('#unit').value,yrs=+$('#yrs').value;
  $$('.range').forEach(r=>r.style.setProperty('--fill',(r.value-r.min)/(r.max-r.min)*100+'%'));
  $('#oKm').textContent=km+' km';$('#oPet').textContent=`₹${pet} / L`;$('#oUnit').textContent=`₹${unit} / unit`;
  const yt=yrs+(yrs>1?' years':' year');$('#oYr').textContent=yt;$('#yrTxt').textContent=yt;
  const mkm=km*30,pM=mkm/45*pet,eM=mkm*.03*unit,save=pM-eM,co2=km*365/45*2.31;
  $('#tP').textContent=fmt(pM);$('#tE').textContent=fmt(eM);$('#bE').style.setProperty('--w',Math.max(eM/pM*100,2)+'%');
  $('#sYears').textContent=fmt(save*12*yrs);$('#sMonth').textContent=fmt(save);$('#sKm').textContent='₹'+(eM/mkm).toFixed(2);
  $('#sCo2').textContent=Math.round(co2).toLocaleString('en-IN')+' kg';$('#sTree').textContent=Math.round(co2/21)}
$$('.range').forEach(r=>r.oninput=calc);calc();

/* ───────── CURSOR + MAGNETIC + TILT (fine pointers only) ───────── */
if(fine&&!reduce){
  const cur=$('#cur'),ring=$('#curRing');let mx=-100,my=-100,rx=mx,ry=my,tx=0,ty=0;
  addEventListener('mousemove',e=>{mx=e.clientX;my=e.clientY;cur.style.transform=`translate(${mx-4}px,${my-4}px)`});
  document.addEventListener('mouseover',e=>{const c=e.target.closest('[data-cursor]'),a=e.target.closest('a,button');
    ring.classList.toggle('big',!!c);ring.textContent=c?c.dataset.cursor:'';ring.classList.toggle('hov',!c&&!!a)});
  $$('.mag').forEach(m=>{m.addEventListener('mousemove',e=>{const r=m.getBoundingClientRect();
    m.style.transform=`translate(${(e.clientX-r.left-r.width/2)*.25}px,${(e.clientY-r.top-r.height/2)*.35}px)`});
    m.addEventListener('mouseleave',()=>m.style.transform='')});
  $$('.qtile').forEach(t=>{t.addEventListener('mousemove',e=>{const r=t.getBoundingClientRect(),x=(e.clientX-r.left)/r.width,y=(e.clientY-r.top)/r.height;
    t.style.setProperty('--mx',x*100+'%');t.style.setProperty('--my',y*100+'%');
    t.style.transform=`perspective(700px) rotateY(${(x-.5)*14}deg) rotateX(${(.5-y)*14}deg) translateY(-4px)`});
    t.addEventListener('mouseleave',()=>t.style.transform='')});
  (function loop(){rx+=(mx-rx)*.16;ry+=(my-ry)*.16;ring.style.transform=`translate(${rx}px,${ry}px) translate(-50%,-50%)`;
    tx+=(mx-tx)*.12;ty+=(my-ty)*.12;bf.style.transform=`translate(${tx+24}px,${ty-105}px) rotate(${(mx-tx)*.05}deg)`;
    requestAnimationFrame(loop)})();
}

/* ───────── SCROLL-DRIVEN ───────── */
const coll=$('#collection'),track=$('#collTrack'),jpath=$('#jpath'),jour=$('#jour');
jpath.style.setProperty('--len',jpath.getTotalLength());
const fills=$$('[data-fill]'),pars=$$('[data-par]');

/* REEL — scroll scrubs the video: scroll down plays forward, scroll up rewinds, stop = frame holds */
const reel=$('#reel'),rv=$('#reelVid'),rpanels=$$('.rpanel'),rrail=$$('.reel__rail button');
let rIdx=0,rTarget=0,rCur=0,rRaf=0,rIdle=0;
function reelScrub(){rRaf=0;
  rCur+=(rTarget-rCur)*.18;if(Math.abs(rTarget-rCur)<.02)rCur=rTarget;
  if(!rv.seeking&&Math.abs(rv.currentTime-rCur)>.01)rv.currentTime=rCur;
  if(rCur!==rTarget)rRaf=requestAnimationFrame(reelScrub)}
const tc=t=>`${String(Math.floor(t/60)).padStart(2,'0')}:${String(Math.floor(t%60)).padStart(2,'0')}`;
function reelShow(i){if(i===rIdx)return;rIdx=i;
  rpanels.forEach((p,k)=>{p.classList.toggle('on',k===i);p.classList.toggle('past',k<i)});
  rrail.forEach((b,k)=>b.classList.toggle('on',k===i))}
function reelPause(){reel.classList.remove('is-playing')}
function reelTick(vh){const r=reel.getBoundingClientRect(),inView=r.top<vh&&r.bottom>0;
  if(!inView){reelPause();return}
  const p=clamp(-r.top/(reel.offsetHeight-vh));reel.style.setProperty('--p',p.toFixed(4));
  reelShow(Math.min(Math.floor(p*rpanels.length),rpanels.length-1));
  if(reduce||!rv.duration)return;
  const t=p*(rv.duration-.05);if(Math.abs(t-rTarget)<.001)return;
  rTarget=t;if(!rRaf)rRaf=requestAnimationFrame(reelScrub);
  reel.classList.add('is-playing');clearTimeout(rIdle);rIdle=setTimeout(()=>reel.classList.remove('is-playing'),180)}
rv.addEventListener('loadedmetadata',()=>reelTick(innerHeight));
rv.addEventListener('timeupdate',()=>{$('#reelTc').textContent=tc(rv.currentTime)});
rrail.forEach((b,k)=>b.addEventListener('click',()=>{const top=reel.offsetTop+(reel.offsetHeight-innerHeight)*((k+.5)/rpanels.length);
  lenis?lenis.scrollTo(top):scrollTo({top,behavior:'smooth'})}));
if(reduce){rv.controls=true}
let mobile;
function sizeColl(){mobile=innerWidth<=800;coll.style.height=mobile?'auto':(track.scrollWidth-innerWidth+innerHeight)+'px'}
function onScroll(){const y=scrollY,vh=innerHeight,docH=root.scrollHeight-vh;
  $('#sbar').style.setProperty('--sp',y/docH);
  roadsTick();reelTick(vh);
  if(reduce)return;
  const fr=fin.getBoundingClientRect();
  if(fr.top<vh&&fr.bottom>0){const fp=mobile?clamp((vh-fr.top)/(vh*.9)):clamp(-fr.top/(fin.offsetHeight-vh)*1.25);
    fin.style.setProperty('--p',fp.toFixed(3));fin.classList.toggle('on',fp>.45)}
  if(y<vh&&root.classList.contains('ready')){const img=$('#heroImg>img.'+(root.dataset.theme==='dark'?'dark':'light'));img.style.transform=`scale(${1+y/vh*.15}) translateY(${y*.06}px)`}
  const mr=mani.getBoundingClientRect(),mp=clamp((vh*.85-mr.top)/(mr.height+vh*.3));
  const on=Math.floor(mp*words.length);words.forEach((w,i)=>w.classList.toggle('on',i<on));
  if(!mobile){const r=coll.getBoundingClientRect(),max=track.scrollWidth-innerWidth,p=clamp(-r.top/(coll.offsetHeight-vh));
    track.style.transform=`translateX(${-p*max}px)`;$('#collProg').style.setProperty('--p',p);
    $('#collCount').textContent=`0${Math.min(Math.round(p*(family.length-1))+1,family.length)} / 0${family.length}`}
  scards.forEach((c,i)=>{const n=scards[i+1];if(!n)return;const p=clamp(1-(n.getBoundingClientRect().top-96-(i+1)*22)/vh);
    c.style.transform=`scale(${1-p*.07})`;if(!mobile)c.style.filter=`brightness(${1-p*.35})`});
  const jr=jour.getBoundingClientRect();jpath.style.setProperty('--p',clamp((vh*.8-jr.top)/jr.height));
  fills.forEach(f=>{const r=f.getBoundingClientRect();f.style.setProperty('--f',clamp((vh-r.top)/(vh*.7))*100+'%')});
  pars.forEach(p=>{const r=p.parentElement.getBoundingClientRect();if(r.bottom<0||r.top>vh)return;
    p.style.transform=`translateY(${((r.top+r.height/2)/vh-.5)*-50}px)`});
}
if(reduce)words.forEach(w=>w.classList.add('on'));
addEventListener('resize',()=>{sizeColl();segMove();onScroll()});let scrollQ=false;addEventListener('scroll',()=>{if(scrollQ)return;scrollQ=true;requestAnimationFrame(()=>{scrollQ=false;onScroll()})},{passive:true});
/* mobile: the collection is a native swipe row, so drive its counter + bar from the row itself */
track.addEventListener('scroll',()=>{if(!mobile)return;const max=track.scrollWidth-track.clientWidth,p=max>0?track.scrollLeft/max:0;$('#collProg').style.setProperty('--p',p);$('#collCount').textContent=`0${Math.min(Math.round(p*(family.length-1))+1,family.length)} / 0${family.length}`;if(track.scrollLeft>8)track.classList.add('swiped')},{passive:true});
if('IntersectionObserver' in window){const ho=new IntersectionObserver(es=>{if(es[0].isIntersecting){coll.classList.add('hint');ho.disconnect()}},{threshold:.4});ho.observe(coll)}
addEventListener('load',()=>{sizeColl();onScroll()});sizeColl();onScroll();
</script>
</body>
</html>
