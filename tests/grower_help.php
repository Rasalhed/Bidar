<?php
declare(strict_types=1);

(static function (): void {
    $old = lang();
    $GLOBALS['LANG'] = 'en';
    $member = static fn(string $name): int => ins(
        "INSERT INTO users(name,email,pass_hash,notify,lang,created_at) VALUES (?,?,'fixture',0,'en',?)",
        [$name,'grower-help-'.$name.'@example.org',now()]);
    $grower = $member('Grower');
    $asker = $member('Asker');
    $other = $member('Other');
    $question = '<private> A question about dates';
    rejected(fn()=>grower_help_create($asker,$grower,$question,true),'ordinary accounts cannot receive grower requests');
    for ($i=0; $i<5; $i++) {
        $voter = $member('Voter'.$i);
        $qid = ins("INSERT INTO questions(user_id,title,body,created_at,last_activity) VALUES (?,'My plant','Advice?',?,?)",[$voter,now(),now()]);
        $aid = ins("INSERT INTO answers(question_id,user_id,body,created_at,helpful_n) VALUES (?,?,'Grower response',?,1)",[$qid,$grower,now()]);
        q('INSERT INTO helpful(answer_id,user_id) VALUES (?,?)',[$aid,$voter]);
    }
    rejected(fn()=>grower_help_create($grower,$grower,$question,true),'a grower cannot ask themselves');
    rejected(fn()=>grower_help_create($asker,$grower,$question,false),'private grower requests require risk acknowledgement');
    rejected(fn()=>grower_help_create($asker,$grower,str_repeat('a',1001),true),'oversize private requests are declined before saving');
    $id = grower_help_create($asker,$grower,$question,true);
    rejected(fn()=>grower_help_create($asker,$grower,$question,true),'repeat requests to the same grower are throttled');
    $row = grower_help_rows($grower,$id)[0];
    verify($row['body']===$question && grower_help_rows($asker,$id) && !grower_help_rows($other,$id)
        && !array_intersect(['email','phone','pass_hash'],array_keys($row)), 'a request is private to the two members without contact details');
    $html = view('grower_help',['row'=>$row,'uid'=>$grower,'active'=>true,'title'=>'Help','errors'=>[]]);
    verify(str_contains($html,'&lt;private&gt;') && str_contains($html,'at your own risk') && !str_contains($html,'<private>'),
        'grower conversation escapes private text and retains the unverified status notice');
    rejected(fn()=>grower_help_respond($id,$asker,'reply','No'),'the requester cannot answer their own request');
    rejected(fn()=>grower_help_respond($id,$other,'decline',''),'an outsider cannot decline someone else’s request');
    rejected(fn()=>grower_help_respond($id,$grower,'reply',' '),'an empty response cannot stand in for an explicit decline');
    q('UPDATE users SET banned=1 WHERE id=?',[$grower]);
    rejected(fn()=>grower_help_respond($id,$grower,'reply','No'),'a suspended grower cannot reply');
    q('UPDATE users SET banned=0 WHERE id=?',[$grower]);
    q('UPDATE users SET banned=1 WHERE id=?',[$asker]);
    rejected(fn()=>grower_help_respond($id,$grower,'reply','No'),'a suspended party cannot receive replies');
    q('UPDATE users SET banned=0 WHERE id=?',[$asker]);
    q("UPDATE users SET expert_level='field' WHERE id=?",[$grower]);
    set_pref($grower,'expert_approved_level','field');
    rejected(fn()=>grower_help_respond($id,$grower,'reply','No'),'the original recipient must still qualify for peer help');
    q("UPDATE users SET expert_level='' WHERE id=?",[$grower]);
    set_pref($grower,'expert_approved_level','');
    grower_help_respond($id,$grower,'reply','Look at the leaves.');
    rejected(fn()=>grower_help_respond($id,$grower,'decline',''),'a grower cannot overwrite a reply');
    $link = '/growers/help/'.$id;
    verify(grower_help_rows($asker,$id)[0]['reply']==='Look at the leaves.' &&
        (int)val("SELECT COUNT(*) FROM notifications WHERE link=? AND body=''",[$link])===2 &&
        !val('SELECT 1 FROM quotes WHERE expert_id=?',[$grower]),'private peer help notifies each party without sharing message text or creating a booking');
    $declined = grower_help_create($other,$grower,'Question',true);
    grower_help_respond($declined,$grower,'decline','ignored');
    verify(grower_help_rows($other,$declined)[0]['reply']==='', 'the grower can decline without sending any message');
    $GLOBALS['LANG'] = $old;
})();
