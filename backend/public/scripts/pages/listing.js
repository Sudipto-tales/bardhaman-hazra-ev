/* listing.js — news.html and blog.html. <main data-kind="news|blog">
   Featured item, category chips, search, "load more" (PAGE items at a time). Filters sync to ?cat=&q=.
   CMS-ready: swap HZ.NEWS / HZ.POSTS for GET /api/news or /api/posts (same fields). */
(() => {
const { $, esc } = Site, kind = $('main').dataset.kind, isNews = kind === 'news';
// Step 19: server injects {items, cats, authors} from the DB as #listing-data; falls back to HZ.* (data.js).
const DATA = (() => { try { return JSON.parse(document.getElementById('listing-data')?.textContent || 'null'); } catch (e) { return null; } })();
const ITEMS = (DATA?.items || (isNews ? HZ.NEWS : HZ.POSTS)).slice().sort((a, b) => b.date.localeCompare(a.date));
const CATS = DATA?.cats || (isNews ? ['Company announcements', 'Events & launches', 'Industry news'] : HZ.POST_CATS);
const AUTHORS = DATA?.authors || HZ.AUTHORS;
const detail = s => `${isNews ? 'news-single' : 'blog-single'}.html?slug=${encodeURIComponent(s.slug)}`;
const PAGE = 6, qs = new URLSearchParams(location.search);
let cat = CATS.includes(qs.get('cat')) ? qs.get('cat') : 'All', q = qs.get('q') || '', shown = PAGE;

const feat = ITEMS.find(x => x.featured) || ITEMS[0];
$('#feat').innerHTML = `<a class="feat" href="${detail(feat)}" data-cursor="Read">
  <div class="feat__img" data-anim="clip" style="--pos:${feat.pos}"><img src="${feat.img}" alt="" data-par="6"><div class="cut cut--tl"><span class="tag tag--flame">Featured</span></div><div class="cut cut--br"><span class="rbtn"><i data-lucide="arrow-up-right"></i></span></div></div>
  <div data-anim="up"><div class="acard__meta"><span class="cat">${esc(feat.category)}</span><time datetime="${feat.date}">${Site.fmtDate(feat.date)}</time>${feat.read ? `<span>${feat.read} min read</span>` : ''}</div>
  <h2>${esc(feat.title)}</h2><p>${esc(feat.excerpt)}</p><span class="btn btn--ink">Read ${isNews ? 'the story' : 'the article'} <i data-lucide="arrow-right"></i></span></div></a>`;

const counts = Object.fromEntries(CATS.map(c => [c, ITEMS.filter(x => x.category === c).length]));
$('#chips').innerHTML = ['All', ...CATS].map(c => `<button type="button" class="chip${c === cat ? ' on' : ''}" data-c="${esc(c)}" aria-pressed="${c === cat}">${esc(c)}${c !== 'All' ? ` <small style="opacity:.6">${counts[c]}</small>` : ''}</button>`).join('');
const search = $('#q'); search.value = q;

function card(x, i) {
  const a = !isNews && AUTHORS[x.author];
  return `<a class="acard" href="${detail(x)}" data-anim="up" style="--d:${(i % 3) * .07}s" data-cursor="Read">
    <div class="acard__img" style="--pos:${x.pos}"><img src="${x.img}" alt="" loading="lazy"><div class="cut cut--tl"><span class="tag">${esc(x.category)}</span></div><div class="cut cut--br"><span class="rbtn"><i data-lucide="arrow-up-right"></i></span></div></div>
    <div class="acard__meta"><time datetime="${x.date}">${Site.fmtDate(x.date)}</time>${x.read ? `<span>${x.read} min read</span>` : ''}${a ? `<span>${esc(a.name)}</span>` : ''}</div>
    <h3>${esc(x.title)}</h3><p>${esc(x.excerpt)}</p></a>`;
}
function render() {
  const t = q.trim().toLowerCase();
  const list = ITEMS.filter(x => (cat === 'All' || x.category === cat) && (!t || (x.title + ' ' + x.excerpt + ' ' + x.category).toLowerCase().includes(t)));
  $('#grid').innerHTML = list.slice(0, shown).map(card).join('');
  $('#count').textContent = `${list.length} ${isNews ? 'stor' + (list.length === 1 ? 'y' : 'ies') : 'article' + (list.length === 1 ? '' : 's')}${cat !== 'All' ? ' in ' + cat : ''}${t ? ` matching “${q.trim()}”` : ''}`;
  $('#empty').hidden = !!list.length;
  $('#empty').innerHTML = `<b>Nothing here yet${t ? ` for “${esc(q.trim())}”` : ''}.</b><br>${cat !== 'All' && !counts[cat] ? `We haven't published any ${esc(cat.toLowerCase())} yet. ` : ''}<button type="button" class="chip" id="clear" style="margin-top:14px">Show everything</button>`;
  $('#more').hidden = list.length <= shown;
  const u = new URL(location); cat === 'All' ? u.searchParams.delete('cat') : u.searchParams.set('cat', cat); t ? u.searchParams.set('q', q.trim()) : u.searchParams.delete('q'); history.replaceState(null, '', u);
  Site.icons(); Site.reveal($('#grid'));
}
$('#chips').addEventListener('click', e => { const b = e.target.closest('.chip'); if (!b) return; cat = b.dataset.c; shown = PAGE;
  $('#chips').querySelectorAll('.chip').forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b); }); render(); });
let tm; search.addEventListener('input', () => { clearTimeout(tm); tm = setTimeout(() => { q = search.value; shown = PAGE; render(); }, 180); });
$('#searchForm').addEventListener('submit', e => { e.preventDefault(); q = search.value; shown = PAGE; render(); });
$('#more').addEventListener('click', () => { shown += PAGE; render(); });
$('#empty').addEventListener('click', e => { if (!e.target.closest('#clear')) return; cat = 'All'; q = ''; search.value = '';
  $('#chips').querySelectorAll('.chip').forEach(x => { x.classList.toggle('on', x.dataset.c === 'All'); x.setAttribute('aria-pressed', x.dataset.c === 'All'); }); render(); });
render(); Site.reveal($('#feat'));
})();
