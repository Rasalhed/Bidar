<?php
declare(strict_types=1);

(function () {
    $language=$GLOBALS['LANG']??'ar';
    $keys=['ai_limit_member','ai_limit_chat_daily'];
    $saved=[];
    foreach ($keys as $key) {
        $saved[$key]=val('SELECT v FROM settings WHERE k=?',[$key]);
        q('DELETE FROM settings WHERE k=?',[$key]);
    }
    $id=ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',
        ['Chat grower','daily-allowance@example.org','fixture',now()]);
    $user=one('SELECT * FROM users WHERE id=?',[$id]);
    $save=static function(string $kind,int $seq) use ($id,$user) {
        garden_tx(static function() use ($kind,$id,$user,$seq) {
            chat_lock_map($id);
            q('INSERT INTO garden_chat_turns (user_id,thread,seq,question,answer,tool,draft,created_at) VALUES (?,?,?,?,?,?,?,?)',
                [$id,str_repeat('3',24),$seq,'Question','Answer','tasks','',now()]);
            ai_chat_record($user,$kind);
        });
    };
    $GLOBALS['LANG']='en';
    $log=static fn(string $kind,int $ts)=>q('INSERT INTO ai_log (user_id,kind,ts) VALUES (?,?,?)',[$id,$kind,$ts]);
    $log('garden_chat',strtotime('today')-1);
    $log('farm_map',strtotime('first day of this month midnight')-1);
    $status=ai_chat_status($user);
    verify($status['limit']===20 && $status['remaining']===20 && $status['map_remaining']===5
        && !$status['privileged'] && $status['message']==='' && $status['map_message']==='',
        'member text chat resets at Oman midnight and maps reset on the first of the month');
    set_setting('ai_limit_chat_daily','2');
    set_setting('ai_limit_member','1');
    $save('farm_map',1);
    $status=ai_chat_status($user);
    verify(!$status['map_remaining'] && str_contains($status['map_message'],'next month')
        && $status['remaining']===2 && !ai_allowed($user),'a full monthly tool allowance still permits text advice');
    rejected(fn()=>$save('farm_map',2),'map quota checked again when saving a turn');
    $save('garden_chat',2);
    verify(ai_used_this_month($user)===1 && ai_chat_status($user)['remaining']===1,
        'one saved message uses only one chat reply');
    $log('garden_chat',strtotime('today'));
    $status=ai_chat_status($user);
    verify(!$status['remaining'] && str_contains($status['message'],'midnight in Oman'),
        'today’s completed text replies count across conversations and gardens');
    rejected(fn()=>ai_chat_check($user,'garden_chat'),'daily limit blocks the next provider request');
    rejected(fn()=>$save('garden_chat',3),'a concurrent last reply cannot spend another chat credit');
    verify((int)val('SELECT COUNT(*) FROM garden_chat_turns WHERE user_id=?',[$id])===2
        && (int)val('SELECT COUNT(*) FROM ai_log WHERE user_id=?',[$id])===5,
        'failed reply commits leave neither a chat turn nor an extra charge');
    set_setting('ai_limit_chat_daily','0');
    set_setting('ai_limit_member','5');
    $status=ai_chat_status($user);
    verify(!$status['remaining'] && $status['message']===t('ai_chat_disabled') && $status['map_remaining']===4,
        'admins can turn off only text chat');
    set_setting('ai_limit_chat_daily','20');
    set_setting('ai_limit_member','0');
    $status=ai_chat_status($user);
    verify(!$status['remaining'] && !$status['map_remaining'] && $status['message']===t('ai_disabled')
        && $status['map_message']===t('ai_disabled'),'zero monthly member setting disables both AI paths');
    foreach (['is_admin'=>1,'expert_level'=>'field','champion'=>1] as $key=>$role) {
        $status=ai_chat_status([$key=>$role]+$user);
        verify($status['privileged'] && $status['remaining'] && $status['map_remaining'],
            'privileged allowance preserved for '.$key);
    }
    foreach (['en','ar'] as $lang) {
        $GLOBALS['LANG']=$lang;
        $labels=load_lang($lang);
        foreach (['ai_limit','ai_chat_limit','ai_failed','ai_not_connected','ai_chat_disabled','ai_disabled','ai_guest_limit'] as $key) {
            verify(!empty($labels[$key]) && t($key)!==$key,$lang.' message for '.$key);
        }
    }
    foreach ($saved as $key=>$value) {
        q('DELETE FROM settings WHERE k=?',[$key]);
        if ($value!==null) set_setting($key,$value);
    }
    $GLOBALS['LANG']=$language;
})();
