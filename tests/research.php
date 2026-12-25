<?php
declare(strict_types=1);

(function () {
    $old=$_POST;
    $papers=paper_index();
    $all=knowledge_records();
    $notes=research_notes();
    $byRef=array_column($all,null,'ref');
    $profile=$byRef['date-profile'];
    verify(str_contains($profile['text_en'],'Phoenix dactylifera') && str_contains($profile['text_ar'],'نخلة التمر')
        && !str_contains($profile['text_en'],'moth') && $profile['collection']==='fao'
        && $byRef['lesser-date-moth']['type']==='problem' && $byRef['lesser-date-moth']['crop']==='date',
        'the date palm profile introduces the palm and the lesser moth stays in the pest library');
    $localized=array_map(fn($l)=>tr_text($profile['text_en'],$l),['en','bn','hi','ur']);
    verify(count(array_unique($localized))===4,'the new palm profile is translated in each additional language');
    db()->beginTransaction();
    try {
        $read=static fn()=>knowledge_entries('crop')['date-profile'];
        q("UPDATE knowledge_items SET source_url=?,revision=1,editor_id=0 WHERE entry_type='crop' AND ref='date-profile'",
            [oman_references()['moth'][0]]);
        q("UPDATE crop_sections SET body_ar=?,body_en='Local introduction' WHERE crop='date' AND section='profile'",[DATE_PROFILE_V4[0]]);
        upgrade_date_profile();
        verify($read()['body_en']==='Local introduction','the palm upgrade leaves local edits intact');
        q("UPDATE crop_sections SET body_en=?,reviewed_by=1 WHERE crop='date' AND section='profile'",[DATE_PROFILE_V4[1]]);
        upgrade_date_profile();
        $updated=$read();
        verify($updated['body_en']===$profile['text_en'] && $updated['body_ar']===$profile['text_ar']
            && $updated['source_url']===$profile['url'] && !$updated['reviewed_by'] && (int)$updated['revision']===2,
            'the old moth profile upgrades with its new citation and requires fresh review');
    } finally {
        db()->rollBack();
    }
    $counts=array_count_values(array_column($all,'type'));
    verify(count($papers)>=550 && count($papers)===count(array_unique(array_column($papers,4)))
        && count($notes)>=100 && $counts['research']>=65 && $counts['problem']>=95 && $counts['protocol']>=55
        && $counts['crop']>=58,'expanded bilingual collections and distinct research bibliography');
    foreach ($papers as $ref=>[$year,$topic,$title,$journal,$doi]) {
        if (!preg_match('/^w[0-9]+$/D',$ref) || !isset(paper_topics()[$topic]) || !$journal || !$title || $year<1900
            || !preg_match('~^10\\.\\d{4,9}/[a-z0-9()._:/;-]+$~D',$doi)) throw new RuntimeException('Invalid paper '.$ref);
    }
    foreach ($all as $row) {
        if ($row['crop']!=='' && !isset(crops()[$row['crop']])) throw new RuntimeException('Unknown crop '.$row['crop']);
        if ($row['type']==='paper') throw new RuntimeException('Bibliography leaked into model context');
    }
    $bySource=array_count_values(array_map('paper_collection',$papers));
    verify($bySource['squ']>=600 && $bySource['uae']>=800 && $bySource['fao']>=650,
        'SQU, UAE and FAO bibliography coverage after deduplication');
    $countBySource=[];
    foreach ($notes as $note) {
        if (!preg_match('/^(uae|fao)-/',$note['ref'],$m)) continue;
        $source=source_collection($note['source_url']);
        if ($source!==$m[1] || !study_citation($note) || !$note['body_ar'] || !$note['body_en']) {
            throw new RuntimeException('Missing regional text or citation '.$note['ref']);
        }
        $countBySource[$source]=($countBySource[$source]??0)+1;
    }
    verify($countBySource['uae']>=75 && $countBySource['fao']>=53 && !source_collection('https://example.ae/unverified'),
        'regional guides and notes retain their original sources and both languages');
    foreach (['FAO drip irrigation','الفاو الري بالتنقيط'] as $question) {
        $drip=knowledge_select($all,$question,[],'chat');
        verify(in_array('fao-water-drip-layout',array_column($drip,'ref'),true)
            && !array_diff(array_column($drip,'collection'),['fao'])
            && !in_array('fao-water-sprinkler',array_column($drip,'ref'),true),'FAO drip query uses applicable manual chapters');
    }
    foreach (['UAE research on date palm water use','ملوحة مياه الري للنخيل في الإمارات'] as $question) {
        $palm=knowledge_select($all,$question,[],'chat');
        verify(($palm[0]['crop']??'')==='date' && !array_diff(array_column($palm,'collection'),['uae'])
            && knowledge_facts($palm)[0]['collection']==='uae','regional irrigation question selects relevant palm research');
    }
    verify(!knowledge_select($all,'FAO',[],'chat') && !knowledge_select($all,'what is ICBA?',[],'chat'),
        'institution name alone cannot justify a field recommendation');
    $saved=paper_suggestions('FAO research on irrigation');
    preg_match_all('~href="https://doi.org/([^"]+)"~',$saved,$found);
    $faos=array_column(array_filter($papers,fn($p)=>paper_collection($p)==='fao'),4);
    verify($found[1] && !array_diff(array_map('html_entity_decode',$found[1]),$faos),
        'further reading honours an explicit affiliation filter');
    $datePapers=array_filter($papers,'date_paper');
    $regional=[];
    foreach ($notes as $note) {
        if (!str_starts_with($note['ref'],'palm-')) continue;
        $country=PALM_COLLECTIONS[strtoupper(explode('-',$note['ref'])[1])];
        if ($note['crop']!=='date' || !in_research_scope(source_collection($note['source_url']),$country)
            || !$note['body_ar'] || !$note['body_en'] || !study_citation($note)
            || study_citation(['source_url'=>'https://example.org/new-edition']+$note)) {
            throw new RuntimeException('Invalid date palm source or scope '.$note['ref']);
        }
        $regional[$country]=($regional[$country]??0)+1;
    }
    verify(count($datePapers)>=590 && array_sum($regional)>=72 && min($regional)>=4
        && !array_diff(PALM_COLLECTIONS,array_keys($regional))
        && !array_diff(PALM_COLLECTIONS,array_map('paper_collection',$datePapers)),
        'palm field evidence and separate paper records cover six GCC countries and Iraq');
    verify(research_matches('Barhee dates and fruit set',research_terms('البرحي'))
        && research_matches('نخيل الخنيزي',research_terms('Khinaizi'))
        && !requested_collections('ما قطر الأنبوب في شبكة الري؟'), 'cultivar spellings and Arabic pipe diameter');
    foreach ([
        'Barhee pollination in Iraq'=>'palm-iq-barhi-pollination',
        'ما أفضل موعد لتلقيح البرحي في البصرة؟'=>'palm-iq-barhi-pollination',
        'ري نخيل السكري في السعودية'=>'palm-sa-sukkari-well',
        'دراسة التنقيط للخضراوي في قطر'=>'palm-qa-khadrawi-drip',
        'Kuwait Siwi water use'=>'palm-kw-variety-water',
        'Oman Mabsali dates for Tabsil'=>'palm-om-mabsali',
    ] as $question=>$expected) {
        $set=knowledge_select($all,$question,['grape'],'chat');
        verify(($set[0]['ref']??'')===$expected,'regional palm references match cultivar and task '.$expected);
    }
    $comparison=knowledge_select($all,'Khalas irrigation studies in Saudi Arabia and Bahrain',[],'chat');
    verify(count($comparison)<=6 && !array_diff(['saudi','bahrain'],array_column(array_slice($comparison,0,2),'collection'))
        && !array_diff(array_column($comparison,'collection'),['saudi','bahrain']),
        'cross-country queries surface evidence from each named date region');
    $terms=research_terms('ملوحة النخيل');
    verify(research_matches('Salinity in date palms',$terms) && !research_matches('Salinity of wheat',$terms)
        && research_matches('Tomato quality in Oman',research_terms('طماطم')),'Arabic crop and salinity search in paper metadata');
    $links=research_paper_links($papers,$notes);
    verify(count($links)>=10 && !array_diff($links,array_keys($notes)),'institutional pages and DOI listings link to the same published note');
    $ref=array_key_first($papers);
    $uid=(int)val('SELECT id FROM users WHERE is_admin=1 LIMIT 1');
    rejected(fn()=>paper_visibility('bad-id',true,$uid),'unknown paper rejected');
    paper_visibility($ref,true,$uid);
    verify(isset(paper_hidden()[$ref]) && count(knowledge_records())===count($all),'hide a paper independently of approved notes');
    paper_visibility($ref,false,$uid);
    verify(!isset(paper_hidden()[$ref]),'restore a hidden paper');
    $saiq='harvest-saiq-pomegranate';
    foreach (['Which pomegranate cultivar in Saiq?','ما أفضل صنف رمان في سيق؟'] as $query) {
        $top=knowledge_select($all,$query,['banana'],'chat');
        verify(($top[0]['ref']??'')===$saiq && !in_array('banana',array_column($top,'crop'),true),'Saiq cultivar research outranks unrelated plants in the inventory');
    }
    $sources=knowledge_select($all,'uneven drippers on a terrace',[],'chat');
    verify(in_array('irrigation-emitter',array_column($sources,'ref'),true) && !array_filter(array_column($sources,'crop')),
        'general drip questions avoid irrelevant crop guidance');
    $refs= garden_plan_references(['species'=>'apple','town'=>'Saiq','elevation_m'=>1950,'latest_observation'=>['moisture'=>'standing']]);
    verify(in_array('irrigation-standing',array_column($refs,'ref'),true) && !in_array('falaj-irrigation',array_column($refs,'ref'),true),
        'planning accounts for standing water without assuming falaj supply');
    verify(str_contains(paper_suggestions('Find SQU studies of date palm salinity'),'https://doi.org/')
        && paper_suggestions('How should I water it?')==='','research links are offered separately on request');
    $base=['state'=>'published','title_en'=>'Study note','title_ar'=>'ملخص دراسة','body_en'=>'Site-specific comparison',
        'body_ar'=>'مقارنة في موقع محدد','slug'=>'study-edition','ai_ok'=>'1','source_url'=>'https://example.org/record'];
    $_POST=['source_url'=>'']+$base;
    rejected(fn()=>knowledge_save('research','',$uid),'published research must cite a source');
    $_POST=$base;
    $ref=knowledge_save('research','',$uid);
    $_POST=['reviewer'=>'Test Specialist','revision'=>'1'];
    rejected(fn()=>record_review('research',$ref,$uid),'explicit confirmation required for specialist credit');
    $_POST['confirmed']='1';
    record_review('research',$ref,$uid);
    $record=array_column(knowledge_records(),null,'ref')[$ref];
    verify(knowledge_facts([$record])[0]['specialist_reviewed'] && !str_contains(garden_json(knowledge_facts([$record])),'Test Specialist'),
        'only review status goes to the assistant');
    $_POST=['revision'=>'1','body_en'=>'Updated finding']+$base;
    knowledge_save('research',$ref,$uid);
    $new=knowledge_meta('research',$ref);
    verify(!$new['reviewer'] && $new['body_en']==='Updated finding','editing research removes previous review');
    $_POST=['reviewer'=>'Test Specialist','revision'=>'1','confirmed'=>'1'];
    rejected(fn()=>record_review('research',$ref,$uid),'stale review rejected');
    $_POST=['revision'=>'2','state'=>'archived']+$base;
    knowledge_save('research',$ref,$uid);
    set_setting('knowledge_v','1');
    ensure_schema();
    verify(!isset(research_notes()[$ref]) && count(knowledge_records())===count($all)
        && !in_array($ref,array_column(knowledge_records(),'ref'),true),'repeat upgrade preserves archives and AI visibility');
    $_POST=$old;
})();
