"""Rebuild the town search index. See docs/oman-weather.md for inputs and licensing."""
import csv, json, re, zipfile, io, unicodedata
from pathlib import Path
def shapes():
    for f in json.load(open('boundaries.json'))['features']:
        geo=f['geometry']
        polygons=geo['coordinates'] if geo['type']=='MultiPolygon' else [geo['coordinates']]
        for poly in polygons:
            xs,ys=zip(*poly[0])
            yield f['properties']['WilayaID'],min(xs),max(xs),min(ys),max(ys),poly
districts=list(shapes())
def within(x,y,ring):
    hit=False
    a,b=ring[-1]
    for c,d in ring:
        if (b>y)!=(d>y) and x<(c-a)*(y-b)/(d-b)+a: hit=not hit
        a,b=c,d
    return hit
def match(x,y):
    for code,l,r,b,t,poly in districts:
        if l<=x<=r and b<=y<=t and within(x,y,poly[0]) and not any(within(x,y,h) for h in poly[1:]):return code
    return None
def norm(s):
    return re.sub(r"[^a-z0-9ا-ي]","",unicodedata.normalize('NFD',s.lower()))
def names():
    data=zipfile.ZipFile('oman.zip').read('OM.txt').decode()
    for p in csv.reader(io.StringIO(data),delimiter='\t',quoting=csv.QUOTE_NONE):
        if p[6]!='P' or p[7] in ('PPLQ','PPLH') or p[8]!='OM':continue
        i,name,ascii_name,others=p[:4]
        y,x=map(float,p[4:6])
        w=match(x,y)
        if not w:continue
        names=others.split(',')
        arabic=next((s for s in names if re.fullmatch(r'[ء-يً-ٟٱ0-9٠-٩ .()\-]+',s)),'')
        en=re.sub(r'\s+',' ',ascii_name.replace(chr(96),'').replace("'",'')).strip()
        if not en:continue
        alt=[]
        for s in names:
            if not s or len(s)>44 or not re.fullmatch(r"[A-Za-zء-يً-ٟٱ0-9٠-٩ .()'\-]+",s): continue
            if norm(s) not in [norm(n) for n in [en,arabic,*alt]]:alt.append(s)
        yield [w,'g'+i,en,arabic,round(y,2),round(x,2),int(p[16] or 0),' '.join(alt[:3])]
towns=list(names())
wilayats,primary=json.load(open('wilayats.json'))
slugs={v['code']:k for k,v in wilayats.items()}
places={}
def add(key,slug,en,ar,y,x,area,aliases=''):
    places[key]=[slug,en,ar,y,x,area,aliases]
for slug,w in wilayats.items():
    add('w_'+slug,slug,w['en'],w['ar'],w['lat'],w['lon'],w['area'],slug.replace('_',' '))
for key,p in primary.items():
    add(key,p['wilayat'],p['en'],p['ar'],p['lat'],p['lon'],p['area'],'Sayq Seiq' if key=='saiq' else '')
hubs=list(places.items())
seen=set()
for code,key,en,ar,y,x,altitude,alias in sorted(towns,key=lambda t:(t[0],t[2],t[1])):
    slug=slugs[code]
    # Prefer the edited labels for nearby duplicates of a main town.
    matches=[row for k,row in hubs if row[0]==slug and abs(row[3]-y)+abs(row[4]-x)<.16
             and (norm(row[1])==norm(en) or (ar and norm(row[2])==norm(ar)))]
    if matches:
        row=matches[0]
        row[6]=' '.join(dict.fromkeys((row[6]+' '+en+' '+alias).split()))
        continue
    identity=(slug,norm(en),y,x)
    if identity in seen:continue
    seen.add(identity)
    # Let members override these broad terrain hints for their own site.
    area=wilayats[slug]['area']
    if altitude>=1200: area='highlands'
    elif altitude>=300 and area in ('coast','island'):area='foothills'
    elif altitude<1200 and area=='highlands':area='foothills'
    add(key,slug,en,ar,y,x,area,alias)
encode=lambda s:json.dumps(s,ensure_ascii=False,separators=(',',':'))
Path('public/assets/oman-towns.json').write_text('{\n'+',\n'.join(encode(k)+':'+encode(v) for k,v in places.items())+'\n}\n')
print(len(places),'places in',len(slugs),'wilayats')
