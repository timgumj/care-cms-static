"""Check the public site without installing or exposing any CMS dependencies."""
from pathlib import Path
from html.parser import HTMLParser
from urllib.parse import urlparse, unquote
import base64, hashlib, json, gzip, re

root = Path(__file__).resolve().parents[1] / 'website'
origin = 'https://timgumj.github.io/care-cms-static/'
errors = []
class Page(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.ids=set();self.links=[];self.images=[];self.h1=0;self.metas={};self.canonical=None;self.scripts=[]
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if a.get('id'):
            if a['id'] in self.ids: errors.append('Duplicate id: '+a['id'])
            self.ids.add(a['id'])
        if tag=='h1': self.h1+=1
        if tag=='a': self.links.append(a.get('href',''))
        if tag=='img': self.images.append(a)
        if tag=='meta':self.metas[a.get('name',a.get('http-equiv',''))]=a.get('content','')
        if tag=='link' and a.get('rel')=='canonical':self.canonical=a.get('href')
        if tag=='script':self.scripts.append(a)

pages={p:Page() for p in root.rglob('*.html')}
assert len(pages)==5,'Expected four pages and one custom 404'
all_images=set()
for path,p in pages.items():p.feed(path.read_text(encoding='utf-8'))
for path,p in pages.items():
    name=str(path.relative_to(root))
    if p.h1!=1:errors.append(f'{name}: expected one h1')
    if not p.metas.get('description'):errors.append(f'{name}: missing description')
    if not p.canonical or not p.canonical.startswith(origin):errors.append(f'{name}: invalid canonical')
    source=path.read_text(encoding='utf-8')
    if len(gzip.compress(source.encode()))>10000:errors.append(f'{name}: compressed HTML exceeds 10 KB')
    for data in re.findall(r'<script type="application/ld\+json">(.*?)</script>',source,re.S):
        json.loads(data)
        digest=base64.b64encode(hashlib.sha256(data.encode()).digest()).decode()
        if 'sha256-'+digest not in p.metas.get('Content-Security-Policy',''):errors.append(f'{name}: structured data CSP mismatch')
    for ref in p.links+[i.get('src','') for i in p.images if i.get('src')]:
        u=urlparse(ref)
        if u.scheme or u.netloc:continue
        target=(path.parent/unquote(u.path)).resolve() if u.path else path
        if target.is_dir():target=target/'index.html'
        if not target.is_file():errors.append(f'{name}: missing local target {ref}')
        if u.fragment and target in pages and u.fragment not in pages[target].ids:errors.append(f'{name}: missing anchor {ref}')
    for i in p.images:
        if not i.get('alt') and i.get('src'):errors.append(f'{name}: missing alt text')
        if not i.get('width') or not i.get('height'):errors.append(f'{name}: missing image dimensions')
        if i.get('src'):
            all_images.add(Path(i['src']).name)
            if not i['src'].endswith('.webp'):errors.append(f'{name}: screenshot must be WebP')
            if i.get('loading') not in ('eager','lazy'):errors.append(f'{name}: missing loading policy')
    for script in p.scripts:
        if script.get('src') and 'defer' not in script:errors.append(f'{name}: script must be deferred')
manifest=json.loads((root/'assets/images/manifest.json').read_text())
assert len(manifest)==20
for i in manifest.values():
    for v in i['variants'].values():
        path=root/'assets/images'/v['file']
        if not path.is_file() or path.stat().st_size!=v['bytes']:errors.append('Image manifest mismatch: '+str(path))
        if v['bytes']>240000:errors.append('Image exceeds 240 KB: '+str(path))
assert len(all_images)==20,'Every selected screenshot should be used'
for asset,budget in [('site.css',6000),('site.js',2200)]:
    size=len(gzip.compress((root/'assets'/asset).read_bytes()))
    if size>budget:errors.append(f'{asset}: compressed budget exceeded ({size})')
for path in root.rglob('*'):
    if path.is_file() and (path.suffix.lower() in {'.php','.zip','.env','.key','.pem'} or 'node_modules' in path.parts):errors.append('Non-public file in site: '+str(path))
if errors:raise SystemExit('\n'.join(errors))
print('PASS: 4 pages + 404; links, anchors, metadata, CSP, 20 responsive WebP sets and size budgets.')
