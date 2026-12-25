<?php
declare(strict_types=1);

// Synthetic accounts only, run as part of the disposable SQLite and MySQL contract.
(function () {
    $session = $_SESSION ?? [];
    $post = $_POST;
    $pw = bin2hex(random_bytes(16));
    $make = fn($name,$admin=0)=>ins('INSERT INTO users (name,email,pass_hash,is_admin,created_at) VALUES (?,?,?,?,?)',
        [$name,$name.'@example.org',$admin?password_hash($pw,PASSWORD_DEFAULT):'fixture',$admin,now()]);
    $admin = $make('admin-member-test',1);
    $second = $make('other-admin',1);
    $id = $make('member-access');
    $keep = $make('unrelated');
    $me = ['id'=>$admin,'is_admin'=>1];
    rejected(fn()=>admin_member_change(['id'=>$keep,'is_admin'=>0],$id,'ban'),'ordinary member cannot suspend accounts');
    rejected(fn()=>admin_member_change($me,$admin,'ban'),'admin cannot suspend self');
    rejected(fn()=>admin_member_change($me,$second,'user'),'admin cannot change another admin’s permissions');
    rejected(fn()=>erase_member_account($admin),'account erasure cannot delete an admin');

    $_POST = ['expert_level'=>'certified','shop_name'=>'Example','seller_verified'=>'1','is_admin'=>'1'];
    rejected(fn()=>admin_member_change($me,$id,'user'),'member management requires panel verification for a new expert');
    $_POST['panel_agronomists']='3';
    $_POST['founding_expert']='1';
    rejected(fn()=>admin_member_change(['id'=>$keep,'is_admin'=>1],$id,'user'),'a forged admin cannot approve a panel decision');
    rejected(fn()=>admin_member_change($me,$id,'user'),'member management cannot grant seller status without a CR review');
    q("UPDATE users SET shop_name='Existing shop',seller_verified=1 WHERE id=?",[$id]);
    $count = active_founding_experts();
    admin_member_change($me,$id,'user');
    verify(active_founding_experts()===$count+1 && pref($id,'founding_expert')==='1','admin can add a verified founder');
    unset($_POST['founding_expert'],$_POST['panel_agronomists']);
    admin_member_change($me,$id,'user');
    verify(active_founding_experts()===$count && pref($id,'founding_expert')==='0','admin can remove a founding badge without changing the role');
    $_POST['expert_level']='field';
    rejected(fn()=>admin_member_change($me,$id,'user'),'changing the verification basis requires another panel review');
    $_POST['expert_level']='certified';
    $_POST['founding_expert']='1';
    admin_member_change($me,$id,'user');
    $member = session_user($id,'');
    verify($member['expert_level']==='certified' && $member['seller_verified'] && !$member['is_admin'],'expert and seller controls never grant administrator access');

    $_POST=['registered_name'=>'مشاتل الواحة','seller_cr_number'=>'١٢٣٤٥٦٧'];
    rejected(fn()=>admin_member_change($me,$id,'seller_identity'),'changing seller identity requires registration confirmation');
    $_POST['cr_checked']='1';
    rejected(fn()=>admin_member_change($me,$keep,'seller_identity'),'CR entry cannot turn a member into a seller');
    rejected(fn()=>admin_member_change(['id'=>$keep,'is_admin'=>1],$id,'seller_identity'),'members cannot set their registered seller identity');
    admin_member_change($me,$id,'seller_identity');
    $seller=session_user($id,'');
    verify($seller['registered_name']==='مشاتل الواحة' && $seller['seller_cr_number']==='1234567'
        && $seller['shop_name']==='Example','admin can complete the CR for an existing seller without renaming the shop');
    $_POST['registered_name']='';
    rejected(fn()=>admin_member_change($me,$id,'seller_identity'),'cannot blank the registered name');
    $token = bin2hex(random_bytes(32));
    q('INSERT INTO resets (user_id,token_hash,expires) VALUES (?,?,?)',[$id,'fixture',now()+900]);
    $zone = ins("INSERT INTO garden_zones (user_id,name,settings,secret_hash,created_at) VALUES (?,'Demo','{}',?,?)",
        [$id,hash('sha256',$token),now()]);
    $sample = ins("INSERT INTO garden_samples (user_id,zone_id,measured_at,vwc,rain_mm,standing,origin) VALUES (?,?,?,18,0,0,'manual')",[$id,$zone,now()]);
    $run = ins("INSERT INTO garden_runs (user_id,zone_id,sample_id,start_at,seconds,litres,status,created_at,updated_at)
        VALUES (?,?,?,?,10,1,'approved',?,?)",[$id,$zone,$sample,now()+300,now(),now()]);
    admin_member_change($me,$id,'ban');
    verify(active_founding_experts()===$count,'suspended founders are excluded from the launch count');
    $version = pref($id,'auth_version');
    verify($version!=='' && !session_user($id,$version) && !val('SELECT 1 FROM resets WHERE user_id=?',[$id])
        && val('SELECT status FROM garden_runs WHERE id=?',[$run])==='cancelled','suspension blocks access, invalidates reset links and cancels pending runs');
    admin_member_change($me,$id,'unban');
    verify(!session_user($id,'') && session_user($id,$version) && session_user($keep,''),'only a fresh session works after reactivation');
    rejected(fn()=>garden_gateway($token,['action'=>'schedule']),'device stays unpaired after reactivation');
    q('INSERT INTO resets (user_id,token_hash,expires) VALUES (?,?,?)',[$id,'one-use',now()+900]);
    verify(consume_reset($id,'one-use','new-hash') && !consume_reset($id,'one-use','replayed-hash')
        && !session_user($id,$version) && val('SELECT pass_hash FROM users WHERE id=?',[$id])==='new-hash',
        'password reset is single-use and revokes the credential version used for sign-in');
    $version = pref($id,'auth_version');

    $review = fn()=>['confirm'=>'DELETE','token'=>member_delete_review($admin,$id),'password'=>$pw];
    $_POST = ['password'=>'invalid'] + $review();
    rejected(fn()=>admin_member_change($me,$id,'delete_member'),'deletion requires the current administrator password');
    $_POST = ['confirm'=>''] + $review();
    rejected(fn()=>admin_member_change($me,$id,'delete_member'),'deletion requires explicit confirmation');
    $_POST = $review();
    rejected(fn()=>admin_member_change($me,$keep,'delete_member'),'confirmation cannot be used for a different member');
    rejected(fn()=>admin_member_change($me,$id,'delete_member'),'confirmation cannot be replayed');
    $_POST = $review();
    $_SESSION['member_delete']['expires'] = now()-1;
    rejected(fn()=>admin_member_change($me,$id,'delete_member'),'expired deletion review is rejected');

    chat_storage();
    foreach ([$id,$keep] as $uid) {
        q("INSERT INTO garden_chat_turns (user_id,thread,seq,question,answer,tool,draft,created_at) VALUES (?,'test',1,'question','answer','map','',?)",[$uid,now()]);
        q("INSERT INTO garden_profiles (user_id,name,updated_at) VALUES (?,'Demo',?)",[$uid,now()]);
    }
    $question = ins("INSERT INTO questions (user_id,title,body,created_at,last_activity,answers_count) VALUES (?,'Keep','Body',?,?,1)",[$keep,now(),now()]);
    $answer = ins("INSERT INTO answers (question_id,user_id,body,created_at) VALUES (?,?,'Answer',?)",[$question,$id,now()]);
    q('UPDATE questions SET best_answer=? WHERE id=?',[$answer,$question]);
    q('INSERT INTO helpful (answer_id,user_id) VALUES (?,?)',[$answer,$keep]);
    attach_photos('a',$answer,['fixture']);
    $mine = ins("INSERT INTO questions (user_id,title,body,created_at,last_activity) VALUES (?,'Remove','Body',?,?)",[$id,now(),now()]);
    attach_photos('QF',$mine,['report-fixture']);
    attach_photos('QF',$question,['other-report-fixture']);
    q("INSERT INTO messages (listing_id,from_id,to_id,body,created_at) VALUES (1,?,?,'Private',?)",[$id,$keep,now()]);
    if (db_driver()==='sqlite') {
        db()->exec("CREATE TRIGGER stop_member_removal BEFORE DELETE ON garden_profiles BEGIN SELECT RAISE(ABORT,'test interruption'); END");
        try { erase_member_account($id); throw new RuntimeException('Expected rollback'); }
        catch (PDOException $e) { verify(str_contains($e->getMessage(),'test interruption') && session_user($id,$version)
            && photos_of('a',$answer) && val('SELECT 1 FROM messages WHERE from_id=?',[$id]),'interrupted account deletion rolls back'); }
        db()->exec('DROP TRIGGER stop_member_removal');
    }
    $_POST = $review();
    admin_member_change($me,$id,'delete_member');
    verify(!session_user($id,$version) && !photos_of('a',$answer) && !photos_of('QF',$mine) && !val('SELECT 1 FROM messages WHERE from_id=?',[$id])
        && !val('SELECT 1 FROM garden_chat_turns WHERE user_id=?',[$id]) && !val('SELECT 1 FROM garden_profiles WHERE user_id=?',[$id])
        && !val('SELECT 1 FROM user_prefs WHERE user_id=?',[$id]),'confirmed deletion removes the account, messages, private records and attachments');
    verify(session_user($keep,'') && photos_of('QF',$question) && val('SELECT 1 FROM garden_chat_turns WHERE user_id=?',[$keep])
        && val('SELECT 1 FROM questions WHERE id=? AND best_answer=0 AND answers_count=0',[$question])
        && !val('SELECT 1 FROM helpful WHERE answer_id=?',[$answer]),'other accounts and their questions remain intact with updated counts');
    $_SESSION = $session;
    $_POST = $post;
})();
