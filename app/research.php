<?php
declare(strict_types=1);

// The public paper index is a bibliography, never model input. An editor can write a
// separate bilingual note for a paper and decide whether to make that note available.
function paper_index(): array
{
    static $index;
    return $index ??= require __DIR__.'/squ_index.php';
}

function paper_topics(): array
{
    return [
        'water'=>L('المياه والملوحة','Water & salinity'), 'soil'=>L('التربة والتغذية','Soil & nutrition'),
        'palm'=>L('نخيل التمر','Date palms'), 'orchard'=>L('البساتين','Orchards'),
        'crop'=>L('المحاصيل والزراعة','Crops & growing'), 'health'=>L('صحة النبات','Plant health'),
        'harvest'=>L('الحصاد والتخزين','Harvest & storage'),
    ];
}

function paper_hidden(): array
{
    return array_flip(array_column(all("SELECT ref FROM knowledge_items WHERE entry_type='paper' AND state='archived'"),'ref'));
}

function paper_visibility(string $ref, bool $hide, int $uid): void
{
    garden_require(isset(paper_index()[$ref]));
    garden_tx(static function() use ($ref,$hide,$uid) {
        q("DELETE FROM knowledge_items WHERE entry_type='paper' AND ref=?",[$ref]);
        if ($hide) q("INSERT INTO knowledge_items (entry_type,ref,state,editor_id,updated_at) VALUES ('paper',?,'archived',?,?)",[$ref,$uid,now()]);
    });
}

// Approval is for one exact revision. Editing, unpublishing or changing sources
// automatically invalidates it without losing the earlier register of reviews.
function record_review(string $type,string $ref,int $uid): void
{
    $reviewer=post('reviewer');
    garden_require(in_array($type,['research','protocol'],true) && mb_strlen($reviewer)>=2 && mb_strlen($reviewer)<=140
        && post('confirmed')==='1',L('أدخل اسم المراجع وأكد المراجعة.','Enter the specialist’s name and confirm their review.'));
    $row=knowledge_meta($type,$ref);
    garden_require($row && !$row['reviewer'] && $row['state']==='published' && knowledge_source_url((string)$row['source_url'])
        && (string)$row['revision']===post('revision'), L('أعد فتح النسخة المنشورة قبل تسجيل المراجعة.','Reopen the published edition before recording review.'));
    try {
        q('INSERT INTO knowledge_reviews (entry_type,ref,revision,reviewer,recorded_by,reviewed_at) VALUES (?,?,?,?,?,?)',
            [$type,$ref,$row['revision'],$reviewer,$uid,now()]);
    } catch (PDOException $e) {
        if ($e->getCode()==='23000') throw new DomainException(L('سُجّلت المراجعة مسبقاً.','Review already recorded.'));
        throw $e;
    }
}

// Match an English title or DOI directly. Accept Arabic search terms for crops and
// common research topics, including combinations such as ملوحة النخيل.
function research_terms(string $query): array
{
    $groups = [...synonym_groups(),['زيتون','olives','olive'],['سيق','saiq','sayq'],['ري','سقي','irrigation','watering'],
        ['تقليم','pruning','prune'],['أصناف','varieties','cultivars'],['فستق','pistachio'],['كرز','cherry','cherries'],
        ['بطيخ','watermelon','جح'],['ذرة','maize','corn'],['الفاصوليا','bean','beans'],['شمام','cantaloupe','muskmelon'],['تربه','soil','soils'],['جفاف','drought'],['افلاج','فلج','aflaj','falaj'],
        ['مياه','ماء','water'],['حصاد','harvest','postharvest'],['جبل','jabal','jebel'],['اخضر','akhdar','akhdhar'],
        ['عمان','oman','omani'],['حراره','temperature','heat'],['نمو','growth'],['ثمار','فاكهه','fruit','fruits'],
        ['ري','irrigation','irrigated','irrigating'],['امراض','مرض','disease','diseases'],['انتاج','yield','production'],
        ['تمر','date','palm','phoenix'],['نخيل','palm','date'],['زراعه','agriculture','agricultural']];
    foreach (page_crops() as [$ar,$en]) $groups[]=[$ar,$en];
    $terms=[];
    foreach (preg_split('/\s+/u',plain($query),-1,PREG_SPLIT_NO_EMPTY) as $word) {
        $aliases=[$word];
        $bare=preg_replace('/^[وف]?ال(?=\p{Arabic}{2})/u','',$word);
        foreach ($groups as $group) {
            $words=array_map('plain',$group);
            if (in_array($bare,$words,true) || in_array($word,$words,true)) $aliases=array_merge($aliases,$words);
        }
        $terms[]=array_unique([...$aliases,$bare]);
    }
    return $terms;
}

