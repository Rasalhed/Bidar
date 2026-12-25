<?php
declare(strict_types=1);

(function () {
    $config=$GLOBALS['CFG'];
    $post=$_POST;
    $GLOBALS['CFG']['ai_mock']=true;
    $GLOBALS['CFG']['weather_transport']=static function() {
        throw new RuntimeException('A connected fixture must use its own seeded weather grid.');
    };
    $member=static fn(string $slug)=>ins('INSERT INTO users (name,email,wilayat,pass_hash,created_at) VALUES (?,?,?,?,?)',
        ['Map reader','location-'.$slug.'@example.com',$slug,'fixture',now()]);
    $uid=$member('muscat');
    $other=$member('salalah');
    $town='g289311';
    $coast=oman_place('muscat',$town);
    $mountain=oman_place('hamra','jabal_shams');
    verify($coast && $mountain && $coast['grid']==='23.57,58.61' && $mountain['area']==='highlands'
        && $coast['grid']!==$mountain['grid'],'extended city and named highland town resolve to separate forecast grids');
    verify(!oman_place('salalah',$town) && !oman_place('muscat','jabal_shams') && !oman_place('invalid')
        && !oman_place('muscat','g999999999999') && !oman_place('muscat','g12.3'),
        'unknown and mismatched wilayats or towns do not resolve');
    set_pref($uid,'town',$town);
    set_pref($other,'town','jabal_shams');
    $place=garden_place($uid);
    verify(!$place['saved'] && !$place['connected'] && $place['grid']===$coast['grid'] && !garden_forecast($uid)
        && account_place($other)['grid']===oman_place('salalah')['grid'],
        'an account suggests its city or falls back to its own wilayat without enrolling in weather');

    $write=static function(array $form) use ($uid) {
        $_POST=$form;
        garden_weather_write($uid);
    };
    $choice=['act'=>'connect','place_mode'=>'town','wilayat'=>'hamra','town'=>'jabal_shams'];
    rejected(fn()=>$write($choice),'a named town requires forecast consent');
    $choice['consent']='1';
    rejected(fn()=>$write(['wilayat'=>'muscat']+$choice),'a foreign town cannot be substituted for a valid selection');
    rejected(fn()=>$write(['setting'=>'unknown']+$choice),'unrecognised growing conditions refused');
    verify(!garden_place($uid)['saved'],'an invalid connection leaves the garden unchanged');
    $_POST=$choice;
    $offline=garden_place_input(false);
    scene_storage();
    garden_tx(fn()=>garden_store_place($uid,$offline,false));
    $place=garden_place($uid);
    verify($place['saved'] && !$place['connected'] && $place['grid']===$mountain['grid'] && !garden_forecast($uid),
        'a private garden can save its own town without enabling a provider');

    $ids=[];
    foreach ([['weather','hamra'],['ministry','muscat'],['weather',''],['ministry','hamra'],['weather','salalah']] as [$kind,$slug]) {
        $ids[]=ins('INSERT INTO alerts (kind,wilayat,created_at) VALUES (?,?,?)',[$kind,$slug,now()]);
    }
    $visible=array_column(member_alerts(['id'=>$uid,'wilayat'=>'muscat'],30),'id');
    verify(array_values(array_intersect($ids,$visible))===array_slice($ids,0,3),
        'the dashboard includes weather for a separate garden alongside national and home bulletins');

    $now=now();
    $hour=$now-$now%3600;
    foreach ([$coast['grid']=>32,$mountain['grid']=>11,'22.71,58.13'=>25] as $grid=>$temp) {
        $series=[];
        for ($i=0;$i<24;$i++) $series[$hour+$i*3600]=[0,$temp,65,3,'fair_day'];
        q('INSERT INTO garden_forecasts (grid_key,issued_at,fetched_at,hours) VALUES (?,?,?,?)',
            [$grid,$now,$now,garden_json($series)]);
    }
    $write(['lat'=>'22.71445','lon'=>'58.13175']+$choice);
    $place=garden_place($uid);
    verify($place['connected'] && $place['grid']===$mountain['grid'] && account_place($uid)['grid']===$coast['grid']
        && weather_summary(garden_forecast($uid))['temperature']===11,
        'a garden can differ from the account and directory coordinates take priority over posted numbers');
    q('INSERT INTO garden_sites (user_id,grid_key,enabled_at) VALUES (?,?,?)',[$other,$mountain['grid'],$now]);
    $old=garden_place($other);
    verify($old['mode']==='manual' && $old['grid']===$mountain['grid'] && $old['connected'],
        'a legacy weather grid remains authoritative when the account wilayat differs');
    $write(['wilayat'=>'muscat','town'=>$town,'setting'=>'foothills']+$choice);
    $place=garden_place($uid);
    verify($place['grid']===$coast['grid'] && $place['area']==='foothills'
        && weather_summary(garden_forecast($uid))['temperature']===32
        && weather_summary(garden_forecast($other))['temperature']===11 && garden_place($other)===$old,
        'changing the city and local terrain selects the matching forecast for this garden alone');
    $write(['act'=>'disconnect']);
    verify(!garden_forecast($uid) && garden_place($uid)['town']===$town && !garden_place($uid)['connected'],
        'disconnect retains a named town without weather access');

    $manual=['act'=>'connect','lat'=>'22.71445','lon'=>'58.13175','custom'=>'Test hillside','setting'=>'interior'];
    $_POST=$manual;
    rejected(fn()=>garden_place_input(false),'manual coordinates cannot be stored without weather consent');
    rejected(fn()=>$write($manual),'legacy manual connection also requires consent');
    $manual['consent']='1';
    rejected(fn()=>$write(['lat'=>'48.20']+$manual),'manual coordinate outside supported bounds refused');
    $write($manual);
    $place=garden_place($uid);
    $saved=garden_map_option($uid,'place');
    verify($place['mode']==='manual' && $place['label']==='Test hillside' && $place['grid']==='22.71,58.13'
        && $place['area']==='interior' && !array_intersect(['grid','lat','lon'],array_keys($saved))
        && weather_summary(garden_forecast($uid))['temperature']===25,
        'legacy coordinates retain only the two-decimal grid, with a separate name and area');
    $write(['act'=>'disconnect']);
    verify(!garden_forecast($uid) && !garden_map_option($uid,'place') && !garden_place($uid)['saved']
        && garden_place($uid)['grid']===$coast['grid'] && garden_place($other)===$old,
        'manual disconnect removes the custom location and leaves other gardens untouched');
    $_POST=$post;
    $GLOBALS['CFG']=$config;
})();

