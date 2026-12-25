<?php
declare(strict_types=1);

(function () {
    $language=$GLOBALS['LANG']??'ar';
    $keys=['ai_limit_member','ai_limit_tools_daily','ai_limit_chat_daily'];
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
    $log('farm_map',strtotime('today')-1);
    $status=ai_chat_status($user);
    verify($status['limit']===20 && $status['remaining']===20 && $status['map_remaining']===5
        && !$status['privileged'] && $status['message']==='' && $status['map_message']==='',
        '20 text replies and 5 other tool uses reset at Oman midnight');
    set_setting('ai_limit_member','40');
    verify(ai_limit_for($user)===5,'an old monthly override does not become a daily cap');
    foreach (['heal','garden_plan','qa','farm_map'] as $kind) $log($kind,strtotime('today'));
    verify(ai_allowed($user) && ai_chat_status($user)['map_remaining']===1,
        'tool results at midnight count towards the new day across features');
    verify(ai_record_tool($user,'irrigate_ai') && !ai_record_tool($user,'heal') && ai_tools_used_today($user)===5,
        'a second pending request cannot spend the last tool use twice');
    verify(!ai_allowed($user) && ai_chat_status($user)['remaining']===20,
        'five tool uses stop additional tools while leaving all 20 chat replies available');
    rejected(fn()=>ai_chat_check($user,'farm_map'),'map drafts share the five-use tool budget');
    q('DELETE FROM ai_log WHERE user_id=? AND ts>=?',[$id,strtotime('today')]);
    for ($i=0;$i<20;++$i) $log('garden_chat',now());
    $status=ai_chat_status($user);
    verify(!$status['remaining'] && $status['map_remaining']===5 && ai_allowed($user),
        '20 text replies still leave all five tool uses available');
    q('DELETE FROM ai_log WHERE user_id=? AND ts>=?',[$id,strtotime('today')]);
    set_setting('ai_limit_member','0');
    verify(!ai_allowed($user) && !ai_chat_status($user)['remaining'],
        'an explicit previous shutdown persists until an admin sets the new allowance');
    set_setting('ai_limit_chat_daily','2');
    set_setting('ai_limit_tools_daily','1');
    $save('farm_map',1);
    $status=ai_chat_status($user);
    verify(!$status['map_remaining'] && str_contains($status['map_message'],'midnight in Oman')
        && $status['remaining']===2 && !ai_allowed($user),'an exhausted daily tool allowance still permits text advice');
    rejected(fn()=>$save('farm_map',2),'map quota checked again when saving a turn');
    $save('garden_chat',2);
    verify(ai_tools_used_today($user)===1 && ai_chat_status($user)['remaining']===1,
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
    set_setting('ai_limit_tools_daily','5');
    $status=ai_chat_status($user);
    verify(!$status['remaining'] && $status['message']===t('ai_chat_disabled') && $status['map_remaining']===4,
        'admins can turn off only text chat');
    set_setting('ai_limit_chat_daily','20');
    set_setting('ai_limit_tools_daily','0');
    $status=ai_chat_status($user);
    verify(!$status['remaining'] && !$status['map_remaining'] && $status['message']===t('ai_disabled')
        && $status['map_message']===t('ai_disabled'),'zero daily tool allowance disables both AI paths');
    verify(!ai_privileged(['expert_level'=>'field']+$user),'an unreviewed title does not unlock the expert allowance');
    set_pref($id,'expert_approved_level','field');
    foreach (['is_admin'=>1,'expert_level'=>'field','champion'=>1] as $key=>$role) {
        $status=ai_chat_status([$key=>$role]+$user);
        verify($status['privileged'] && $status['remaining'] && $status['map_remaining'],
            'privileged allowance preserved for '.$key);
    }
    q("DELETE FROM user_prefs WHERE user_id=? AND k='expert_approved_level'",[$id]);
    foreach (array_keys(site_languages()) as $lang) {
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