function research_matches(string $text,array $terms): bool
{
    if (!$terms) return true;
    $text=plain($text);
    foreach ($terms as $aliases) {
        foreach ($aliases as $word) {
            if (preg_match('~^[a-z]{1,4}$~D',$word)) {
                if (preg_match('~\b'.preg_quote($word,'~').'s?\b~',$text)) continue 2;
            } elseif ($word!=='' && str_contains($text,$word)) continue 2;
        }
        return false;
    }
    return true;
}

function research_notes(): array
{
    $notes=array_filter(knowledge_entries('research'),'knowledge_visible');
    foreach (knowledge_entries('problem') as $ref=>$r) {
        if (!knowledge_visible($r) || !str_starts_with((string)$r['source_url'],'https://squ.elsevierpure.com/')) continue;
        foreach (['ar','en'] as $l) $r['body_'.$l]=$r['symptoms_'.$l].' '.$r['causes_'.$l];
        $notes['problem-'.$ref]=$r;
    }
    return $notes;
}

// A paper can have an institutional landing page as well as a DOI. Match an
// unambiguous original citation so editors can update the existing note.
function research_paper_links(array $papers,array $notes): array
{
    $key=static fn($title,$year)=>$year.'-'.preg_replace('/[^\p{L}\p{N}]/u','',plain($title));
    $doi=$titleYear=$links=[];
    foreach ($notes as $r) {
        if ($r['entry_type']!=='research') continue;
        $doi[strtolower(rtrim($r['source_url'],'/'))]=$r['ref'];
        $citation=study_citation($r);
        if ($citation) $titleYear[$key(...$citation)][]=$r['ref'];
    }
    foreach ($papers as [$year,,$title,,$id]) {
        $url='https://doi.org/'.$id;
        if (isset($doi[$url])) $links[$url]=$doi[$url];
        $refs=$titleYear[$key($title,$year)]??[];
        if (count($refs)===1) $links['https://doi.org/'.$id]??=$refs[0];
    }
    return $links;
}

function research_note_matches(array $r,array $terms): bool
{
    return research_matches(implode(' ',[$r['title_en'],$r['title_ar'],$r['body_en'],$r['body_ar'],
        crop_name($r['crop']),$r['source_url'],implode(' ',study_citation($r))]),$terms);
}

function paper_matches(array $r,array $terms): bool
{
    return research_matches(implode(' ',[$r[0],$r[2],$r[3],'https://doi.org/'.$r[4]]),$terms);
}

