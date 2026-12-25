<?php
declare(strict_types=1);

function bidar_expert_host(): bool
{
    return in_array(strtolower($_SERVER['HTTP_HOST'] ?? ''),
        ['expert.thebidar.com','expert.thebidar.com:443','expert.thebidar.com:80'], true);
}

function expert_apply_url(): string
{
    // Preserve the current host's login and email verification session.
    return url('/expert/apply');
}

function expert_dispatch(string $path): bool
{
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    if ($path === '/') {
        if (current_user()) redirect('/expert/apply');
        if (in_array(qs('lang'),['en','ar'],true)) {
            set_lang(qs('lang'));
            $GLOBALS['LANG']=qs('lang');
        }
        h_expert_entry();
        return true;
    }
    if (in_array($path, ['/signup','/verify-email','/login','/logout','/forgot','/reset','/terms','/privacy',
            '/lang/ar','/lang/en','/expert/apply','/quotes','/manifest.webmanifest','/sw.js','/offline'], true) || preg_match('~^/quotes/[0-9]+$~D',$path)) return false;
    if (!is_post()) {
        if ($path==='/account') redirect('/expert/apply');
        if (preg_match('~^/(?:expert-advice|experts|expert/[0-9]+)$~D',$path)) redirect('https://thebidar.com'.$path);
    }
    not_found();
    return true;
}

function h_expert_entry(): void
{
    if (current_user() || is_post()) { h_expert_apply(); return; }
    $title=L('انضم إلى خبراء بيدار','Join Bidar as an expert');
    page($title,view('expert_entry',compact('title')),['back'=>'/expert-advice','noindex'=>true]);
}

// Only public material enters the searchable index. Research links use the
// library's own filters so its full paper index stays on the research page.
function expert_reading_groups(): array
{
    $groups=[];
    $add=static function(string $key, string $title, string $href, string $label, string $keywords='') use (&$groups): void {
        $groups[$key]['title']=$title;
        $groups[$key]['items'][]=[$href,$label,$keywords];
    };
    $practical=L('العناية والتربة','Care & soil');
    $add('care-tools',$practical,'/care',L('تقويم العناية','Care calendar'));
    $add('care-tools',$practical,'/soil',L('قراءة تحليل التربة والمياه','Understand soil and water tests'));
    $add('care-tools',$practical,'/alerts',L('التنبيهات الزراعية','Growing alerts'));
    $add('care-tools',$practical,'/protocols',L('إرشادات العمل الميداني','Field protocols'));
    foreach (page_crops() as $slug=>$names) {
        $add('crops',L('أدلة المحاصيل','Crop guides'),'/crops/'.$slug,L($names[0],$names[1]),$names[0].' '.$names[1]);
    }
    $topics=guide_topics();
    foreach (all('SELECT slug,topic,title_ar,title_en FROM guides WHERE published=1 ORDER BY topic,id DESC') as $g) {
        $key=isset($topics[$g['topic']]) ? $g['topic'] : 'general';
        $add('guides-'.$key,topic_name($key) ?: L('أدلة عامة','General guides'),'/guides/'.$g['slug'],guide_title($g),$g['title_ar'].' '.$g['title_en']);
    }
    $crops=crops();
    foreach (all('SELECT slug,name_ar,name_en,crop FROM library WHERE published=1 ORDER BY '.(lang()==='ar'?'name_ar':'name_en')) as $r) {
        $names=$crops[$r['crop']] ?? ['',''];
        $add('pests',L('الأمراض والآفات','Diseases & pests'),'/library/'.$r['slug'],pick($r,'name'),
            $r['name_ar'].' '.$r['name_en'].' '.$names[0].' '.$names[1]);
    }
    $research=L('الأبحاث الزراعية','Agricultural research');
    $add('papers',$research,'/research',L('ملخصات الأبحاث','Research summaries'));
    $add('papers',$research,'/research?view=papers',L('كل الأوراق البحثية','All papers'));
    foreach (paper_topics() as $key=>$name) $add('papers',$research,'/research?view=papers&topic='.$key,$name);
    foreach (research_collections() as $key=>$name) $add('collections',L('حسب المؤسسة','By institution'),'/research?view=papers&scope='.$key,$name);
    return $groups;
}

function h_expert_advice(): void
{
    $title=L('استشارة الخبراء','Expert Advice');
    $groups=expert_reading_groups();
    $experts=array_slice(expert_directory_rows(),0,3);
    $member=current_user();
    page($title,view('expert_advice',compact('title','groups','experts','member')),['back'=>'/']);
}
