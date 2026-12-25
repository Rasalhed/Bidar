<?php
declare(strict_types=1);

const KNOWLEDGE_VERSION = 5;

require_once __DIR__.'/research.php';

// Load the seed collections only during upgrades and when displaying their citations.
function study_notes(): array
{
    require_once __DIR__.'/knowledge_water.php';
    require_once __DIR__.'/knowledge_harvest.php';
    $notes = water_research();
    $crops = ['pomegranate'=>'pomegranate','palm'=>'date','date'=>'date','olive'=>'olive',
        'apricot'=>'apricot','tomato'=>'tomato','cucumber'=>'cucumber','soilless'=>'cucumber'];
    foreach ($notes as $ref=>$row) $notes[$ref][5] = $crops[explode('-',$ref)[1]] ?? '';
    require_once __DIR__.'/knowledge_emirates_water.php';
    require_once __DIR__.'/knowledge_emirates_crops.php';
    return $notes + harvest_research() + emirates_water_research() + emirates_crop_research() + palm_material()['research'];
}

function study_citation(array $meta): array
{
    $ref=$meta['ref'];
    if (str_starts_with($ref,'palm-')) {
        $data=palm_material();
        $row=$data[$meta['entry_type']==='protocol'?'protocols':'research'][$ref]??null;
        return $row && $row[4]===$meta['source_url'] ? $data['citations'][$ref] : [];
    }
    if ($meta['entry_type']==='research') {
        static $notes;
        if (!isset($notes)) {
            require_once __DIR__.'/knowledge_water.php';
            require_once __DIR__.'/knowledge_harvest.php';
            require_once __DIR__.'/knowledge_emirates_water.php';
            require_once __DIR__.'/knowledge_emirates_crops.php';
            $notes=water_citations()+harvest_citations()+emirates_water_citations()+emirates_crop_citations();
        }
        static $noteUrls;
        $noteUrls ??= array_map(static fn($row)=>$row[4],study_notes());
        return isset($notes[$ref]) && $noteUrls[$ref]===$meta['source_url'] ? $notes[$ref] : [];
    }
    if ($meta['entry_type']==='protocol' && (str_starts_with($ref,'fao-') || str_starts_with($ref,'uae-guide-'))) {
        static $guides, $chapters;
        if (!isset($guides)) {
            require_once __DIR__.'/knowledge_fao_field.php';
            require_once __DIR__.'/knowledge_fao_water.php';
            require_once __DIR__.'/knowledge_emirates_guides.php';
            $guides=fao_water_protocols()+fao_field_protocols()+emirates_protocols();
            $chapters=fao_field_citations()+emirates_protocol_citations();
        }
        if (!isset($guides[$ref]) || $guides[$ref][4]!==$meta['source_url']) return [];
        return $chapters[$ref] ?? array_slice($guides[$ref],6,2);
    }
    if ($meta['entry_type']==='problem' && str_starts_with($meta['ref'],'study-')) {
        require_once __DIR__.'/knowledge_plant_health.php';
        static $studyUrls, $citations;
        $studyUrls ??= array_map(static fn($row)=>$row[0],research_problems());
        $citations ??= research_problem_citations();
        return isset($citations[$ref]) && $studyUrls[$ref]===$meta['source_url'] ? $citations[$ref] : [];
    }
    return [];
}