function h_research(?array $admin=null): void
{
    $base=$admin ? '/admin?tab=knowledge&type=papers' : '/research';
    $hidden=paper_hidden();
    $papers=paper_index();
    $notes=research_notes();
    $isIndex=$admin || qs('view')==='papers';
    $topic=isset(paper_topics()[qs('topic')]) ? qs('topic') : '';
    $s=mb_substr(qs('s'),0,100);
    $onlyHidden=$admin && qs('hidden')==='1';
    $options=['s'=>$s,'view'=>$isIndex && !$admin?'papers':'','topic'=>$isIndex?$topic:'','hidden'=>$onlyHidden?'1':''];
    $link=static function(array $change=[]) use ($options,$base,$admin) {
        $query=http_build_query(array_filter(array_replace($options,$change),fn($v)=>$v!==''));
        return url($base.($query!==''?(($admin?'&':'?').$query):''));
    };
    if ($admin && is_post()) {
        csrf_check();
        if (!isset($papers[post('ref')]) || !in_array(post('act'),['hide','show'],true)) { not_found(); return; }
        paper_visibility(post('ref'),post('act')==='hide',(int)$admin['id']);
        flash('ok',t('saved'));
        redirect($base.'&'.http_build_query($options+['p'=>page_no()]));
    }
    $paperCount=count(array_diff_key($papers,$hidden));
    $noteCount=count($notes);
    $terms=research_terms($s);
    if ($isIndex) {
        $pool=$onlyHidden?array_intersect_key($papers,$hidden):array_diff_key($papers,$hidden);
        $matches=array_filter($pool,static fn($r)=> (!$topic || $topic===$r[1]) && paper_matches($r,$terms));
    } else {
        $focus=qs('note');
        if ($focus!=='' && !isset($notes[$focus])) { not_found(); return; }
        if ($focus!=='') $notes=[$focus=>$notes[$focus]];
        $matches=array_filter($notes,static fn($r)=>research_note_matches($r,$terms));
    }
    $total=count($matches);
    $per=$isIndex?18:10;
    $p=min(page_no(),max(1,(int)ceil($total/$per)));
    $rows=array_slice($matches,($p-1)*$per,$per,true);
    $editLinks=$isIndex ? research_paper_links($rows,$admin?knowledge_entries('research'):$notes) : [];
    $vars=compact('admin','link','isIndex','paperCount','noteCount','topic','s','onlyHidden','rows','p','total','per','editLinks');
    page(L('مكتبة الأبحاث','Research library'),($admin?admin_nav('knowledge'):'').view('research',$vars),['noindex'=>(bool)$admin]);
}

// Suggest readings only when asked. No titles go to a model and no member query
// leaves the site in a link. These are distinct from the answer's evidence.
function paper_suggestions(string $question): string
{
    if (!preg_match('/\b(research|stud(y|ies)|papers?|squ|publications?)\b|بحث|بحوث|ابحاث|دراس|جامعه|اوراق/iu',plain($question))) return '';
    $terms=knowledge_query_terms(mb_substr($question,0,360));
    $terms=array_diff_key($terms,knowledge_words('tell show paper research published publication study studies university sultan qaboos squ please relevant find give evidence there does جامعة السلطان قابوس ابحاث بحوث دراسة دراسات اوراق'));
    $nameTerms=array_intersect_key(knowledge_words($question),$terms);
    foreach (page_crops() as [$ar,$en]) {
        if (array_intersect_key(knowledge_words($ar),$terms)) $terms+=knowledge_words($en);
    }
    $papers=array_diff_key(paper_index(),paper_hidden());
    $rank=[];
    foreach ($papers as $ref=>$paper) {
        $words=knowledge_words($paper[2]);
        $score=count(array_intersect_key($words,$terms))+count(array_intersect_key($words,$nameTerms));
        if ($score>0) $rank[$ref]=$score;
    }
    arsort($rank);
    $items='';
    foreach (array_slice($rank,0,3,true) as $ref=>$score) {
        [$year,,$title,,$doi]=$papers[$ref];
        $items.='<li><a class="link" href="'.e('https://doi.org/'.$doi).'" target="_blank" rel="noreferrer"><bdi>'.e($title).' ('.$year.')</bdi></a></li>';
    }
    return '<details class="small"><summary>'.e(L('للقراءة · فهرس جامعة السلطان قابوس','Further reading · SQU index')).'</summary>'
        .($items?'<ul>'.$items.'</ul>':'').'<a class="link" href="'.e(url('/research?view=papers')).'">'.e(L('جميع الأوراق','Browse all papers')).'</a></details>';
}
