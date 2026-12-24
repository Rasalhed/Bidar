<?php
declare(strict_types=1);

// Simulate the provider and the repeated cron / page requests against a shared grid.
(function() {
    $time=now();
    $hour=$time-$time%3600;
    $meta=['updated_at'=>gmdate('c',$time-1800),'units'=>['precipitation_amount'=>'mm',
        'air_temperature'=>'celsius','relative_humidity'=>'%','wind_speed'=>'m/s']];
    $points=[];
    for ($i=0;$i<36;++$i) $points[]=['time'=>gmdate('c',$hour+3600*$i),'data'=>[
        'instant'=>['details'=>['air_temperature'=>32.4,'relative_humidity'=>48.5,'wind_speed'=>3.6]],
        'next_1_hours'=>['details'=>['precipitation_amount'=>0.5],'summary'=>['symbol_code'=>'rainshowers_day']]]];
    $source=['properties'=>['meta'=>$meta,'timeseries'=>$points]];
    $parsed=garden_weather_parse($source,$time);
    verify($parsed['hours'][$hour]===[0.5,32.4,48.5,3.6,'rainshowers_day'],'MET hourly rain, temperature, humidity, wind and symbol decoded');
    $bad=$source;
    $bad['properties']['meta']['units']['wind_speed']='knots';
    $bad['properties']['timeseries'][0]['data']['instant']['details']['relative_humidity']=120;
    $bad['properties']['timeseries'][0]['data']['next_1_hours']['summary']['symbol_code']='<unsafe>';
    verify(garden_weather_parse($bad,$time)['hours'][$hour]===[0.5,32.4,null,null,''],
        'invalid auxiliary fields remain unknown without discarding measured rain');
    $bad['properties']['meta']['units']['air_temperature']='fahrenheit';
    rejected(fn()=>garden_weather_parse($bad,$time),'mismatched temperature units refused');
    $old=['issued_at'=>$time,'fetched_at'=>$time,'hours'=>garden_json([$hour=>[0,21],$hour+3600=>[null,24]])];
    verify(garden_weather_series($old,$time)===[$hour=>[0,21]] && !garden_weather_covered($old,$time),
        'old cache rows remain readable and missing rainfall does not count as dry');
    verify(!garden_weather_series(['issued_at'=>$time-43201]+$old,$time)
        && !garden_weather_series(['fetched_at'=>$time-21601]+$old,$time)
        && !garden_weather_series(['hours'=>'{}']+$old,$time),'expired and malformed forecasts stay unavailable');

    $prior=$GLOBALS['CFG'];
    $GLOBALS['CFG']['ai_mock']=true;
    $uid=ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',
        ['Weather reader','weather-provider-fixture@example.com','fixture',$time]);
    $grid='22.47,58.11';
    $key='gardenMet:'.hash('sha256',$grid);
    $calls=[];
    $status=200;
    $GLOBALS['CFG']['weather_transport']=static function($url,$headers,$quick) use (&$calls,&$status,$source,$time) {
        $calls[]=[$url,$headers,$quick,db()->inTransaction()];
        return [$status,garden_json($source),['last-modified'=>$time-900,'expires'=>$time+13000]];
    };
    garden_refresh_due($uid);
    verify(!$calls && garden_forecast($uid)===null,'a disconnected garden cannot trigger weather downloads');
    q('INSERT INTO garden_sites (user_id,grid_key,enabled_at) VALUES (?,?,?)',[$uid,$grid,$time]);
    q('INSERT INTO garden_forecasts (grid_key,issued_at,fetched_at,hours) VALUES (?,?,?,?)',[$grid,$time,$time,$old['hours']]);
    garden_refresh_due($uid);
    garden_refresh_due($uid);
    garden_fetch_forecast($grid);
    $forecast=garden_forecast($uid);
    verify($calls===[[GARDEN_WEATHER_URL.'?lat=22.47&lon=58.11',[],true,false]]
        && $forecast['fresh'] && garden_forecast_rain($forecast,$time,$hour+3600*6)===3.0,
        'page refresh repairs broken coverage with a single rounded request outside transactions');
    q('UPDATE garden_forecasts SET fetched_at=? WHERE grid_key=?',[$time-11000,$grid]);
    $status=304;
    garden_fetch_forecast($grid);
    verify(count($calls)===1 && val('SELECT MAX(ts) FROM throttle WHERE k=?',[$key])==$time+13000,
        'provider expiry respected after the three-hour cache interval');
    q('DELETE FROM throttle WHERE k=?',[$key]);
    garden_fetch_forecast($grid);
    $reused=garden_forecast($uid);
    verify(count($calls)===2 && $calls[1][1]===['If-Modified-Since: '.gmdate('D, d M Y H:i:s',$time-900).' GMT']
        && $reused['issued_at']===$forecast['issued_at'] && $reused['fetched_at']>=$time && $reused['series']===$forecast['series'],
        'a conditional refresh preserves the model issue time and verified hours');
    q('UPDATE garden_forecasts SET fetched_at=? WHERE grid_key=?',[$time-22000,$grid]);
    q('DELETE FROM throttle WHERE k=?',[$key]);
    $status=503;
    garden_refresh_due($uid);
    garden_refresh_due($uid);
    verify(count($calls)===3 && !$calls[2][1] && !garden_forecast($uid)['fresh']
        && garden_forecast_rain(garden_forecast($uid),$time,$time+3600)===null,
        'provider outages are rate limited and never extend stale data');
    rejected(fn()=>garden_fetch_forecast('22.478,58.119'),'precise coordinates refused at weather boundary');
    rejected(fn()=>garden_fetch_forecast('23.52,190.00'),'invalid longitude refused at weather boundary');
    $GLOBALS['CFG']=$prior;
})();
