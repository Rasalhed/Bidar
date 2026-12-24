"""Rebuild the public bibliography from a directory of OpenAlex work pages.

Data only. Titles and DOIs cannot supply advice to the assistant.
Run with --fetch to collect a fresh, complete snapshot before reviewing changes.
"""
import argparse
import html
import json
from pathlib import Path
import re
import time
import urllib.parse
import urllib.request

FILTER = ('institutions.id:I47818738,primary_topic.subfield.id:1110|1111|1102|1109|1107,'
          'type:article,has_doi:true,is_retracted:false')
SELECT = 'id,title,publication_year,doi,primary_topic,primary_location'
SUBJECTS = {
    'water': r'irrigat|water (?:use|management|stress|deficit|productivity|quality)|aflaj|falaj|salin|drought|waterlogging|evapotranspiration|water-use',
    'soil': r'soil|compost|fertili[sz]|nutrient|potassium|nitrogen|rhizosphere|mulch|amendment|biochar|phosphorus|mycorrhiz',
    'palm': r'date.palm|date fruit|phoenix dactylifera|dubas|red palm weevil',
    'health': r'blight|mildew|disease|pest|leaf curl|leaf spot|leafminer|fruit fly|dieback|chlorosis|yellowing|aphid|mite[s]?\b|wilt|nematode|rot\b|witches|whitefl|thrips|infestation|weed|borer|mosaic|plant health',
    'harvest': r'harvest|shelf.life|storage|ripening|fruit quality|bruis|fruit stor|post.harvest',
    'orchard': r'orchard|fruit|mango|pomegranate|citrus|lime\b|lemon|peach|apricot|olive|grape|figs?\b|apple|banana|date[s]?\b|papaya|guava|almond|pistachio|rose[s]?\b|jujube|sidr|coconut|tree[s]?\b',
    'crop': r'crop|yield|grower|arable|planting|agricultur|agronom|farm|greenhouse|hydroponic|cultivar|germination|maize|wheat|rice\b|onion|pepper|tomato|watermelon|potato|cucumber|legume|alfalfa|barley|lettuce|eggplant|vegetable|pulses|garlic|basil|mint|bean[s]?\b|pollinat|chickpea|sorghum|quinoa|safflower|sunflower|sesame|mustard|bee[s]?\b|honey|carrot|cabbage|cauliflower|spinach|okra|pea[s]?\b|peanut',
}
EXCLUDE = re.compile(r'withdrawn|retracted|corrigendum|erratum|correction to|editorial|retraction|retract[ei]|expression of concern|'
                     r'anti.cancer|medicinal|drug|pharmacol|patient|human health|clinical|cancer|tumou?r|diabet|\brats?\b|mouse|mice|'
                     r'\b(?:fish|cattle|lamb|goat|livestock|chicken|broiler|poultry|sheep|antibiotic|bovine|forensic|mosquito|tick|bee venom)\b|'
                     r'cytotoxic|mycotoxin|aflatoxin|inocul|virulence|transformation of|gene clon|gene editing|transgen|genome|molecular characteri|'
                     r'gain.of.function|virus(es)?\b|viral|pathogen|first report|first record|infection|antimicrobial|antibacterial|'
                     r'myceli|bacteri|antifungal|infection|strain[s]?\b|isolated|endophyt|sediment yield|oil spill|human|biocontrol|biological control|\bDNA|genomic|molecular|experimental infection|'
                     r'gene expression|isolation|cloning|in vitro|mutation|transmission|vector competence|recombinant|infectious|mycovirus|plasmid|phytoplasma|fungal isolate|\bDNA\b|\bRNA\b|toxin', re.I)


# OpenAlex institution IDs. Keep the original SQU collection first when articles
# have more than one institutional affiliation, without counting a paper twice.
PARTNERS = {'icba':'I4210160132','adafsa':'I4405271868','uaeu':'I201726411',
            'ku':'I176601375','sharjah':'I29891158','aus':'I199440890','fao':'I1320745970'}


# Read smaller collections first so a co-authored record never crowds out a
# country's entire bibliography. Membership is affiliation, not trial location.
PALM_COUNTRIES = ('BH', 'KW', 'QA', 'IQ', 'OM', 'AE', 'SA')
PALM_FILTER = ('institutions.country_code:{},primary_topic.subfield.id:1110|1111|1102|1109|1107|1106,'
               'title.search:date palm|phoenix dactylifera|date fruit|نخيل التمر,type:article,has_doi:true,is_retracted:false')
PALM_TITLE = re.compile(r'\b(?:date[ -]?(?:palms?|fruits?)|phoenix\s+dactylifera)\b|نخيل التمر', re.I)
PALM_EXCLUDE = re.compile(r'\b(?:red dates?|jujube|chinese dates?|fibers?|fibres?|concrete|wastewater|nanoparticles?|'
                          r'composites?|activated carbon|adsorption|rabbits?|animals?|milk|feeding|broilers?|'
                          r'beverage|yog[h]?urt|syrup|coffee|intake|juice|fermentation|cookies|bread|'
                          r'butter|flour|therapeutic|edible films?|functional food|biscuits?|drug|extracts?|'
                          r'antioxidants?|wastes?|residues?|by-products?|pits?|oil|dietary|inhibition|'
                          r'immune|toxicity|tissue culture|embryogenesis|micropropagation|palm pollen extract)\b'
                          r'|mycobi|genetic|microb|fungicid|biopesticide|pesticid|nematicid|insecticid|palm seed extract|'
                          r'callus|in silico|in-silico|hydrogel|polysaccharide|metabolomi|fingerprinting|marker-assisted|'
                          r'black scorch|bioactive|extraction|polyphenol|biochar production|anti-|phenolic|'
                          r'anticancer|oxidative|mice|rat model|therap|pharmac|toxicol|proteomi|transcriptom|'
                          r'حيوانات|المختبري|مستخلص|الدواجن|الفئران|بكتير|فطر|النانوي|الانسجة|الأنسجة', re.I)