// Bidar's editorial summaries link to the service that describes the scope of each request.
function knowledge_protocols(): array
{
    return [
        'well-irrigation'=>['تصميم الري لمزرعة تعتمد على الآبار','Planning irrigation for a well-fed farm',
            'سجّل مصدر المياه وموضع الخزان والمضخة وفروق الارتفاع ومسارات الأنابيب المعروفة. اترك القياسات غير المعروفة فارغة. لطلب دراسة فنية وتصميم هندسي لشبكة الري الحديثة في مزرعة تروى بالآبار راجع الخدمة الحكومية.',
            'Mark the well, tank, pump, changes in level and known pipe routes on your plan. Leave unknown measurements blank. For a technical study or engineering design for a modern irrigation system on a well-fed farm, see the linked public service.',
            'https://gov.om/en/w/implement-modern-irrigation-systems-in-well-irrigated-farms'],
        'falaj-irrigation'=>['تخطيط الري بمياه الفلج','Planning irrigation with falaj water',
            'حدّد نقطة وصول مياه الفلج وسجّل أوقات الحصص الفعلية وإمكان التخزين. لا تفترض توفر المياه باستمرار. توضح الخدمة الحكومية كيفية طلب دراسة شبكات الري الحديثة وإدارة الحقول في القرى التي تروى بالأفلاج.',
            'Mark where the falaj supplies the plot. Record the actual water turns and any storage. Avoid assuming a continuous supply. The linked public service describes design and field management studies for villages irrigated by aflaj.',
            'https://gov.om/en/w/develop-traditional-agricultural-systems-in-al-aflaj-villages'],
        'pest-report'=>['تسجيل الآفات والإبلاغ عنها','Recording and reporting pests',
            'حدّد موقع النبات وتاريخ الملاحظة وعدد النباتات المتأثرة وأرفق صوراً واضحة. اطلب تأكيد المختص قبل اتخاذ قرار العلاج. يعرض البند 13 في دليل سلطنة عُمان جهات الإبلاغ عن الآفات في المناطق الزراعية بحسب الموقع.',
            'Record the location, date and number of affected plants. Include clear photos and ask a specialist to confirm the cause before choosing a treatment. Item 13 in the Oman directory lists local contacts for reporting pests in agricultural areas.',
            'https://gov.om/en/emergency-numbers1'],
        'soil-results'=>['توثيق تحاليل التربة والنبات','Recording soil and plant test results',
            'اكتب تاريخ التحليل وموقع العينة والوحدات كما تظهر في التقرير واحتفظ بالأصل. لا تعتبر القيم المفقودة صفراً. الخدمة الحكومية المرتبطة هنا لتحليل عينات التربة والنبات لأغراض البحث العلمي الزراعي. تحقّق من الأهلية قبل تقديم الطلب.',
            'Keep the original report. Record the test date, location and units exactly as reported. A missing measurement is unknown. The linked public service covers soil and plant analysis for agricultural research. Check eligibility before applying.',
            'https://gov.om/en/w/analyze-samples-for-agricultural-scientific-research'],
    ];
}

function knowledge_source_url(string $url): bool
{
    return strlen($url)<=2048 && str_starts_with($url,'https://') && filter_var($url,FILTER_VALIDATE_URL)
        && !str_contains($url,'\\') && parse_url($url,PHP_URL_USER)===null;
}

// The original palm profile repeated a pest note. Match both seed texts and
// the citation so even an unversioned local edit survives the upgrade.
const DATE_PROFILE_V4 = [
    'قد تبقى الثمار البنية الجافة معلّقة في العذق عند الإصابة بحشرة الحميرة. سجّل حالة الثمار وحالة السعف كلّاً على حدة، وصوّر العذق كاملاً قبل تصوير الثمار عن قرب.',
    'With lesser date moth damage, brown, dry dates can remain attached to the bunch. Record fruit and frond symptoms separately and include a whole-bunch view with close-ups.'
];

function upgrade_date_profile(): void
{
    $profile=one("SELECT id,body_ar,body_en FROM crop_sections WHERE crop='date' AND section='profile'");
    if (!$profile || [$profile['body_ar'],$profile['body_en']]!==DATE_PROFILE_V4) return;
    $now=now();
    $updated=q("UPDATE knowledge_items SET source_url=?,revision=revision+1,updated_at=?
        WHERE entry_type='crop' AND ref='date-profile' AND state='published'
        AND editor_id=0 AND revision=1 AND source_url=?",
        [oman_source('crop','date')['url'],$now,oman_references()['moth'][0]]);
    if ($updated->rowCount()) {
        // Reviews apply to the previous text only.
        q('UPDATE crop_sections SET body_ar=?,body_en=?,reviewed_by=0,updated_at=? WHERE id=?',
            [...oman_crop_sections()['date']['profile'],$now,$profile['id']]);
    }
}

