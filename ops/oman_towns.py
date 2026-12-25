"""Rebuild the town search index. See docs/oman-weather.md for inputs and licensing."""
import csv, json, re, zipfile, io, unicodedata
from pathlib import Path
# Original GeoNames feature IDs for the curated labels in app/oman_places.php.
# Nearby settlements can share a rounded weather grid but have different heights.
CURATED_IDS = {
    'w_muscat': 13440507,
    'w_muttrah': 287275,
    'w_amerat': 412230,
    'w_bawshar': 288764,
    'w_seeb': 288967,
    'w_quriyat': 286839,
    'w_salalah': 286621,
    'w_taqah': 286188,
    'w_mirbat': 287218,
    'w_rakhyut': 286790,
    'w_thumrait': 286140,
    'w_dhalkut': 286141,
    'w_mazyunah': 8549596,
    'w_muqshin': 287152,
    'w_shalim': 286480,
    'w_sadah': 286671,
    'w_khasab': 287614,
    'w_dibba': 288760,
    'w_bukha': 288646,
    'w_madha': 13440142,
    'w_buraimi': 289317,
    'w_mahdah': 287405,
    'w_sunaynah': 288958,
    'w_nizwa': 286987,
    'w_bahla': 288899,
    'w_manah': 288709,
    'w_hamra': 289277,
    'w_adam': 289433,
    'w_izki': 287814,
    'w_samail': 286590,
    'w_bidbid': 288721,
    'w_jabal_akhdar': 11806736,
    'w_sohar': 286282,
    'w_shinas': 286402,
    'w_liwa': 289174,
    'w_saham': 286647,
    'w_khaburah': 289199,
    'w_suwayq': 288955,
    'w_rustaq': 289011,
    'w_awabi': 288935,
    'w_nakhal': 287023,
    'w_maawil': 289417,
    'w_barka': 288789,
    'w_musannah': 289164,
    'w_sur': 286245,
    'w_kamil_wafi': 289203,
    'w_jaalan_hasan': 11054688,
    'w_jaalan_ali': 11054687,
    'w_masirah': 409611,
    'w_ibra': 287832,
    'w_mudaybi': 289156,
    'w_bidiyah': 11054690,
    'w_qabil': 289142,
    'w_wadi_bani_khalid': 11846645,
    'w_dima_taiyyin': 287398,
    'w_sinaw': 286576,
    'w_ibri': 287830,
    'w_yanqul': 411849,
    'w_dank': 288575,
    'w_haima': 287939,
    'w_mahout': 11814628,
    'w_duqm': 288471,
    'w_jazir': 287640,

    'saiq': 286515,
    'sayh_qutnah': 11806736,
    'bani_habib': 288864,
    'hayl_yaman': 287942,
    'shurayjah': 286372,
    'aqr': 412153,
    'misfat_abriyeen': 287211,
    'jabal_shams': 6619715,
    'jabrin': 287806,
    'birkat_mawz': 288677,
    'tanuf': 286191,
    'fanja': 288412,
    'sidab': 286346,
    'sifah': 288966,
    'ruwi': 286696,
    'darsait': 288560,
    'qurm': 286837,
    'khuwair': 7631671,
    'azaiba': 286091,
    'ghubra': 288243,
    'ghala': 288300,
    'khoud': 289189,
    'rusayl': 286709,
    'mabela': 8137994,
    'mawaleh': 287270,
    'hail': 8137981,
    'dibab': 288508,
    'raysut': 286750,
    'mughsail': 287155,
    'shisr': 287955,
    'sharbithat': 286460,
    'kumzar': 287504,
    'lima': 287480,
    'hamasa': 288122,
    'hazm': 287921,
    'bani_hani': 11806417,
    'ras_hadd': 289289,
    'tiwi': 286110,
    'mibam': 287237,
    'wafi': 289098,
    'samad_shan': 286592,
    'mudairib': 289154,
    'wasil': 289090,
    'muqal': 287123,
    'bat': 288780,
    'film': 288373,
    'lakbi': 287476,
}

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
elevations={}
def names():
    data=zipfile.ZipFile('oman.zip').read('OM.txt').decode()
    for p in csv.reader(io.StringIO(data),delimiter='\t',quoting=csv.QUOTE_NONE):
        if p[6]!='P' or p[7] in ('PPLQ','PPLH') or p[8]!='OM':continue
        i,name,ascii_name,others=p[:4]
        y,x=map(float,p[4:6])
        w=match(x,y)
        if not w:continue
        # GeoNames column 17 is the local terrain estimate in metres. Zero
        # is a real elevation, so never use it as a missing-data default.
        if not p[16] or p[16]=='-9999':
            raise ValueError(f'Missing DEM height for GeoNames {i}')
        altitude=int(p[16])
        elevations[int(i)]=(y,x,altitude)
        names=others.split(',')
        arabic=next((s for s in names if re.fullmatch(r'[ء-يً-ٟٱ0-9٠-٩ .()\-]+',s)),'')
        en=re.sub(r'\s+',' ',ascii_name.replace(chr(96),'').replace("'",'')).strip()
        if not en:continue
        alt=[]
        for s in names:
            if not s or len(s)>44 or not re.fullmatch(r"[A-Za-zء-يً-ٟٱ0-9٠-٩ .()'\-]+",s): continue
            if norm(s) not in [norm(n) for n in [en,arabic,*alt]]:alt.append(s)
        yield [w,'g'+i,en,arabic,round(y,2),round(x,2),altitude,' '.join(alt[:3])]
towns=list(names())
wilayats,primary=json.load(open('wilayats.json'))
slugs={v['code']:k for k,v in wilayats.items()}
places={}
def add(key,slug,en,ar,y,x,area,aliases=''):
    source=int(key[1:]) if re.fullmatch('g[0-9]+',key) else CURATED_IDS[key]
    sy,sx,metres=elevations[source]
    # Curated coastal grids can be shifted two cells inland after rounding.
    if abs(y-sy)>.025 or abs(x-sx)>.025:
        raise ValueError(f'Review location for {key}, GeoNames {source} has moved')
    places[key]=[slug,en,ar,y,x,area,aliases,metres]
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
