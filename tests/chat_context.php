<?php
declare(strict_types=1);

(function () {
    $cfg=$GLOBALS['CFG'];
    $GLOBALS['CFG']['weather_transport']=static function () { throw new RuntimeException('No live forecast in chat fixtures'); };
    $owner=ins("INSERT INTO users (name,email,pass_hash,wilayat,created_at) VALUES ('Private person','context@example.org','fixture','muscat',?)",[now()]);
    $key=-ins('INSERT INTO garden_spaces (owner_id,created_at) VALUES (?,?)',[$owner,now()]);
    $turns=[];
    for ($i=1;$i<=14;$i++) $turns[]=['created_at'=>now(),'question'=>'Issue '.$i.' '.str_repeat('؟',1700),
        'answer'=>str_repeat('A',2150),'draft'=>'private draft','thread'=>'private thread'];
    $basic=chat_inputs($key,$turns,'What should I check next?',false,false);
    $history=$basic['conversation'];
    verify(count($history)===12 && str_starts_with($history[0]['user'],'Issue 3 ')
        && mb_strlen($history[0]['assistant'])<=850 && $history[11]['assistant']===$turns[13]['answer']
        && $history[10]['user']===$turns[12]['question'] && !str_contains(garden_json($basic),'private')
        && !isset($basic['garden']) && !isset($basic['seasonal_checks']),
        'advice keeps recent dialogue and full latest exchanges without drafts or unselected garden data');

    add_plant($owner,['crop'=>'grape','plant_ref'=>'Private tag']);
    $first=add_plant($key,['crop'=>'mango','plant_ref'=>'Private tag','qty'=>3,'age_band'=>'young',
        'irrigation'=>'drip','water'=>'well','notes'=>'Private notes','name_en'=>'Private name']);
    for ($i=0;$i<61;++$i) add_plant($key,['crop'=>'fig','plant_ref'=>'F'.$i]);
    add_plant($key,['crop'=>'fig','qty'=>0,'plant_ref'=>'F61','irrigation'=>'Private']);
    q('INSERT INTO garden_map (plant_id,user_id,x,y,zone_id) VALUES (?,?,2,3,0)',[$first,$key]);
    q("INSERT INTO garden_tasks (user_id,category,plant_ref,due_date,template_key,title,created_at)
        VALUES (?,'watering','Private tag',?,'check_outlets','Private task',?)",[$key,date('Y-m-d'),now()]);
    q("INSERT INTO garden_observations (user_id,observed_date,rain,moisture,notes,created_at)
        VALUES (?,?,'none','dry','Private observation',?)",[$key,date('Y-m-d'),now()]);
    $garden=chat_context($key);
    verify($garden['crops'][0]['crop']==='mango' && $garden['crops'][0]['irrigation']===['drip']
        && $garden['crops'][1]['known_qty']===61 && $garden['crops'][1]['quantity_incomplete']
        && $garden['open_tasks'][0]['crop']==='mango' && $garden['open_tasks'][0]['check']==='check_outlets'
        && $garden['recent_checks'][0]['moisture']==='dry' && count($garden['open_tasks'])===1
        && !preg_match('/Private|grape/',garden_json($garden)),
        'crop summary includes early plantings, unknown quantities and relevant task checks only for the active garden');

    $choice=['wilayat'=>'jabal_akhdar','town'=>'saiq','mode'=>'town','grid'=>oman_place('jabal_akhdar','saiq')['grid']];
    garden_tx(fn()=>garden_store_place($key,$choice,false));
    $advice=chat_inputs($key,[],'How do my plants look?',false,true);
    verify($advice['garden']['area_type']==='highlands' && $advice['garden']['elevation_m']===1964.0
        && $advice['garden']['elevation_estimated'] && !isset($advice['garden']['forecast'])
        && isset($advice['seasonal_checks']['mango']) && !preg_match('/saiq|jabal_akhdar|23[.]07|Private/i',garden_json($advice)),
        'shared terrain, estimated height and seasonal checks omit the location and disconnected forecasts');
    q("INSERT INTO garden_profiles (user_id,name,elevation,updated_at) VALUES (?,'Private plot','Private entry',?)",[$key,now()]);
    $heights=chat_inputs($key,[],'Elevation?',false,true)['garden'];
    verify(!isset($heights['elevation_m']) && !str_contains(garden_json($heights),'Private'),
        'free text in a manual elevation is never shared');
    q("UPDATE garden_profiles SET elevation='0' WHERE user_id=?",[$key]);
    garden_tx(fn()=>garden_store_place($key,$choice,true));
    $hours=[];
    $hour=now()-now()%3600;
    for ($i=0;$i<10;$i++) $hours[$hour+3600*$i]=[0,19,50,2,'fair_day'];
    q('DELETE FROM garden_forecasts WHERE grid_key=?',[$choice['grid']]);
    q('INSERT INTO garden_forecasts (grid_key,issued_at,fetched_at,hours) VALUES (?,?,?,?)',[$choice['grid'],now(),now(),garden_json($hours)]);
    $advice=chat_inputs($key,[],'Watering?',false,true)['garden'];
    $drawing=chat_inputs($key,[],'Map',true,true)['garden'];
    verify($advice['elevation_m']===0.0 && !$advice['elevation_estimated'] && $advice['forecast']['this_hour_c']===19
        && !str_contains(garden_json($advice),$choice['grid']) && !isset($drawing['forecast'])
        && !isset($drawing['elevation_m']) && count($drawing['map'])===1,
        'consented advice uses fresh forecast and manual elevation while map requests stay focused on the drawing');
    $GLOBALS['CFG']=$cfg;
})();
