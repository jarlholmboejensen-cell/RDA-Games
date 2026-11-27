"""Build dev/seed-pages.json, a copy of the live site's pages for the local preview.

Usage:
  python3 build_seed.py                 # fetch from https://t.rdagames.net (public REST API)
  python3 build_seed.py pages1.json ... # or use previously downloaded API responses

The public API only gives rendered HTML, so this re-wraps each top-level
chunk in block comments to approximate the real block content.
"""
import json, os, re, sys, html, urllib.request

SITE = 'https://t.rdagames.net'

def wrap(name, inner, attrs=None):
    a = (' ' + json.dumps(attrs)) if attrs else ''
    return f'<!-- wp:{name}{a} -->\n{inner}\n<!-- /wp:{name} -->'

def to_blocks(rendered):
    out = []
    # Re-join chunks that were split inside a container (e.g. a cover block).
    chunks, buf = [], ''
    for part in re.split(r'\n\n\n\n', rendered):
        buf = (buf + '\n\n' + part) if buf else part
        opened = len(re.findall(r'<(div|figure)\b', buf))
        closed = len(re.findall(r'</(div|figure)>', buf))
        if opened <= closed:
            chunks.append(buf); buf = ''
    if buf:
        chunks.append(buf)
    for chunk in chunks:
        c = chunk.strip()
        if not c:
            continue
        m = re.match(r'<(\w+)([^>]*)>', c)
        tag, attrs = (m.group(1), m.group(2)) if m else ('', '')
        if tag == 'p':
            out.append(wrap('paragraph', c))
        elif re.fullmatch(r'h[1-6]', tag):
            out.append(wrap('heading', c, {'level': int(tag[1])}))
        elif tag == 'figure' and 'wp-block-gallery' in attrs:
            inner = re.sub(r'(<figure class="wp-block-image[^"]*"[^>]*>.*?</figure>)',
                           lambda f: wrap('image', f.group(1)), c, flags=re.S)
            out.append(wrap('gallery', inner))
        elif tag == 'figure' and 'wp-block-image' in attrs:
            out.append(wrap('image', c))
        elif tag == 'figure' and 'wp-block-embed' in attrs:
            ifr = re.search(r'<iframe.*?</iframe>', c, re.S)
            url = re.search(r'wp-block-embed__wrapper">\s*(https?://\S+?)\s*</div>', c)
            if ifr:
                out.append(wrap('html', ifr.group(0)))
            elif url:
                out.append(wrap('embed', c, {'url': url.group(1)}))
            else:
                out.append(wrap('html', c))
        elif tag == 'div' and 'wp-block-spacer' in attrs:
            out.append(wrap('spacer', c))
        elif tag == 'div' and 'wp-block-cover' in attrs:
            out.append(wrap('cover', c))
        else:
            out.append(wrap('html', c))
    return '\n\n'.join(out)

def fetch_pages():
    out, page = [], 1
    while True:
        url = (f'{SITE}/wp-json/wp/v2/pages?per_page=100&page={page}'
               '&_fields=id,parent,slug,title,link,featured_media,content,menu_order')
        req = urllib.request.Request(url, headers={'User-Agent': 'rda-gallery-dev-seed'})
        with urllib.request.urlopen(req) as r:
            batch = json.load(r)
            total_pages = int(r.headers.get('X-WP-TotalPages', '1'))
        out += batch
        if page >= total_pages:
            return out
        page += 1

pages = []
if sys.argv[1:]:
    for f in sys.argv[1:]:
        pages += json.load(open(f))
else:
    pages = fetch_pages()
byid = {p['id']: p for p in pages}

def depth(p):
    d = 0
    while p['parent'] in byid:
        p = byid[p['parent']]; d += 1
    return d

seed = []
for p in sorted(pages, key=depth):
    title = html.unescape(p['title']['rendered'])
    raw = to_blocks(p['content']['rendered'])
    types = []  # PREVIEW ONLY: guessed types so the filter tabs have something to show.
    low = (title + ' ' + raw[:600]).lower()
    if 'character' in low:
        types.append('Character Design')
    if re.search(r'\bgame\b|\bplay', low):
        types.append('Games')
    seed.append({'id': p['id'], 'parent': p['parent'], 'slug': p['slug'], 'title': title,
                 'content': raw, 'menu_order': p.get('menu_order', 0), 'types': types})
json.dump(seed, open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'seed-pages.json'), 'w'))
print(len(seed), 'pages written')