(function () {
    $post=$_POST;
    $session=$_SESSION;
    $owner=ins("INSERT INTO users (name,email,wilayat,pass_hash,created_at) VALUES ('Local grower','heights@example.org','muscat','fixture',?)",[now()]);
    $_SESSION=['uid'=>$owner];
    $inputs=static fn(int $key)=>garden_plan_inputs($key,['crop'=>'mango','age'=>'','qty'=>1],'2029-01-01',1);
    verify($inputs($owner)['elevation_m']===null,'an unsaved location suggestion does not determine the garden height');
    $town=['place_mode'=>'town','wilayat'=>'jabal_akhdar','town'=>'saiq','name'=>'Upper garden'];
    $_POST=$town;
    garden_tx(fn()=>garden_store_place($owner,garden_place_input(false),false));
    verify($inputs($owner)['elevation_m']===1964 && $inputs($owner)['elevation_estimated']
        && !garden_place($owner)['connected'],'first location works before a garden profile exists without weather consent');
    $_POST=$town+['elevation_auto'=>'1','elevation'=>'8888'];
    garden_profile_save($owner,true);
    verify($inputs($owner)['elevation_m']===1964 && garden_plan_shared($inputs($owner))['elevation_m']===1964.0,
        'automatic elevation comes from the town ID even with a stale browser preview');
    $_POST=['place_mode'=>'town','wilayat'=>'muscat','town'=>'g289311','name'=>'Second garden'];
    $other=garden_profile_save($owner,true,true);
    verify($other<0 && $inputs($other)['elevation_m']===9 && $inputs($owner)['elevation_m']===1964,
        'each garden follows its own location without a browser preview');
    $_POST=['place_mode'=>'town','wilayat'=>'muscat','town'=>''];
    garden_tx(fn()=>garden_store_place($owner,garden_place_input(false),false));
    verify($inputs($owner)['elevation_m']===23,'updating only the garden location updates an automatic height');
    $_POST=$town+['elevation'=>'0'];
    garden_profile_save($owner,true);
    verify($inputs($owner)['elevation_m']==='0' && !$inputs($owner)['elevation_estimated'],'manual zero is a valid override');
    q('UPDATE garden_profiles SET elevation=? WHERE user_id=?',['1975.5',$owner]);
    $_POST=['place_mode'=>'town','wilayat'=>'salalah'];
    garden_tx(fn()=>garden_store_place($owner,garden_place_input(false),false));
    verify($inputs($owner)['elevation_m']==='1975.5','changing a weather location preserves measured or imported heights');
    $_POST=$town+['elevation_auto'=>'1','elevation'=>'1964'];
    garden_profile_save($owner,true);
    verify($inputs($owner)['elevation_m']===1964 && $inputs($owner)['elevation_estimated'],
        'switching back to automatic removes the override');
    $_POST=['place_mode'=>'manual','lat'=>'23.07','lon'=>'57.64'];
    garden_tx(fn()=>garden_store_place($owner,garden_place_input(true),true));
    verify($inputs($owner)['elevation_m']===null && $inputs($other)['elevation_m']===9,
        'a manually positioned garden never inherits a directory height from the same rounded coordinates');
    $_POST=$post;
    $_SESSION=$session;
})();
