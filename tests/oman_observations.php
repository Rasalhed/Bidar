<?php
declare(strict_types=1);

// Synthetic OOMS reports only. Keep the tests independent of the public feed.
(function() {
    $hour=strtotime('2026-12-31 23:00 UTC');
    $body="SNOM66 OOMS 312300\r\nAAXX 31234\n"
        ."41254 36/// /3503 11013 20004 38054 40139\n333 10221 =\n"
        ."41240 35/115 /1405 10164 20047 30202 40237 =\n"
        ."41241 NIL=\n41242 36/// /1803 1//// 20058 3//// 40223\n333 10211 =\n"
        ."41244 36/// /0606 10000 20066 39767 40202 =\n41246 35/70 /2305 10162";
    $data=oman_decode_report('sn',$body,$hour+980,$hour+3800);
    verify(count($data)===3 && $data[41254]['observed_at']===$hour && $data[41254]['temperature']===-1.3
        && $data[41240]['temperature']===16.4 && (float)$data[41244]['temperature']===0.0,
        'Oman station temperatures cross UTC year boundary and exclude NIL, maxima and truncated records');
    foreach ([str_replace('OOMS','TEST',$body),str_replace('31234','31174',$body),
        str_replace('SNOM66','SMOM66',$body)] as $invalid) {
        verify(!oman_decode_report('sn',$invalid,$hour+900,$hour+1200),'reject mismatched station bulletin header');
    }
    verify(!oman_decode_report('sn',$body,$hour+900,$hour+6001)
        && !oman_decode_report('sn',$body,$hour-30*86400,$hour+1800)
        && !oman_decode_report('sn',$body,$hour+900,$hour-120)
        && !oman_fresh_readings($data,$hour+6001),'expired and future station data cannot appear as current');
    $prior=$GLOBALS['CFG'];
    $lang=lang();
    $GLOBALS['LANG']='en';
    $GLOBALS['CFG']['ai_mock']=true;
    $place=oman_place('jabal_akhdar','saiq')+['connected'=>true,'saved'=>true];
    $near=oman_nearby_stations($place,$place['elevation_m']);
    verify(isset($near[41254]) && $near[41254]<1.5 && !oman_nearby_stations($place,1600)
        && !oman_nearby_stations(['grid'=>'23.24,57.64']+$place,1990),
        'Saiq matches WMO 41254 while a different elevation or a distant garden does not');
    $uid=ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',
        ['Station reader','station-fixture@example.com','fixture',now()]);
    $calls=[];
    $hour=intdiv(now(),3600)*3600;
    $type=oman_report_type($hour);
    $stamp=gmdate('dH',$hour);
    $body=strtoupper($type)."OM66 OOMS {$stamp}00\nAAXX {$stamp}4\n41254 36/// /3503 10030 20004 38054 40139 =\n";
    $GLOBALS['CFG']['oman_observation_transport']=static function($url) use (&$calls,$body) {
        $calls[]=$url;
        verify(!db()->inTransaction(),'station fetch holds no database transaction');
        return [200,$body,now()];
    };
    q('DELETE FROM settings WHERE k=?',[OMAN_OBSERVATION_CACHE]);
    verify(!oman_observation($uid,['connected'=>false]+$place) && !$calls,'disconnected weather makes no station request');
    $observation=oman_observation($uid,$place);
    $again=oman_observation($uid,$place);
    verify($calls===[oman_report_url($type)] && $observation['id']===41254
        && (float)$again['temperature']===3.0 && $again['observed_at']===$hour,
        'one national request without location data supplies repeated station reads');
    $f=['fresh'=>true,'series'=>[$hour=>[0,2.9,83,2,'fair_night']],'issued_at'=>$hour];
    $size='full';
    $measured=view('local_weather',compact('place','f','observation','size'));
    $estimated=view('local_weather',compact('place','f','size'));
    $only=view('local_weather',['f'=>null]+compact('place','observation','size'));
    verify(str_contains($measured,'3.0°C') && str_contains($measured,'WMO 41254')
        && str_contains($measured,date('H:i',$hour).' GST') && str_contains($only,'3.0°C')
        && str_contains($estimated,'Hourly forecast') && str_contains($estimated,'2.9°C')
        && !str_contains($estimated,'Station reading') && weather_summary($f)['temperature']===2.9,
        'station reading is timed and attributed, forecast stays separate and clearly labelled on fallback');
    verify(!str_contains($only,'MET Norway') && str_contains($only,'https://met.caa.gov.om/en/weather-map/')
        && str_contains($estimated,'MET Norway</a></span>') && str_contains($measured,'Station reading · Oman'),
        'measured conditions, forecast temperature and the external official map have distinct sources');
    foreach (array_keys(site_languages()) as $locale) {
        $GLOBALS['LANG']=$locale;
        $link=$locale==='ar' ? 'https://met.caa.gov.om/خريطة-الطقس/' : 'https://met.caa.gov.om/en/weather-map/';
        foreach (['compact','brief','full'] as $size) {
            $f['series'][$hour][4]='';
            $card=view('local_weather',compact('place','f','observation','size'));
            verify(substr_count($card,'MET Norway')===1 && str_contains($card,$link)
                && str_contains($card,'3.0°C') && ($locale==='en' || !str_contains($card,'Oman Meteorology forecast map')),
                "source and official map visible in $locale $size card without a condition symbol");
        }
    }
    $GLOBALS['LANG']='en';
    garden_store_place($uid,$place,true);
    $input=chat_inputs($uid,[],'Weather?',false,true);
    verify((float)$input['garden']['nearby_station']['temperature_c']===3.0
        && !str_contains(garden_json($input),'41254') && !str_contains(garden_json($input),$place['grid'])
        && !isset(chat_inputs($uid,[],'Weather?',false,false)['garden']),
        'assistant receives only the observation and time with garden context enabled');
    q('DELETE FROM settings WHERE k=?',[OMAN_OBSERVATION_CACHE]);
    $GLOBALS['CFG']['oman_observation_transport']=static fn($url)=>[503,$body,now()];
    verify(oman_observation($uid,$place)===null,'unavailable station service yields no reading');
    q('DELETE FROM settings WHERE k=?',[OMAN_OBSERVATION_CACHE]);
    q('DELETE FROM users WHERE id=?',[$uid]);
    $GLOBALS['CFG']=$prior;
    $GLOBALS['LANG']=$lang;
})();
