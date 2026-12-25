<?php
declare(strict_types=1);

// Run in the disposable contract DB. A device or forecast may run without
// the owner's web session, and must not depend on their selected garden.
(function () {
    $make = static fn($name,$admin=0)=>ins('INSERT INTO users (name,email,pass_hash,is_admin,created_at) VALUES (?,?,?,?,?)',
        [$name,$name.'@example.org','fixture',$admin,now()]);
    $admin = ['id'=>$make('spaces-admin',1),'is_admin'=>1];
    $owner = $make('spaces-member');
    $other = $make('spaces-other');
    $space = static fn($uid)=>-ins('INSERT INTO garden_spaces (owner_id,created_at) VALUES (?,?)',[$uid,now()]);
    $garden = $space($owner);
    $unrelated = $space($other);
    $zones = $tokens = [];
    chat_storage();
    foreach ([$owner,$garden,$unrelated] as $key) {
        q("INSERT INTO garden_profiles (user_id,name,location,updated_at) VALUES (?,'Demo','Example',?)",[$key,now()]);
        q("INSERT INTO garden_chat_turns (user_id,thread,seq,question,answer,tool,draft,created_at)
            VALUES (?,'spaces',1,'question','answer','none','',?)",[$key,now()]);
        $tokens[$key] = bin2hex(random_bytes(32));
        $zones[$key] = ins("INSERT INTO garden_zones (user_id,name,settings,secret_hash,created_at) VALUES (?,'Demo','{}',?,?)",
            [$key,hash('sha256',$tokens[$key]),now()]);
    }
    $reading = ['action'=>'reading','vwc'=>20,'rain_mm'=>0,'standing'=>false,'measured_at'=>now()-5];
    garden_gateway($tokens[$garden],$reading);
    $sample = val('SELECT id FROM garden_samples WHERE user_id=? AND zone_id=?',[$garden,$zones[$garden]]);
    verify($sample && !val('SELECT 1 FROM garden_samples WHERE user_id=?',[$owner]),'secondary garden sensor writes only to its own zone');
    $run = ins("INSERT INTO garden_runs (user_id,zone_id,sample_id,start_at,seconds,litres,status,created_at,updated_at)
        VALUES (?,?,?,?,10,1,'approved',?,?)",[$garden,$zones[$garden],$sample,now()+600,now(),now()]);

    $prior=$GLOBALS['CFG'];
    $GLOBALS['CFG']['ai_mock']=true;
    $calls=[];
    $GLOBALS['CFG']['weather_transport']=static function($url) use (&$calls) {
        $calls[]=$url;
        return [503,'',[]];
    };
    q('INSERT INTO garden_sites (user_id,grid_key,enabled_at) VALUES (?,?,?)',[$garden,'20.38,56.43',now()]);
    garden_refresh_due($owner);
    garden_refresh_due($garden);
    verify($calls===[GARDEN_WEATHER_URL.'?lat=20.38&lon=56.43'] && !garden_forecast($owner),
        'a secondary garden refreshes its own connected location');
    admin_member_change($admin,$owner,'ban');
    q('UPDATE garden_sites SET grid_key=? WHERE user_id=?',['21.27,57.45',$garden]);
    garden_refresh_due($garden);
    verify(count($calls)===1 && !val('SELECT secret_hash FROM garden_zones WHERE id=?',[$zones[$owner]])
        && !val('SELECT secret_hash FROM garden_zones WHERE id=?',[$zones[$garden]])
        && val('SELECT status FROM garden_runs WHERE id=?',[$run])==='cancelled',
        'suspension stops weather, unpairs devices and cancels runs across gardens');
    $GLOBALS['CFG']=$prior;
    admin_member_change($admin,$owner,'unban');
    rejected(fn()=>garden_gateway($tokens[$garden],['action'=>'schedule']),'unbanning keeps additional gardens unpaired');
    erase_member_account($owner);
    verify(!val('SELECT 1 FROM garden_spaces WHERE owner_id=?',[$owner])
        && !val('SELECT 1 FROM garden_profiles WHERE user_id IN (?,?)',[$garden,$owner])
        && !val('SELECT 1 FROM garden_sites WHERE user_id=?',[$garden])
        && !val('SELECT 1 FROM garden_runs WHERE id=?',[$run])
        && !val('SELECT 1 FROM garden_chat_turns WHERE user_id=?',[$garden])
        && val('SELECT 1 FROM garden_profiles WHERE user_id=?',[$unrelated])
        && garden_gateway($tokens[$unrelated],$reading)['stored'],
        'account erasure clears every owned garden and preserves other members’ gardens and devices');
    erase_member_account($other);
})();
