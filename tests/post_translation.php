<?php
declare(strict_types=1);

(static function (): void {
    $cfg=$GLOBALS['CFG'];
    $lang=lang();
    $session=$_SESSION??[];
    $GLOBALS['CFG']['ai_mock']=true;
    $GLOBALS['LANG']='ur';
    $source='When should I water my mango tree?';
    $urdu='مجھے اپنے آم کے درخت کو کب پانی دینا چاہیے؟';
    $uid=ins("INSERT INTO users (name,email,pass_hash,created_at) VALUES ('Writer','post-test@example.org','fixture',?)",[now()]);
    $qid=ins("INSERT INTO questions (user_id,title,body,created_at,last_activity) VALUES (?,?,?,?,?)",[$uid,$source,"First line\nSecond line\n\n[PDF: /uploads/2026/11/test.pdf]",now(),now()]);
    $aid=ins("INSERT INTO answers (question_id,user_id,body,created_at) VALUES (?,?,?,?)",[$qid,$uid,$source,now()]);
    $title=post_text('q.title',$qid,$source);
    $answer=post_text('a.body',$aid,$source,true);
    $pdf=post_text('q.body',$qid,(string)val('SELECT body FROM questions WHERE id=?',[$qid]),true);
    $first=post_cached_html($title.$answer.$pdf);
    preg_match_all('/data-post-text="([^"]+)"/',$first,$matches);
    [$t,$a,$p]=$matches[1];
    verify(count($matches[1])===3 && str_contains($first,$source) && !str_contains($first,'data-post-original')
        && str_contains($first,'test.pdf') && post_resolve($p)['source']==="First line\nSecond line",
        'first page renders immediate originals and excludes question attachments from translation');
    verify(post_resolve($t.'0')===null && post_resolve('q.email:1:'.str_repeat('a',32))===null
        && !str_contains(post_text('private.note',$qid,'Private'),'data-post-text'),
        'unrecognised references and private fields are outside translation');
    $calls=static fn()=>(int)val("SELECT COUNT(*) FROM throttle WHERE k='post-read:all'");
    $logCount=static fn()=>(int)val('SELECT COUNT(*) FROM ai_log');
    $initial=$calls();
    $credits=$logCount();
    [$result]=post_translation_results([$t,$a,$t]);
    verify($result===[$t=>$urdu,$a=>$urdu] && $calls()===$initial+1 && $logCount()===$credits,
        'unrelated public fields are batched and deduplicated without debiting a member');
    [$again]=post_translation_results([$t,$a]);
    verify($again===$result && $calls()===$initial+1,'cache avoids repeat provider calls');
    unset($_SESSION['post_secret']);
    $next=post_cached_html(post_text('q.title',$qid,$source));
    verify(str_contains($next,$urdu) && str_contains($next,'data-post-original="'.$source.'"') && post_resolve($t)===null,
        'another reader sees the cached translation immediately, with an original and a different reference');
    [$key,$t]=post_reference('q.title',$qid,$source);
    $GLOBALS['LANG']='bn';
    verify(post_resolve($t)===null && !str_contains(post_cached_html(post_text('q.title',$qid,$source)),$urdu),
        'changing language cannot reuse another language’s translation');
    $GLOBALS['LANG']='ur';
    [, $a]=post_reference('a.body',$aid,$source);
    q("UPDATE questions SET status='hidden' WHERE id=?",[$qid]);
    verify(post_translation_results([$t,$a])===[[],[]],'a hidden parent blocks both question and reply cache reads');
    q("UPDATE questions SET status='visible',title='Corrected title' WHERE id=?",[$qid]);
    q("UPDATE answers SET status='hidden' WHERE id=?",[$aid]);
    verify(post_translation_results([$t,$a])===[[],[]],'a stale revision and moderated reply are refused');
    q("UPDATE answers SET status='visible' WHERE id=?",[$aid]);
    $new=post_cached_html(post_text('q.title',$qid,'Corrected title'));
    verify(!str_contains($new,$urdu) && str_contains($new,'Corrected title'),'edit invalidates cached revision');
    [, $newRef]=post_reference('q.title',$qid,'Corrected title');
    $item=post_resolve($newRef);
    verify(post_translation_claim($item,'one') && !post_translation_claim($item,'two')
        && post_translation_results([$newRef])===[[],[$newRef]],'only one reader may translate a pending item');
    q('UPDATE post_translations SET lease_until=0 WHERE digest=?',[$item['key']]);
    verify(post_translation_claim($item,'three'),'a timed-out translation can be retried');
    $news=notification_posts([['title'=>'Reply','body'=>clip($source,120),'link'=>'/questions/'.$qid.'#a'.$aid,'type'=>'replies'],
        ['title'=>'Private','body'=>'private text','link'=>'/growers/help/123','type'=>'replies']]);
    verify(str_contains($news[0]['body_html'],'data-post-text=') && $news[1]['body_html']==='private text',
        'only public reply previews use post translation');
    $gid=ins("INSERT INTO groups_ (slug,name_ar,name_en,admin_id,created_at) VALUES ('translation-test',?,?,?,?)",[$source,$source,$uid,now()]);
    q('UPDATE questions SET group_id=? WHERE id=?',[$gid,$qid]);
    verify(post_public_source('group',$gid,'name')===$source && post_resolve($a)!==null,'public group posts translate for readers');
    q("UPDATE groups_ SET status='hidden' WHERE id=?",[$gid]);
    verify(post_public_source('group',$gid,'name')===null && !post_resolve($a),'group visibility also protects old reply references');
    q('UPDATE questions SET group_id=0 WHERE id=?',[$qid]);
    q('DELETE FROM groups_ WHERE id=?',[$gid]);
    $listing=ins("INSERT INTO listings (user_id,category,title,description,created_at) VALUES (?,'plants',?,?,?)",[$uid,$source,'Mango tree',now()]);
    [, $ref]=post_reference('listing.title',$listing,$source);
    $GLOBALS['CFG']['post_translation_hourly']=0;
    verify(!post_translation_results([$ref])[0] && (post_translation_results([$a])[0][$a]??null)===$urdu,
        'translation budget preserves existing translations and pauses new work');
    unset($GLOBALS['CFG']['post_translation_hourly']);
    verify((post_translation_results([$ref])[0][$ref]??null)===$urdu,'active marketplace posts use the same reader');
    q("UPDATE listings SET status='pending' WHERE id=?",[$listing]);
    verify(!post_translation_results([$ref])[0],'moderated listings remain inaccessible even when cached');
    q("DELETE FROM post_translations WHERE kind='listing' AND record_id=?",[$listing]);
    q('DELETE FROM listings WHERE id=?',[$listing]);
    $long=str_repeat("A guide to plants.\n",400);
    $gid=ins("INSERT INTO guides (slug,author_id,topic,title_en,body_en,published,created_at) VALUES ('post-test',?,'soil','Garden',?,1,?)",[$uid,$long,now()]);
    $guide=post_text('guide.body',$gid,$long,true);
    preg_match_all('/data-post-text="([^"]+)"/',$guide,$m);
    verify(count($m[1])===2 && implode('',array_column(array_map('post_resolve',$m[1]),'source'))===$long,
        'long guide parts reconstruct the full published source');
    q('DELETE FROM guides WHERE id=?',[$gid]);
    verify(!post_resolve($m[1][0]),'withdrawn guides cannot be translated');
    $escaped=post_markup('ref','"<img src=x>',false,0,'<script>alert(1)</script>');
    verify(!str_contains($escaped,'<img') && !str_contains($escaped,'<script>'),'cached text and original attributes are escaped');
    verify(forum_remove($qid,null,$uid)!==null && !post_resolve($a) && !(int)val("SELECT COUNT(*) FROM post_translations
        WHERE (kind='q' AND record_id=?) OR (kind='a' AND record_id=?)",[$qid,$aid]),
        'deleting a thread erases its translated text, replies and outstanding leases');
    q('DELETE FROM users WHERE id=?',[$uid]);
    unset($GLOBALS['post_fragments']);
    $GLOBALS['CFG']=$cfg;
    $GLOBALS['LANG']=$lang;
    $_SESSION=$session;
})();
