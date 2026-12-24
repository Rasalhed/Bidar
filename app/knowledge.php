<?php
declare(strict_types=1);

const KNOWLEDGE_VERSION = 1;

// Bidar's editorial summaries link to the service that describes the scope of each request.
function knowledge_protocols(): array
{
    return [
        'well-irrigation'=>['تصميم الري لمزرعة تعتمد على الآبار','Planning irrigation for a well-fed farm',
            'سجّل مصدر المياه وموضع الخزان والمضخة وفروق الارتفاع ومسارات الأنابيب المعروفة. اترك القياسات غير المعروفة فارغة. لطلب دراسة فنية وتصميم هندسي لشبكة الري الحديثة في مزرعة تروى بالآبار راجع خدمة الوزارة.',
            'Mark the well, tank, pump, changes in level and known pipe routes on your plan. Leave unknown measurements blank. For a technical study or engineering design for a modern irrigation system on a well-fed farm, see the Ministry service.',
            'https://gov.om/en/w/implement-modern-irrigation-systems-in-well-irrigated-farms'],
        'falaj-irrigation'=>['تخطيط الري بمياه الفلج','Planning irrigation with falaj water',
            'حدّد نقطة وصول مياه الفلج وسجّل أوقات الحصص الفعلية وإمكان التخزين. لا تفترض توفر المياه باستمرار. توضح خدمة الوزارة كيفية طلب دراسة شبكات الري الحديثة وإدارة الحقول في القرى التي تروى بالأفلاج.',
            'Mark where the falaj supplies the plot. Record the actual water turns and any storage. Avoid assuming a continuous supply. The Ministry describes design and field management studies for villages irrigated by aflaj.',
            'https://gov.om/en/w/develop-traditional-agricultural-systems-in-al-aflaj-villages'],
        'pest-report'=>['تسجيل الآفات والإبلاغ عنها','Recording and reporting pests',
            'حدّد موقع النبات وتاريخ الملاحظة وعدد النباتات المتأثرة وأرفق صوراً واضحة. اطلب تأكيد المختص قبل اتخاذ قرار العلاج. يعرض البند 13 في دليل سلطنة عُمان جهات الإبلاغ عن الآفات في المناطق الزراعية بحسب الموقع.',
            'Record the location, date and number of affected plants. Include clear photos and ask a specialist to confirm the cause before choosing a treatment. Item 13 in the Oman directory lists local contacts for reporting pests in agricultural areas.',
            'https://gov.om/en/emergency-numbers1'],
        'soil-results'=>['توثيق تحاليل التربة والنبات','Recording soil and plant test results',
            'اكتب تاريخ التحليل وموقع العينة والوحدات كما تظهر في التقرير واحتفظ بالأصل. لا تعتبر القيم المفقودة صفراً. خدمة الوزارة المرتبطة هنا لتحليل عينات التربة والنبات لأغراض البحث العلمي الزراعي. تحقّق من الأهلية قبل تقديم الطلب.',
            'Keep the original report. Record the test date, location and units exactly as reported. A missing measurement is unknown. The linked Ministry service covers soil and plant analysis for agricultural research. Check eligibility before applying.',
            'https://gov.om/en/w/analyze-samples-for-agricultural-scientific-research'],
    ];
}

function knowledge_source_url(string $url): bool
{
    return strlen($url)<=2048 && str_starts_with($url,'https://') && filter_var($url,FILTER_VALIDATE_URL)
        && !str_contains($url,'\\') && parse_url($url,PHP_URL_USER)===null;
}

// Run inside the schema migration lock and transaction. Never overwrite an existing local edition.
function seed_knowledge(): void
{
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
    foreach (oman_library() as $slug=>[$crop,$kind,$ar,$en,$sy,$ca,$pr,$tr]) {
        if (val('SELECT id FROM library WHERE slug=?',[$slug])) continue;
        q('INSERT INTO library (slug,crop,kind,name_ar,name_en,symptoms_ar,symptoms_en,causes_ar,causes_en,prevention_ar,prevention_en,treatment_ar,treatment_en,created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[$slug,$crop,$kind,$ar,$en,...$sy,...$ca,...$pr,...$tr,now()]);
        $register('problem',$slug,$crop,oman_source('library',$slug)['url']);
    }
    foreach (knowledge_protocols() as $ref=>[$ar,$en,$bodyAr,$bodyEn,$url]) {
        if (!val("SELECT ref FROM knowledge_items WHERE entry_type='protocol' AND ref=?",[$ref])) {
            $register('protocol',$ref,'',$url,$ar,$en,$bodyAr,$bodyEn);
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
    return one('SELECT * FROM knowledge_items WHERE entry_type=? AND ref=?',[$type,$ref]) ?? [];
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
    if (empty($meta['editor_id']) && $meta['entry_type']!=='protocol') {
        $s = $meta['entry_type']==='crop' ? oman_source('crop',$meta['crop']) : oman_source('library',$meta['ref']);
        if ($s && $s['url']===$url) $label = L($s['ar'],$s['en']);
    }
    return '<p class="small"><a class="link" target="_blank" rel="noopener noreferrer" href="'.e($url).'">'
        .e(L('المصدر','Source')).' · <bdi>'.e($label).'</bdi> ↗</a></p>';
}

// Public catalogue and administrator screens resolve the same content. The existing tables
// remain the single copy of plant and disease text. Metadata controls publication and AI use.
function knowledge_entries(string $type): array
{
    $meta = array_column(all('SELECT * FROM knowledge_items WHERE entry_type=?',[$type]),null,'ref');
    if ($type==='protocol') return $meta;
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
    foreach (['problem','crop','protocol'] as $type) foreach (knowledge_entries($type) as $r) {
        if (!knowledge_visible($r) || !$r['ai_ok'] || !knowledge_source_url($r['source_url'])) continue;
        $item = ['type'=>$type,'ref'=>$r['ref'],'crop'=>$r['crop'],'url'=>$r['source_url']];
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
    page(L('بروتوكولات الحديقة','Garden protocols'),view('protocols',compact('items')));
}
