/* article.js — news-single.html / blog-single.html?slug=…   <main data-kind="news|blog">
   Renders one item from HZ.NEWS / HZ.POSTS: meta tags, byline, cover, body, table of contents (3+ h2),
   share buttons, related items. Unknown slug → friendly not-found state. */
(() => {
const { $, esc } = Site, kind = $('main').dataset.kind, isNews = kind === 'news';
// Step 19: server injects {items, cats, authors} from the DB as #listing-data; falls back to HZ.* (data.js).
const DATA = (() => { try { return JSON.parse(document.getElementById('listing-data')?.textContent || 'null'); } catch (e) { return null; } })();
const ITEMS = (DATA?.items || (isNews ? HZ.NEWS : HZ.POSTS)).slice().sort((a, b) => b.date.localeCompare(a.date));
const AUTHORS = DATA?.authors || HZ.AUTHORS;
const list = isNews ? 'news.html' : 'blog.html', single = isNews ? 'news-single.html' : 'blog-single.html';
const slug = new URLSearchParams(location.search).get('slug'), x = slug ? ITEMS.find(i => i.slug === slug) : ITEMS[0];
if (!x) {
  $('#art').innerHTML = `<section class="phero"><div class="wrap"><div class="kicker"><b>404</b> Not found</div><h1 style="margin:16px 0 20px">This ${isNews ? 'story' : 'article'} <span class="it">moved.</span></h1>
    <p class="lead">It may have been renamed or taken down.</p><div class="phero__cta" style="margin-top:24px"><a class="btn btn--ink" href="${list}">Back to ${isNews ? 'the newsroom' : 'the blog'} <i data-lucide="arrow-right"></i></a></div></div></section>`;
  document.title = 'Not found | Hazra Electrical Bike'; Site.icons(); return;
}
const url = `https://hazraelectricalbike.com/${single}?slug=${x.slug}`, au = isNews ? { name: x.author, role: 'Press office', c: '#15110e' } : AUTHORS[x.author] || AUTHORS.editorial;
document.title = `${x.title} | Hazra ${isNews ? 'Newsroom' : 'Blog'}`;
const meta = (sel, attr, v) => { const m = document.querySelector(sel); if (m) m.setAttribute(attr, v); };
meta('meta[name=description]', 'content', x.excerpt); meta('meta[property="og:title"]', 'content', x.title); meta('meta[property="og:description"]', 'content', x.excerpt);
meta('meta[property="og:image"]', 'content', 'https://hazraelectricalbike.com/' + x.img); meta('link[rel=canonical]', 'href', url); meta('meta[property="og:type"]', 'content', 'article');
document.head.insertAdjacentHTML('beforeend', `<script type="application/ld+json">${JSON.stringify({ '@context': 'https://schema.org', '@type': isNews ? 'NewsArticle' : 'BlogPosting', headline: x.title, description: x.excerpt, datePublished: x.date, image: 'https://hazraelectricalbike.com/' + x.img, author: { '@type': isNews ? 'Organization' : 'Person', name: au.name }, publisher: { '@type': 'Organization', name: 'Hazra Electrical Bike', logo: 'https://hazraelectricalbike.com/assets/hazraev.png' } })}</script>`);

const body = (x.body || '') + (x.pending ? `<div class="ph" data-ph="Content to be supplied">${esc(x.pending)}.</div>` : '');
const enc = encodeURIComponent, share = `<div class="share" aria-label="Share">
  <a href="https://wa.me/?text=${enc(x.title + ' ' + url)}" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><i data-lucide="message-circle"></i></a>
  <a href="https://twitter.com/intent/tweet?text=${enc(x.title)}&url=${enc(url)}" target="_blank" rel="noopener" aria-label="Share on X"><i data-lucide="twitter"></i></a>
  <a href="https://www.linkedin.com/sharing/share-offsite/?url=${enc(url)}" target="_blank" rel="noopener" aria-label="Share on LinkedIn"><i data-lucide="linkedin"></i></a>
  <a href="https://www.facebook.com/sharer/sharer.php?u=${enc(url)}" target="_blank" rel="noopener" aria-label="Share on Facebook"><i data-lucide="facebook"></i></a>
  <button type="button" id="copyLink" aria-label="Copy link"><i data-lucide="link"></i></button></div>`;
$('#art').innerHTML = `
<section class="art-hero"><div class="wrap">
  <nav class="phero__crumb" aria-label="Breadcrumb"><a href="index.html">Home</a><span>/</span><a href="${list}">${isNews ? 'News' : 'Blog'}</a><span>/</span><a href="${list}?cat=${enc(x.category)}">${esc(x.category)}</a></nav>
  <div class="acard__meta"><span class="cat">${esc(x.category)}</span><time datetime="${x.date}">${Site.fmtDate(x.date, { day: 'numeric', month: 'long', year: 'numeric' })}</time>${x.read ? `<span>${x.read} min read</span>` : ''}</div>
  <h1 data-anim="up">${esc(x.title)}</h1><p class="lead" data-anim="up" style="--d:.08s">${esc(x.excerpt)}</p>
  <div class="byline" data-anim="up" style="--d:.16s"><span class="av" style="--c:${au.c}">${esc(au.name[0])}</span><div><b>${esc(au.name)}</b><span>${esc(au.role)}</span></div></div>
  <div class="art-cover" data-anim="rise" style="--pos:${x.pos}"><img src="${x.img}" alt="" data-par="6"></div>
</div></section>
<div class="wrap art" id="artGrid"><aside id="tocWrap"><nav class="toc" id="toc" aria-label="On this page"><h4>On this page</h4></nav></aside>
  <article><div class="prose" id="prose">${body}</div>${x.link ? `<p style="margin-top:26px"><a class="btn btn--line" href="${x.link}">Related page <i data-lucide="arrow-right"></i></a></p>` : ''}
  <div style="margin-top:40px;padding-top:24px;border-top:1px solid var(--rule)"><div class="mono">Share this ${isNews ? 'story' : 'article'}</div>${share}</div></article><aside></aside></div>`;
const hasToc = (x.body.match(/<h2/g) || []).length >= 3 && Site.toc($('#prose'), $('#toc'));
if (!hasToc) { $('#tocWrap').remove(); $('#artGrid').classList.add('art--notoc'); $('#artGrid > aside:last-child').remove(); }
$('#copyLink').addEventListener('click', async () => { try { if (navigator.share && matchMedia('(pointer:coarse)').matches) await navigator.share({ title: x.title, url }); else { await navigator.clipboard.writeText(url); Site.toast('Link copied'); } } catch (e) {} });

const rel = [...ITEMS.filter(i => i !== x && i.category === x.category), ...ITEMS.filter(i => i !== x && i.category !== x.category)].slice(0, 3);
$('#related').innerHTML = rel.map((i, k) => `<a class="acard" href="${single}?slug=${i.slug}" data-anim="up" style="--d:${k * .07}s" data-cursor="Read">
  <div class="acard__img" style="--pos:${i.pos}"><img src="${i.img}" alt="" loading="lazy"><div class="cut cut--br"><span class="rbtn"><i data-lucide="arrow-up-right"></i></span></div></div>
  <div class="acard__meta"><span class="cat">${esc(i.category)}</span><time datetime="${i.date}">${Site.fmtDate(i.date)}</time></div><h3>${esc(i.title)}</h3></a>`).join('');
Site.icons(); Site.reveal(document);
})();
