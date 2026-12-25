<?php
declare(strict_types=1);

(static function (): void {
    $user=static fn(string $name,string $level='')=>ins(
        'INSERT INTO users (name,email,pass_hash,expert_level,created_at) VALUES (?,?,?,?,?)',
        [$name,'lesson-'.$name.'@example.org','fixture',$level,now()]);
    $expert=$user('Educator','certified');
    $client=$user('Visitor');
    $other=$user('Reader');
    $private='A confidential booking description';
    $comment='A private review on the visit';
    $question='How can I check soil moisture around a lemon tree?';
    $answer='Check below the surface near the root zone before adding water.';
    $id=ins("INSERT INTO quotes (expert_id,user_id,job,status,client_done,expert_done,created_at)
        VALUES (?,?,?,'done',0,1,?)",[$expert,$client,$private,now()]);
    $propose=static fn(int $actor)=>expert_lesson_propose($id,$actor,'lemon',$question,$answer);
    $row=static fn()=>one('SELECT * FROM expert_lessons WHERE quote_id=?',[$id]);
    set_pref($expert,'expert_approved_level','certified');
    verify(!$propose($expert),'a booking marked done still needs both completion confirmations for sharing');
    q('UPDATE quotes SET client_done=1 WHERE id=?',[$id]);
    set_pref($expert,'expert_approved_level','');
    verify(!$propose($expert),'expert label without panel approval cannot contribute a lesson');
    q("UPDATE users SET expert_level='field' WHERE id=?",[$expert]);
    set_pref($expert,'expert_approved_level','field');
    verify(!$propose($expert),'a field master cannot submit a certified lesson');
    q("UPDATE users SET expert_level='certified' WHERE id=?",[$expert]);
    set_pref($expert,'expert_approved_level','certified');
    expert_booking_review($id,$client,'5',$comment);
    verify(!$propose($client) && !$propose($other) && !expert_lesson_propose($id,$expert,'invalid',$question,$answer)
        && !expert_lesson_propose($id,$expert,'lemon',$private,$answer)
        && !expert_lesson_propose($id,$expert,'lemon',$question,$comment)
        && !expert_lesson_propose($id,$expert,'lemon','Visitor needs help with a tree',$answer)
        && !expert_lesson_propose($id,$expert,'lemon','Email example@example.org',$answer)
        && !expert_lesson_propose($id,$expert,'lemon',$question,'Apply 20 ml of pesticide every day.') && !$row(),
        'only original generic questions and safe answers from the booked expert qualify');
    verify(!expert_lesson_valid('lemon','Please help with my lemon tree',$answer)
        && !expert_lesson_valid('lemon',$question,'Thank you very much for asking!'),
        'a proposal must include a matchable question and a usable answer');
    verify($propose($expert) && !$propose($expert),'one pending proposal per booking even on duplicate submission');
    $first=$row();
    $rev=$first['revision'];
    $html=view('expert_lesson',['eligible'=>true,'lesson'=>$first,'isx'=>false]);
    verify($first['status']==='pending' && str_contains($html,'lesson_approve') && str_contains($html,$answer)
        && str_contains($html,$question) && !str_contains($html,$private) && !str_contains($html,$comment)
        && !quick_answer_source('lesson',(int)$first['id']),'only the proposed text is previewed and pending content is private');
    verify(!expert_lesson_approve($id,$expert,$rev) && !expert_lesson_approve($id,$other,$rev)
        && !expert_lesson_remove($id,$other,$rev) && expert_lesson_remove($id,$client,$rev) && !$row(),
        'client may decline and outsiders cannot decide or withdraw');
    verify($propose($expert) && !expert_lesson_approve($id,$client,$rev) && !expert_lesson_remove($id,$expert,$rev),
        'old consent and removal forms cannot change a new revision');
    $next=$row();
    $key=(int)$next['id'];
    $rev=$next['revision'];
    set_pref($expert,'expert_approved_level','');
    verify(!expert_lesson_approve($id,$client,$rev),'client cannot approve after certification has been revoked');
    set_pref($expert,'expert_approved_level','certified');
    verify(expert_lesson_approve($id,$client,$rev) && !expert_lesson_approve($id,$client,$rev)
        && quick_answer_source('lesson',$key)['answer']===$answer && !quick_answer_source('lesson',(int)$first['id'])
        && !$propose($expert),'only the current approved revision is public and it cannot be silently replaced');
    q('UPDATE users SET banned=1 WHERE id=?',[$client]);
    verify(!quick_answer_source('lesson',$key),'a suspended customer hides the shared answer');
    q('UPDATE users SET banned=0 WHERE id=?',[$client]);
    set_pref($expert,'expert_approved_level','');
    verify(!quick_answer_source('lesson',$key) && expert_lesson_remove($id,$expert,$rev) && !$row(),
        'revocation takes effect on retrieval and does not prevent withdrawal');
    set_pref($expert,'expert_approved_level','certified');
    verify($propose($expert) && expert_lesson_approve($id,$client,$row()['revision'])
        && expert_lesson_remove($id,$client,$row()['revision']) && !$row(),'client can unpublish after sharing');
    $propose($expert);
    $second=ins("INSERT INTO quotes (expert_id,user_id,job,status,client_done,expert_done,created_at)
        VALUES (?,?,?,'done',1,1,?)",[$expert,$other,$private,now()]);
    verify(expert_lesson_propose($second,$expert,'lemon',$question,$answer),'independent consultation can propose its own answer');
    erase_member_account($client);
    verify(!$row() && val('SELECT id FROM expert_lessons WHERE quote_id=?',[$second]),'client deletion removes only their lesson');
    erase_member_account($expert);
    verify(!val('SELECT id FROM expert_lessons WHERE quote_id=?',[$second]),'expert deletion removes any remaining lessons');
    erase_member_account($other);
})();
