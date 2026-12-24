<?php
declare(strict_types=1);

(function () {
    $old=$_POST;
    $papers=paper_index();
    $all=knowledge_records();
    $notes=research_notes();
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
