<?php
declare(strict_types=1);

// The same owner, plant references and grid positions must work independently
// across several gardens. All data here is synthetic and local to the test DB.
(function () {
    $session=$_SESSION;
    $post=$_POST;
    $owner=ins("INSERT INTO users (name,email,pass_hash,created_at) VALUES ('Gardener','spaces@example.org','fixture',?)",[now()]);
    $_SESSION=['uid'=>$owner];
    $make=static function($current,$name,$wilayat,$town) {
        $_POST=['place_mode'=>'town','name'=>$name,'wilayat'=>$wilayat,'town'=>$town];
        return garden_profile_save($current,true,true);
    };
    rejected(fn()=>$make($owner,'No location','',''),'missing garden location rejected');
    rejected(fn()=>$make($owner,'Wrong town','muscat','jabal_shams'),'invalid town cannot create garden');
    $first=$make($owner,'East','muscat','g289311');
    $second=$make($first,'West','hamra','jabal_shams');
    $third=$make($second,'North','nizwa','');
    verify($first===$owner && $second<0 && garden_available($owner)===[$owner,$second,$third]
        && garden_current($owner)===$third,'three gardens with independent keys for the same owner');
    $delete=static function($key) {
        $_POST=['act'=>'delete_garden','confirm'=>'1','token'=>garden_delete_request($key)['token']];
        garden_delete_confirm($key);
    };
    $plants=[];
    foreach ([$first=>'Lime',$second=>'Mango',$third=>'Pear'] as $key=>$name) {
        farm_apply($key,farm_json_records(garden_json([
            ['kind'=>'site','ref'=>'S','name'=>'Imported','locality'=>'Elsewhere'],
            ['kind'=>'plant','ref'=>'P1','name_en'=>$name,'cell'=>'A1'],
        ])));
        $plants[$key]=(int)plants_of($key)[0]['id'];
        q("INSERT INTO diagnoses (user_id,plant_id,note,created_at) VALUES (?,?,'Check',?)",[$owner,$plants[$key],now()]);
        q("INSERT INTO garden_chat_turns (user_id,thread,seq,question,answer,tool,draft,created_at)
            VALUES (?,'local',1,'Question','Answer','none','',?)",[$key,now()]);
    }
    verify(garden_place($second)['town']==='jabal_shams' && garden_place($third)['wilayat']==='nizwa'
        && val('SELECT name FROM garden_profiles WHERE user_id=?',[$second])==='West'
        && (int)val('SELECT plant_id FROM garden_map WHERE user_id=?',[$third])===$plants[$third],
        'same reference and cell on three imported maps retain the chosen names and locations');
    garden_activate($owner,$second);
    $_POST=['name'=>'Hills','place_mode'=>'town','wilayat'=>'hamra','town'=>'jabal_shams',
        'soil'=>'Sample','irrigation'=>'Drip','water_source'=>'Well','visit_schedule'=>'Weekly'];
    garden_profile_save($second);
    $_POST=['name'=>'Plot 2','place_mode'=>'town','wilayat'=>'salalah','elevation'=>'150'];
    garden_profile_save($second,true);
    $profile=one('SELECT * FROM garden_profiles WHERE user_id=?',[$second]);
    verify($profile['soil']==='Sample' && $profile['irrigation']==='Drip' && $profile['water_source']==='Well'
        && $profile['visit_schedule']==='Weekly' && $profile['name']==='Plot 2'
        && garden_place($second)['wilayat']==='salalah' && garden_place($owner)['town']==='g289311',
        'editing a location from the map preserves detailed profile data and neighbouring gardens');
    $token=csrf_token();
    $delete($second);
    verify(garden_current($owner)===$first && csrf_token()!==$token && !garden_owner_id($second)
        && !val('SELECT 1 FROM garden_chat_turns WHERE user_id=?',[$second])
        && !val('SELECT 1 FROM garden_map WHERE user_id=?',[$second])
        && (int)val('SELECT COUNT(*) FROM diagnoses WHERE user_id=? AND plant_id<>0',[$owner])===2
        && (int)val('SELECT COUNT(*) FROM diagnoses WHERE user_id=? AND plant_id=?',[$owner,$plants[$third]])===1,
        'removing a secondary garden selects a survivor and detaches just its own plant links');
    rejected(fn()=>garden_activate($owner,$second),'removed garden cannot be selected');
    $delete($first);
    verify(garden_available($owner)===[$third] && garden_current($owner)===$third
        && count(plants_of($third))===1 && garden_place($third)['wilayat']==='nizwa',
        'removing the original garden leaves its sibling visible and intact');
    $delete($third);
    verify(garden_current($owner)===$owner && !plants_of($owner) && !garden_place($owner)['saved'],
        'deleting the last garden allows a fresh setup');
    $_SESSION=$session;
    $_POST=$post;
})();