def collect(path, institution='I47818738', *, palm=False):
    for p in range(1, 101):
        filters = PALM_FILTER.format(institution) if palm else FILTER.replace('I47818738', institution)
        params = dict(filter=filters, per_page=200, sort='publication_date:desc', select=SELECT, page=p)
        url = 'https://api.openalex.org/works?' + urllib.parse.urlencode(params)
        with urllib.request.urlopen(url, timeout=40) as response:
            payload = json.load(response)
        (path / f'{p}.json').write_text(json.dumps(payload))
        if p * 200 >= payload['meta']['count']:
            return
        time.sleep(1)
    raise ValueError('Pagination limit exceeded')


def clean(value):
    text = html.unescape(value or '')
    return ' '.join(re.sub('<[^>]*>', '', text).split())


def quote(value):
    return "'" + value.replace('\\', '\\\\').replace("'", "\\'") + "'"


def records(path, year, seen, group=''):
    count = json.loads((path / '1.json').read_text())['meta']['count']
    works = {}
    for i in range(1, (count+199)//200+1):
        for row in json.loads((path / f'{i}.json').read_text())['results']:
            works[row['id']] = row
    if len(works) != count:
        raise ValueError('Incomplete snapshot, fetch again')
    entries = []
    for id_, row in sorted(works.items()):
        title = clean(row['title'])
        doi = row['doi'].lower().removeprefix('https://doi.org/')
        published = int(row['publication_year'])
        if (not re.fullmatch(r'10\.\d{4,9}/[a-z0-9()._:/;-]+', doi) or not 1900 <= published <= year
                or not 15 <= len(title) <= 300 or EXCLUDE.search(title) or not re.fullmatch('https://openalex.org/W[0-9]+', id_)):
            continue
        subject = next((s for s, pattern in SUBJECTS.items() if re.search(r'\b(?:'+pattern+r')',title,re.I)), None)
        if group in PALM_COUNTRIES:
            if not PALM_TITLE.search(title) or PALM_EXCLUDE.search(title):
                continue
            subject = 'palm'
        journal = clean(((row.get('primary_location') or {}).get('source') or {}).get('display_name'))
        key = re.sub(r'\W+', '', title.casefold())
        if not subject or not journal or key in seen or doi in seen:
            continue
        if group and re.search(r'\b(cattle|ruminant|horses?|pastoral|poultry|veterinary|goats?|forage fish|resin|wound|ceramics?|aquaculture|protein intake|plastic waste|marine|livestock|coronavirus|zoonotic|organ transplant|human|legal|livelihoods of fishers|slaughter|fisheries|skin cancer|mammalian)\b', title, re.I):
            continue
        seen.update([key, doi])
        ref = id_.rsplit('/', 1)[1].lower()
        extra = ', ' + quote(group) if group else ''
        entries.append((-published, title, f"    '{ref}' => [{published}, {quote(subject)}, {quote(title)}, {quote(journal)}, {quote(doi)}{extra}],\n"))
    return entries


def save(entries, filename, label):
    if not entries:
        raise ValueError('Empty snapshot')
    output = Path(__file__).resolve().parents[1] / 'app' / filename
    output.write_text(f"<?php\n// OpenAlex CC0. {label} affiliation, article metadata only. Generated by ops/squ_index.py.\n"
                      "return [\n" + ''.join(line for _, _, line in sorted(entries)) + "];\n")
    print(f'{len(entries)} distinct research records')


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('directory', type=Path)
    parser.add_argument('--year', type=int, required=True)
    parser.add_argument('--fetch', action='store_true')
    parser.add_argument('--partners', type=Path, help='FAO and UAE institution page directories')
    parser.add_argument('--palms', type=Path, help='Date palm records by author affiliation in the GCC and Iraq')
    args = parser.parse_args()
    if args.palms and not args.partners:
        parser.error('--palms requires --partners for deduplication')
    if args.fetch:
        args.directory.mkdir(parents=True, exist_ok=True)
        collect(args.directory)
    seen = set()
    save(records(args.directory, args.year, seen), 'squ_index.php', 'SQU')
    if args.partners:
        partner_entries = []
        for group, institution in PARTNERS.items():
            path = args.partners / group
            if args.fetch:
                path.mkdir(parents=True, exist_ok=True)
                collect(path, institution)
            partner_entries.extend(records(path, args.year, seen, group))
        save(partner_entries, 'partner_index.php', 'FAO and UAE')

    if args.palms:
        palm_entries = []
        for country in PALM_COUNTRIES:
            path = args.palms / country
            if args.fetch:
                path.mkdir(parents=True, exist_ok=True)
                collect(path, country, palm=True)
            palm_entries.extend(records(path, args.year, seen, country))
        save(palm_entries, 'palm_index.php', 'GCC and Iraq date palm')
