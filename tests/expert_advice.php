<?php
declare(strict_types=1);

(function () {
    $server=$_SERVER;
    $lang=$GLOBALS['LANG'] ?? 'ar';
    foreach (['expert.thebidar.com'=>true,'EXPERT.THEBIDAR.COM:443'=>true,'admin.thebidar.com'=>false,
              'thebidar.com'=>false,'expert.thebidar.com.invalid'=>false] as $host=>$expected) {
        $_SERVER['HTTP_HOST']=$host;
        verify(bidar_expert_host()===$expected,'expert portal selects the correct host for '.$host);
    }
    $_SERVER=$server;
    foreach ([0,1] as $publish) {
        ins('INSERT INTO guides (slug,topic,title_ar,title_en,published,created_at) VALUES (?,?,?,?,?,?)',
            ['trial-reading-'.$publish,'care','دليل التجربة','A test guide',$publish,now()]);
        ins('INSERT INTO library (slug,crop,name_ar,name_en,published,created_at) VALUES (?,?,?,?,?,?)',
            ['trial-insect-'.$publish,'mango','تجربة حشرة','A test insect',$publish,now()]);
    }
    foreach (['ar','en'] as $locale) {
        $GLOBALS['LANG']=$locale;
        $groups=expert_reading_groups();
        $paths=array_column(array_merge(...array_values(array_column($groups,'items'))),0);
        verify(in_array('/guides/trial-reading-1',$paths,true) && !in_array('/guides/trial-reading-0',$paths,true)
            && in_array('/library/trial-insect-1',$paths,true) && !in_array('/library/trial-insect-0',$paths,true),
            'advice groups show published guides and pest entries only in '.$locale);
        verify(count($groups['crops']['items'])===count(page_crops()) && in_array('/research?view=papers',$paths,true)
            && in_array('/protocols',$paths,true),'advice includes crops, research and protocols in '.$locale);
        foreach (['/expert-advice','/garden/chat','/experts','/expert/12','/expert/apply','/growers/12/request','/quotes/7'] as $path) {
            $nav=top_nav($path);
            verify(substr_count($nav,'aria-current="page"')===1 && preg_match('~href="[^"]*/expert-advice"[^>]*aria-current="page"~',$nav)===1,
                $path.' has a single active navigation item in '.$locale);
        }
    }
    $GLOBALS['LANG']=$lang;
})();