// Run inside the schema migration lock and transaction. Never overwrite an existing local edition.
function seed_knowledge(): void
{
    upgrade_date_profile();
    $register = static function ($type,$ref,$crop,$url,$ar='',$en='',$bodyAr='',$bodyEn='') {
        if (!knowledge_source_url($url)) throw new LogicException('Missing catalogue source for '.$ref);
        q("INSERT INTO knowledge_items (entry_type,ref,crop,title_ar,title_en,body_ar,body_en,source_url,state,ai_ok,updated_at)
            VALUES (?,?,?,?,?,?,?,?,'published',1,?)",[$type,$ref,$crop,$ar,$en,$bodyAr,$bodyEn,$url,now()]);
    };
    foreach (oman_crop_sections() as $crop=>$sections) foreach ($sections as $section=>[$ar,$en]) {
        if (val('SELECT id FROM crop_sections WHERE crop=? AND section=?',[$crop,$section])) continue;
        q('INSERT INTO crop_sections (crop,section,body_ar,body_en,updated_at) VALUES (?,?,?,?,?)',[$crop,$section,$ar,$en,now()]);
        $register('crop',$crop.'-'.$section,$crop,oman_source('crop',$crop)['url']);
    }
    require_once __DIR__.'/knowledge_species.php';
    foreach (more_species() as $crop=>[$ar,$en,$source,$bodyAr,$bodyEn]) {
        if (val("SELECT id FROM crop_sections WHERE crop=? AND section='profile'",[$crop])) continue;
        q("INSERT INTO crop_sections (crop,section,body_ar,body_en,updated_at) VALUES (?,'profile',?,?,?)",[$crop,$bodyAr,$bodyEn,now()]);
        $register('crop',$crop.'-profile',$crop,$source,$ar,$en);
    }
    unset($GLOBALS['knowledge_species']);
    require_once __DIR__.'/knowledge_orchard.php';
    require_once __DIR__.'/knowledge_plant_health.php';
    $problems = [];
    foreach (oman_library() as $ref=>$fields) $problems[$ref]=[oman_source('library',$ref)['url'],...$fields];
    foreach ($problems+orchard_problems()+research_problems() as $slug=>[$source,$crop,$kind,$ar,$en,$sy,$ca,$pr,$tr]) {
        if (val('SELECT id FROM library WHERE slug=?',[$slug])) continue;
        q('INSERT INTO library (slug,crop,kind,name_ar,name_en,symptoms_ar,symptoms_en,causes_ar,causes_en,prevention_ar,prevention_en,treatment_ar,treatment_en,created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[$slug,$crop,$kind,$ar,$en,...$sy,...$ca,...$pr,...$tr,now()]);
        $register('problem',$slug,$crop,$source);
    }
    require_once __DIR__.'/knowledge_field.php';
    require_once __DIR__.'/knowledge_orchard_care.php';
    require_once __DIR__.'/knowledge_irrigation.php';
    require_once __DIR__.'/knowledge_fao_water.php';
    require_once __DIR__.'/knowledge_fao_field.php';
    require_once __DIR__.'/knowledge_emirates_guides.php';
    $protocols = knowledge_protocols()+field_protocols()+orchard_protocols()+irrigation_protocols()
        +fao_water_protocols()+fao_field_protocols()+emirates_protocols()+palm_material()['protocols'];
    foreach (['protocol'=>$protocols,'research'=>study_notes()] as $type=>$items) {
        $existing = array_flip(array_column(all('SELECT ref FROM knowledge_items WHERE entry_type=?',[$type]),'ref'));
        foreach ($items as $ref=>$item) {
            if (isset($existing[$ref])) continue;
            [$ar,$en,$bodyAr,$bodyEn,$source]=$item;
            $register($type,$ref,$item[5]??'',$source,$ar,$en,$bodyAr,$bodyEn);
        }
    }
}

function knowledge_species(): array
{
    if (!isset($GLOBALS['knowledge_species'])) {
        $extra = [];
        foreach (all("SELECT crop,title_ar,title_en FROM knowledge_items WHERE entry_type='crop' AND state='published' AND title_en<>'' AND title_ar<>''") as $r) {
            $extra[$r['crop']] = [$r['title_ar'],$r['title_en']];
        }
        $GLOBALS['knowledge_species'] = $extra;
    }
    return $GLOBALS['knowledge_species'];
}

function knowledge_meta(string $type,string $ref): array
{
    return one(knowledge_meta_sql().' AND k.ref=?',[$type,$ref]) ?? [];
}

function knowledge_meta_sql(): string
{
    return 'SELECT k.*, r.reviewer, r.reviewed_at FROM knowledge_items k LEFT JOIN knowledge_reviews r
        ON k.entry_type=r.entry_type AND k.ref=r.ref AND k.revision=r.revision WHERE k.entry_type=?';
}

function knowledge_visible(array $meta): bool
{
    return ($meta['state']??'published')==='published';
}

function knowledge_source(array $meta): string
{
    $url = $meta['source_url']??'';
    if (!knowledge_source_url($url)) return '';
    $label = parse_url($url,PHP_URL_HOST);
    $citation = study_citation($meta);
    if ($citation) $label = $citation[0].($citation[1] ? ' ('.$citation[1].')' : '');
    elseif ($label==='squ.elsevierpure.com') $label=L('جامعة السلطان قابوس','Sultan Qaboos University');
    elseif (empty($meta['editor_id']) && in_array($meta['entry_type'],['problem','crop'],true)) {
        $s = $meta['entry_type']==='crop' ? oman_source('crop',$meta['crop']) : oman_source('library',$meta['ref']);
        if ($s && $s['url']===$url) $label = L($s['ar'],$s['en']);
    }
    $status = '';
    if (!empty($meta['reviewer'])) {
        $status = '<p class="small">'.e(sprintf(L('راجع هذا الإصدار %s · %s','This edition reviewed by %s · %s'),
            $meta['reviewer'],date('Y-m-d',(int)$meta['reviewed_at']))).'</p>';
    } elseif (in_array($meta['entry_type'],['protocol','research'],true)) {
        $status = '<p class="small muted">'.e(L('ملخّص بيدار · بانتظار مراجعة مختص','Bidar summary · Awaiting specialist review')).'</p>';
    }
    $collection=source_collection($url);
    if (in_array($collection,['saudi','iraq','kuwait','qatar','bahrain'],true)) {
        $status.='<p class="small muted">'.e(research_collections()[$collection]).' · '.e(L(
            'قارن الصنف ومرحلة الإثمار والمناخ والملوحة بظروف مزرعتك في عُمان.',
            'Compare cultivar, fruit stage, climate and salinity with your orchard in Oman.')).'</p>';
    } elseif ($collection==='uae') {
        $status.='<p class="small muted">'.e(L('مرجع إماراتي · قارن المناخ والارتفاع وملوحة الماء وطريقة الزراعة بظروف موقعك في عُمان.',
            'UAE reference · Compare climate, elevation, water salinity and growing system with your site in Oman.')).'</p>';
    } elseif ($collection==='fao') {
        $status.='<p class="small muted">'.e(L('مرجع من الفاو · تحقّق من ملاءمة الأمثلة لظروف مزرعتك.','FAO reference · Check that the examples apply to your plot.')).'</p>';
    }
    if (str_ends_with((string)parse_url($url,PHP_URL_HOST),'.edu')) {
        $status .= '<p class="small muted">'.e(L('إرشاد من خارج عُمان. تحقّق محلياً من ملاءمته ومن وجود الآفة.','International guidance. Confirm local conditions and any suspected pest in Oman.')).'</p>';
    }
    return $status.'<p class="small"><a class="link" target="_blank" rel="noopener noreferrer" href="'.e($url).'">'
        .'<span class="source-label">'.e(L('المصدر','Source')).' · <bdi>'.e($label).'</bdi> ↗</span></a></p>';
}

// Public catalogue and administrator screens resolve the same content. The existing tables
// remain the single copy of plant and disease text. Metadata controls publication and AI use.
function knowledge_entries(string $type): array
{
    $meta = array_column(all(knowledge_meta_sql(),[$type]),null,'ref');
    if (in_array($type,['protocol','research'],true)) return $meta;
    $rows = $type==='problem' ? all('SELECT * FROM library ORDER BY name_en') : all('SELECT * FROM crop_sections ORDER BY crop,section');
    $out = [];
    foreach ($rows as $r) {
        $ref = $type==='problem' ? $r['slug'] : $r['crop'].'-'.$r['section'];
        $m = $meta[$ref] ?? [];
        $r += $m + ['entry_type'=>$type,'ref'=>$ref,'source_url'=>'','revision'=>0,'state'=>'published','ai_ok'=>0];
        if ($type==='problem') {
            $r['title_ar']=$r['name_ar'];
            $r['title_en']=$r['name_en'];
            if (!$r['published']) $r['state']=($m['state']??'')==='archived'?'archived':'draft';
        } else {
            $pair = crops()[$r['crop']] ?? [$r['crop'],$r['crop']];
            $r['title_ar'] = ($r['title_ar']??'') ?: $pair[0];
            $r['title_en'] = ($r['title_en']??'') ?: $pair[1];
        }
        $out[$ref] = $r;
    }
    return $out;
}

// Never pass draft entries, free-form treatment text or member records to the provider.
function knowledge_records(): array
{
    $list = [];
    foreach (['problem','crop','protocol','research'] as $type) foreach (knowledge_entries($type) as $r) {
        if (!knowledge_visible($r) || !$r['ai_ok'] || !knowledge_source_url($r['source_url'])) continue;
        $item = ['type'=>$type,'ref'=>$r['ref'],'crop'=>$r['crop'],'url'=>$r['source_url'],
            'collection'=>source_collection($r['source_url']),
            'reviewed'=>!empty($r['reviewer']) || !empty($r['reviewed_by']),
            'international'=>str_ends_with((string)parse_url($r['source_url'],PHP_URL_HOST),'.edu')];
        foreach (['ar','en'] as $l) {
            $item['title_'.$l] = $r['title_'.$l];
            if ($type==='crop' && $r['section']!=='profile') {
                $item['title_'.$l] .= ' · '.(sec_names($l)[$r['section']] ?? $r['section']);
            }
            $item['text_'.$l] = $type==='problem' ? trim(implode(' ',[$r['symptoms_'.$l],$r['causes_'.$l],$r['prevention_'.$l]])) : (string)$r['body_'.$l];
        }
        $list[] = $item;
    }
    return $list;
}

function h_protocols(): void
{
    $items = array_filter(knowledge_entries('protocol'),'knowledge_visible');
    $focus=qs('ref');
    if ($focus!=='' && !isset($items[$focus])) { not_found(); return; }
    if ($focus!=='') $items=[$focus=>$items[$focus]];
    $crop=isset(page_crops()[qs('crop')])?qs('crop'):'';
    $s=mb_substr(qs('s'),0,100);
    $terms=research_terms($s);
    $scope=isset(research_collections()[qs('scope')])?qs('scope'):'';
    $items=array_filter($items,static fn($r)=>in_research_scope(source_collection($r['source_url']),$scope) && (!$crop || !$r['crop'] || $r['crop']===$crop)
        && research_note_matches($r,$terms));
    if ($crop) uasort($items,static fn($a,$b)=>($b['crop']===$crop)<=>($a['crop']===$crop));
    page(L('بروتوكولات الحديقة','Garden protocols'),view('protocols',compact('items','crop','s','scope')));
}
