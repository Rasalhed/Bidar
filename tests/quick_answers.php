<?php
declare(strict_types=1);

(function () {
    $make = static fn($name)=>ins('INSERT INTO users(name,email,pass_hash,created_at) VALUES(?,?,?,?)',
        [$name,$name.'@example.org','fixture',now()]);
    $asker=$make('quick-asker');
    $writer=$make('quick-writer');
    $expert=$make('quick-expert');
    $title='Why are the leaves on my mango tree turning yellow?';
    $text='Check moisture just below the surface before watering and inspect the undersides of the leaves.';
    $qid=ins("INSERT INTO questions(user_id,crop,title,body,created_at,last_activity) VALUES(?,'mango',?,?,?,?)",
        [$asker,$title,'The older leaves are starting to turn yellow.',now(),now()]);
    $reply=static fn($uid,$answer)=>ins('INSERT INTO answers(question_id,user_id,body,created_at) VALUES(?,?,?,?)',
        [$qid,$uid,$answer,now()]);
    $find=static fn()=>quick_answer_find($title,'mango');
    $usage=(int)val('SELECT COUNT(*) FROM ai_log');
    verify(!$find(),'unanswered questions cannot supply an answer');
    $aid=$reply($writer,$text);
    $source=quick_answer_source('forum',$aid);
    verify($source && $source['question_id']===$qid && $source['answer']===$text && $source['expert']===''
        && $find()===$source && quick_answer_find('Why are my mango leaves turning yellow?')===$source,
        'a new public answer works immediately for exact and close wording without votes');
    $turn=['tool'=>'quick','created_at'=>now(),'question'=>'Local lookup','answer'=>$text];
    $inputs=chat_inputs($asker,[$turn],'Next question',false,false);
    verify(!$inputs['conversation'] && !str_contains(garden_json($inputs),$text),
        'a quick answer and its local query stay out of future provider requests');
    foreach (['ar'=>'لماذا تصفر أوراق المانجو؟','hi'=>'आम के पत्ते पीले क्यों हैं?',
              'bn'=>'আমের পাতা হলুদ কেন?', 'ur'=>'آم کے پتے پیلے کیوں ہو رہے ہیں؟'] as $lang=>$near) {
        verify(quick_answer_find($near)===$source,$lang.' plant and symptom aliases match without a translation call');
    }
    q('UPDATE questions SET body=? WHERE id=?',['The soil is dry this afternoon.',$qid]);
    verify($find()===$source,'extra observations in an original post do not disqualify an exact title');
    q('UPDATE questions SET body=? WHERE id=?',['The older leaves on this tree have started turning yellow.',$qid]);
    $noise=ins("INSERT INTO questions(user_id,crop,title,body,created_at,last_activity) VALUES(?,'mango',?,?,?,?)",
        [$asker,'When should I prune a mango tree?','The branches have grown quickly.',now(),now()]);
    $values=array_fill(0,241,'(?,?,?,?)');
    q('INSERT INTO answers(question_id,user_id,body,created_at) VALUES '.implode(',',$values),
        array_merge(...array_fill(0,241,[$noise,$writer,$text,now()])));
    verify(quick_answer_find('Why are my mango leaves turning yellow?')===$source,
        'old relevant titles surface ahead of recent answers on unrelated topics');
    q('DELETE FROM answers WHERE question_id=?',[$noise]);
    q('DELETE FROM questions WHERE id=?',[$noise]);
    foreach (['Why are my mango leaves turning brown?', 'Why are my lemon leaves turning yellow?',
            'Why are my mango leaves not turning yellow?', 'How can I prevent yellowing mango leaves?',
            'Please help with mango', 'How often should I water my mango tree?'] as $unrelated) {
        verify(!quick_answer_find($unrelated), 'no automatic answer for '.$unrelated);
    }
    verify(!quick_answer_find($title,'mango',$qid) && !quick_answer_find($title,'lemon')
        && !quick_answer_find($title,'mango',0,'Actually my leaves have brown spots.'),
        'exclusions and conflicting crop or symptom details are respected');
    $absent=static fn()=>!quick_answer_source('forum',$aid) && !$find();
    foreach ([['questions',$qid,'status','hidden','visible'],['answers',$aid,'status','deleted','visible'],
            ['users',$writer,'banned',1,0],['users',$asker,'banned',1,0],
            ['answers',$aid,'is_ai',1,0],['answers',$aid,'user_id',$asker,$writer],
            ['answers',$aid,'user_id',0,$writer],['users',$writer,'name','','quick-writer']] as [$table,$id,$key,$bad,$ok]) {
        q("UPDATE $table SET $key=? WHERE id=?",[$bad,$id]);
        verify($absent(),'search and history recheck '.$table.'.'.$key.' = '.$bad);
        q("UPDATE $table SET $key=? WHERE id=?",[$ok,$id]);
    }
    $group=ins("INSERT INTO groups_ (slug,created_at) VALUES ('quick-public',?)",[now()]);
    q('UPDATE questions SET group_id=? WHERE id=?',[$group,$qid]);
    verify($find()===$source,'active group discussions public to visitors qualify');
    q("UPDATE groups_ SET status='hidden' WHERE id=?",[$group]);
    verify($absent(),'inactive group unavailable on lookup and re-read');
    q('DELETE FROM groups_ WHERE id=?',[$group]);
    verify($absent(),'orphaned group unavailable');
    q('UPDATE questions SET group_id=0 WHERE id=?',[$qid]);
    foreach (['a'=>$aid,'q'=>$qid] as $type=>$id) {
        $report=ins('INSERT INTO reports(user_id,target_type,target_id,created_at) VALUES(?,?,?,?)',[$expert,$type,$id,now()]);
        verify($absent(),'an open report blocks '.$type.' on both lookup paths');
        q('UPDATE reports SET resolved=1 WHERE id=?',[$report]);
        verify($find()===$source,'resolved reports no longer block eligible answers');
    }
    foreach (['Mix 5 ml per litre of water.', 'اخلط ٥ مل لكل لتر', 'Spray a fungicide',
            'Contact me at farm@example.org', 'Call ٩٩١١ ٢٢٣٣ for details', 'Read https://example.org',
            'Use farm.example.org', 'Try the discount today!', '<script>test</script>'] as $unsafe) {
        verify(!quick_safe_text($unsafe),'quick text excludes unsafe treatment, contact and promotion');
    }
    q("UPDATE answers SET body='Use a pesticide on the affected plants.' WHERE id=?",[$aid]);
    verify($absent(),'unsafe edits immediately remove an answer from reuse');
    q('UPDATE answers SET body=?,helpful_n=3 WHERE id=?',[$text,$aid]);
    $second=$reply($expert,'Inspect the root zone before changing your watering routine.');
    verify($find()['id']===$aid && $find()['helpful']===3,'helpful responses rank ahead of unvoted responses');
    q('UPDATE questions SET best_answer=? WHERE id=?',[$second,$qid]);
    verify($find()['id']===$second && $find()['best'],'the accepted answer takes precedence over vote counts');
    q("UPDATE users SET expert_level='certified' WHERE id=?",[$writer]);
    verify($find()['id']===$second,'an unapproved profile label cannot outrank an accepted response');
    set_pref($writer,'expert_approved_level','certified');
    verify($find()['id']===$aid && $find()['expert']==='certified','current panel approval boosts certified answers');
    $quote=ins("INSERT INTO quotes(expert_id,user_id,job,status,expert_done,client_done,created_at)
        VALUES(?,?,'Private booking text','done',1,1,?)",[$writer,$asker,now()]);
    $lesson=ins("INSERT INTO expert_lessons(quote_id,revision,crop,question,answer,updated_at)
        VALUES(?,?,'mango',?,?,?)",[$quote,str_repeat('a',32),$title,$text,now()]);
    $onlyLesson=static fn()=>quick_answer_find($title,'mango',$qid);
    verify(!$onlyLesson() && !quick_answer_source('lesson',$lesson),'pending lessons stay private');
    q("UPDATE expert_lessons SET status='shared' WHERE id=?",[$lesson]);
    $public=quick_answer_source('lesson',$lesson);
    verify($public && $public['question_id']===0 && $public['expert']==='certified' && $onlyLesson()===$public
        && !str_contains(json_encode($public),'Private booking text'),'shared lessons use only the separate public fields');
    set_pref($writer,'expert_approved_level','');
    verify(!$onlyLesson() && !quick_answer_source('lesson',$lesson),'revoking certification withdraws lesson access');
    verify((int)val('SELECT COUNT(*) FROM ai_log')===$usage,'quick answers consume no AI allowances');
})();
