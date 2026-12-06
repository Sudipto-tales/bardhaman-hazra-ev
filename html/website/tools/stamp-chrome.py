#!/usr/bin/env python3
"""Stamp partials/nav.html and partials/footer.html into every page that carries
the markers  <!-- SITE:NAV --> … <!-- /SITE:NAV -->  and  <!-- SITE:FOOT --> … <!-- /SITE:FOOT -->  and  <!-- SITE:DOCK --> … <!-- /SITE:DOCK -->
(the floating WhatsApp / Call capsule, partials/dock.html).
Edit the partials, then run:  python3 tools/stamp-chrome.py
On index.html, links to index.html#x become #x so the homepage scroll-spy keeps working.
The nav link to the page itself is stamped `hidden` (the open page is never listed in its own nav);
the brand logo (outside <nav>) is never hidden."""
import pathlib, re, sys
root = pathlib.Path(__file__).resolve().parent.parent
nav = (root / 'partials/nav.html').read_text().strip()
foot = (root / 'partials/footer.html').read_text().strip()
dock = (root / 'partials/dock.html').read_text().strip()
def hide_current(html, page):
    """Add `hidden aria-hidden` to every <a href="page"> inside <nav>…</nav> and the actions capsule."""
    a, b = html.index('<nav '), html.index('<button class="burger"')
    part = re.sub(r'<a (?![^>]*\bhidden\b)([^>]*?)href="%s"' % re.escape(page), r'<a hidden aria-hidden="true" \1href="%s"' % page, html[a:b])
    return html[:a] + part + html[b:]

n = 0
for p in sorted(root.glob('*.html')):
    s = p.read_text()
    if '<!-- SITE:NAV -->' not in s and '<!-- SITE:FOOT -->' not in s:
        continue
    nv, ft = nav, foot
    if p.name == 'index.html':
        nv, ft = nv.replace('href="index.html#', 'href="#'), ft.replace('href="index.html#', 'href="#')
    nv = hide_current(nv, p.name)
    s2 = re.sub(r'<!-- SITE:NAV -->.*?<!-- /SITE:NAV -->', lambda m: f'<!-- SITE:NAV -->\n{nv}\n<!-- /SITE:NAV -->', s, flags=re.S)
    s2 = re.sub(r'<!-- SITE:FOOT -->.*?<!-- /SITE:FOOT -->', lambda m: f'<!-- SITE:FOOT -->\n{ft}\n<!-- /SITE:FOOT -->', s2, flags=re.S)
    s2 = re.sub(r'<!-- SITE:DOCK -->.*?<!-- /SITE:DOCK -->', lambda m: f'<!-- SITE:DOCK -->\n{dock}\n<!-- /SITE:DOCK -->', s2, flags=re.S)
    if s2 != s:
        p.write_text(s2); n += 1; print('stamped', p.name)
print(n, 'file(s) updated')
