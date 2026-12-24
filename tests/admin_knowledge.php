<?php
declare(strict_types=1);
(function () {
    $post = $_POST;
    $host = $_SERVER['HTTP_HOST']??'';
    $_SERVER['HTTP_HOST']='admin.thebidar.com:443';
    verify(bidar_admin_host(),'dedicated admin hostname');
    $_SERVER['HTTP_HOST']='admin.thebidar.com.example.org';
    verify(!bidar_admin_host(),'host suffix is not trusted');
    $_SERVER['HTTP_HOST']=$host;
    $uid = ins("INSERT INTO users (name,email,pass_hash,is_admin,created_at) VALUES (?,?,?,1,?)",['Editor','editor@example.org','fixture',now()]);
    $keys = fn()=>array_column(knowledge_records(),'ref');
    $initial = $keys();
    verify(in_array('garlic-white-rot',$initial,true) && in_array('well-irrigation',$initial,true)
        && in_array('olive-profile',$initial,true) && count(oman_crops())>=26,'Oman catalogue and protocols loaded on upgrade');
    foreach (knowledge_records() as $r) {
        if (!knowledge_source_url($r['url']) || !$r['text_ar'] || !$r['text_en']) throw new RuntimeException('Missing reference or translation');
    }
    verify(!knowledge_source_url('javascript:alert(1)') && !knowledge_source_url('https://token@example.org'),'unsafe links rejected');
    $base = ['title_ar'=>'تجربة','title_en'=>'Review example','slug'=>'check-plant','source_url'=>'https://example.org/source',
        'ai_ok'=>'1','body_en'=>'Inspect the leaves.','body_ar'=>'افحص الأوراق.'];
    $_POST = ['state'=>'draft']+$base;
    $ref = knowledge_save('protocol','',$uid);
    verify(!in_array($ref,$keys(),true) && !knowledge_visible(knowledge_meta('protocol',$ref)),'draft excluded from display and AI');
    $_POST = ['state'=>'published','revision'=>'1','source_url'=>'']+$base;
    rejected(fn()=>knowledge_save('protocol',$ref,$uid),'AI publication requires a source');
    $_POST['source_url']=$base['source_url'];
    knowledge_save('protocol',$ref,$uid);
    verify(in_array($ref,$keys(),true),'administrator can publish a reviewed protocol');
    rejected(fn()=>knowledge_save('protocol',$ref,$uid),'stale edits cannot overwrite another version');
    $_POST = ['state'=>'archived','revision'=>'2']+$base;
    knowledge_save('protocol',$ref,$uid);
    verify(!in_array($ref,$keys(),true),'archived protocol immediately leaves the reference pool');
    $_POST = ['state'=>'published','kind'=>'disease','crop'=>'mango','symptoms_en'=>'Leaves show marks','symptoms_ar'=>'علامات على الأوراق',
        'treatment_en'=>'Excluded treatment']+$base;
    $ref = knowledge_save('problem','',$uid);
    $item = array_column(knowledge_records(),null,'ref')[$ref];
    verify($item['crop']==='mango' && !str_contains($item['text_en'],'Excluded treatment'),'problem text excludes treatment fields');
    $_POST['state']='draft';
    $_POST['revision']='1';
    knowledge_save('problem',$ref,$uid);
    verify(!val('SELECT published FROM library WHERE slug=?',[$ref]) && !in_array($ref,$keys(),true),'withdrawing a disease removes public and assistant access');
    $_POST = ['state'=>'published','section'=>'profile','slug'=>'testspecies']+$base;
    $ref = knowledge_save('crop','',$uid);
    verify(isset(page_crops()['testspecies']) && in_array($ref,$keys(),true),'new published species appears in crop and assistant lists');
    $_POST['state']='archived';
    $_POST['revision']='1';
    knowledge_save('crop',$ref,$uid);
    seed_knowledge();
    verify(!isset(page_crops()['testspecies']) && count($initial)===count($keys()),'repeat seeding preserves edits and archives');
    $_POST = $post;
})();
