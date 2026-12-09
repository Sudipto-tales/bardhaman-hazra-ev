#!/usr/bin/env python3
"""Copy the website design into the Laravel backend (Step 16).

  python3 html/website/tools/to-blade.py

- Every page `<slug>.html` -> backend/resources/views/site/<slug>.blade.php, markup unchanged except:
  page links `foo.html?q#x` -> {{ route('site.foo') }}?q#x, `assets|styles|scripts/...` in src/href/poster/srcset
  -> {{ asset(...) }}, the stamped SITE:NAV / SITE:FOOT / SITE:DOCK regions -> @include of Blade partials,
  and Blade-sensitive text (`@context` in JSON-LD) escaped.
- partials/nav|footer|dock.html -> views/site/partials/*.blade.php. The nav hides the link to the open page
  (what tools/stamp-chrome.py does per page) with `$page`.
- assets/, styles/, scripts/ -> backend/public/ unchanged (page JS builds `assets/...` and `foo.html` paths
  relative to the page; all routes are one level deep and `/{page}.html` redirects to the clean URL).
- Redirect stubs (warranty-free/-paid) are routes, not views. Page list + URLs: backend/config/site.php.
Re-run after editing html/website; then run the backend tests (WebsiteTest compares output to the design).
"""
import pathlib, re, shutil

root = pathlib.Path(__file__).resolve().parent.parent          # html/website
backend = root.parent.parent / 'backend'
views = backend / 'resources/views/site'
STUBS = {'warranty-free', 'warranty-paid'}                       # meta-refresh redirect pages
ALIASES = {'dealer-locator': 'showroom',                         # linked but no page exists
           'warranty-free': 'warranty-registration', 'warranty-paid': 'extended-warranty'}  # stubs
pages = sorted(p.stem for p in root.glob('*.html') if p.stem not in STUBS)


def page_link(m):
    slug, rest = m.group(2), m.group(3) or ''
    slug = ALIASES.get(slug, slug)
    if slug not in pages:
        raise SystemExit(f'link to unknown page {slug}.html')
    return f'{m.group(1)}="{{{{ route(\'site.{slug}\') }}}}{rest}"'


def rewrite(html):
    # page links in href/action attributes
    html = re.sub(r'(\b(?:href|action))="([a-z0-9-]+)\.html([?#][^"]*)?"', page_link, html)
    # local files in src/href/poster
    html = re.sub(r'(\b(?:src|href|poster))="((?:assets|styles|scripts)/[^"]*)"',
                  lambda m: f'{m.group(1)}="{{{{ asset(\'{m.group(2)}\') }}}}"', html)
    # srcset lists
    html = re.sub(r'\bsrcset="([^"]*)"', lambda m: 'srcset="' + re.sub(
        r'(?<![\w/])((?:assets|styles|scripts)/[^\s,]+)', lambda n: f"{{{{ asset('{n.group(1)}') }}}}", m.group(1)) + '"', html)
    # Blade: @context (JSON-LD) is a directive since Laravel 11
    html = html.replace('"@context"', '"@@context"')
    for bad in ('{{--', '{!!', '<?'):
        assert bad not in html, bad
    return html


def nav_partial(src):
    """Hide the open page's own link inside <nav>…burger, like stamp-chrome.py does per page."""
    src = src.replace('href="index.html#', 'href="@@INDEXHASH@@')
    a, b = src.index('<nav '), src.index('<button class="burger"')
    part = re.sub(r'<a (?![^>]*\bhidden\b)([^>]*?)href="([a-z0-9-]+)\.html"',
                  lambda m: f'<a @if ($page === \'{m.group(2)}\')hidden aria-hidden="true" @endif {m.group(1)}href="{m.group(2)}.html"',
                  src[a:b])
    return src[:a] + part + src[b:]


def index_hash(html):
    # on the homepage index.html#x is stamped as #x (scroll-spy)
    return html.replace('href="@@INDEXHASH@@', 'href="{{ $page === \'index\' ? \'\' : route(\'site.index\') }}#')


views.mkdir(parents=True, exist_ok=True)
(views / 'partials').mkdir(exist_ok=True)
for name in ('nav', 'footer', 'dock'):
    s = (root / f'partials/{name}.html').read_text().strip()
    if name == 'nav':
        s = nav_partial(s)
    else:
        s = s.replace('href="index.html#', 'href="@@INDEXHASH@@')
    (views / f'partials/{name}.blade.php').write_text(index_hash(rewrite(s)) + '\n')

REGIONS = {'NAV': 'nav', 'FOOT': 'footer', 'DOCK': 'dock'}
for slug in pages:
    s = (root / f'{slug}.html').read_text()
    for marker, partial in REGIONS.items():
        s = re.sub(rf'<!-- SITE:{marker} -->.*?<!-- /SITE:{marker} -->',
                   lambda m: f"<!-- SITE:{marker} -->\n@include('site.partials.{partial}', ['page' => '{slug}'])\n<!-- /SITE:{marker} -->",
                   s, flags=re.S)
    (views / f'{slug}.blade.php').write_text(rewrite(s))

public = backend / 'public'
for d in ('assets', 'styles', 'scripts'):
    shutil.rmtree(public / d, ignore_errors=True)
    shutil.copytree(root / d, public / d)

print(len(pages), 'pages:', ' '.join(pages))
