<?php
declare(strict_types=1);

const GARDEN_WEATHER_URL='https://api.met.no/weatherapi/locationforecast/2.0/compact';

function garden_weather_parse(array $data,int $now): array
{
    $p=$data['properties']??[];
    $time=strtotime((string)($p['meta']['updated_at']??''));
    garden_require($time!==false && $time>=$now-12*3600 && $time<=$now+300);
    garden_require(($p['meta']['units']['precipitation_amount']??'')==='mm'
        && ($p['meta']['units']['air_temperature']??'')==='celsius');
    $hours=[];
    foreach($p['timeseries']??[] as $point) {
        $t=strtotime((string)($point['time']??''));
        if ($t===false || $t%3600 || $t+3600<=$now || $t>$now+60*3600) continue;
        $r=$point['data']['next_1_hours']['details']['precipitation_amount']??null;
        $c=$point['data']['instant']['details']['air_temperature']??null;
        if ($r===null || $c===null) continue;
        $hours[$t]=[garden_number($r,0,1000),garden_number($c,-90,65)];
    }
    ksort($hours);
    garden_require(count($hours)>=6);
    return ['issued_at'=>$time,'hours'=>$hours];
}

function garden_fetch_forecast(string $grid): void
{
    if (val('SELECT 1 FROM garden_forecasts WHERE grid_key=? AND fetched_at>?',[$grid,now()-10800])) return;
    garden_require((bool)preg_match('/^-?[0-9]+[.][0-9]{2},-?[0-9]+[.][0-9]{2}$/D',$grid));
    [$lat,$lon]=explode(',',$grid);
    garden_require(function_exists('curl_init'));
    $ch=curl_init(GARDEN_WEATHER_URL.'?'.http_build_query(['lat'=>$lat,'lon'=>$lon]));
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_USERAGENT=>'BidarGarden/1.0 https://thebidar.com/',CURLOPT_ENCODING=>'',
        CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,CURLOPT_MAXFILESIZE=>1500000]);
    $raw=curl_exec($ch);
    garden_require(curl_getinfo($ch,CURLINFO_HTTP_CODE)===200 && is_string($raw));
    $data=json_decode($raw,true);
    garden_require(is_array($data));
    $f=garden_weather_parse($data,now());
    $sql='INSERT INTO garden_forecasts (grid_key,issued_at,fetched_at,hours) VALUES (?,?,?,?)';
    $sql.=db_driver()==='mysql'
        ? ' ON DUPLICATE KEY UPDATE issued_at=VALUES(issued_at),fetched_at=VALUES(fetched_at),hours=VALUES(hours)'
        : ' ON CONFLICT(grid_key) DO UPDATE SET issued_at=excluded.issued_at,fetched_at=excluded.fetched_at,hours=excluded.hours';
    q($sql,[$grid,$f['issued_at'],now(),garden_json($f['hours'])]);
}

function garden_forecast(int $uid): ?array
{
    $f=one('SELECT s.grid_key,f.issued_at,f.hours,f.fetched_at FROM garden_sites s LEFT JOIN garden_forecasts f ON s.grid_key=f.grid_key WHERE s.user_id=?',[$uid]);
    if (!$f) return null;
    $f['fresh']=$f['issued_at']>=now()-43200 && $f['fetched_at']>=now()-21600;
    $f['days']=[];
    $f['series']=$f['fresh'] ? json_decode($f['hours'],true) : [];
    foreach ($f['series'] as $t=>[$r,$c]) {
        if ($t+3600<=now()) continue;
        $d=date('Y-m-d',$t);
        $v=$f['days'][$d]??[0,$c,$c,0];
        $f['days'][$d]=[$v[0]+$r,min($v[1],$c),max($v[2],$c),$v[3]+1];
    }
    return $f;
}

// Forecast totals only for covered hours. A missing hour must never read as dry.
function garden_forecast_rain(?array $f,int $from,int $until): ?float
{
    if (empty($f['fresh'])) return null;
    $rain=0.0;
    for ($h=$from-$from%3600;$h<$until;$h+=3600){
        if (!isset($f['series'][$h])) return null;
        $rain+=$f['series'][$h][0];
    }
    return $rain;
}

function garden_changes(int $uid,?array $f): array
{
    if (empty($f['days'])) return [];
    $rows=all("SELECT * FROM garden_tasks WHERE user_id=? AND category='watering' AND template_key='' AND completed_at=0 AND due_date BETWEEN ? AND ? ORDER BY due_date,id",[$uid,date('Y-m-d'),array_key_last($f['days'])]);
    $out=[];
    foreach($rows as $r){
        $day=$r['due_date'];
        $rain=$f['days'][$day][0]??0;
        if ($rain<=0) continue;
        foreach ($f['days'] as $next=>[$mm,$low,$high,$n]) {
            if ($next>$day && $n===24 && $mm==0){
                $out[$r['id']]=[$r,$next,$rain];
                break;
            }
        }
    }
    return $out;
}

function garden_weather_write(int $uid): void
{
    $action=post('act');
    if ($action==='disconnect') {
        q('DELETE FROM garden_sites WHERE user_id=?',[$uid]);
        return;
    }
    if ($action==='shift') {
        $f=garden_forecast($uid);
        $move=garden_changes($uid,$f)[garden_integer('id')]??null;
        garden_require($move && $move[1]===post('new_day') && $move[0]['due_date']===post('old_day') && (int)$f['issued_at']===(int)post('issued'));
        [$task,$next,$rain]=$move;
        garden_tx(function() use($uid,$task,$next,$rain,$f){
            garden_require(q("UPDATE garden_tasks SET due_date=? WHERE user_id=? AND id=? AND due_date=? AND completed_at=0 AND category='watering' AND template_key=''",
                [$next,$uid,$task['id'],$task['due_date']])->rowCount()===1);
            q('INSERT INTO garden_shifts (user_id,task_id,old_day,new_day,rain_mm,issued_at,approved_at) VALUES (?,?,?,?,?,?,?)',
              [$uid,$task['id'],$task['due_date'],$next,$rain,$f['issued_at'],now()]);
        });
        return;
    }
    if ($action==='connect') {
        garden_require(post('consent')==='1');
        $grid=sprintf('%.2F,%.2F',garden_number(post('lat'),-90,90),garden_number(post('lon'),-180,180));
        garden_tx(function() use($uid,$grid){
            q('DELETE FROM garden_sites WHERE user_id=?',[$uid]);
            q('INSERT INTO garden_sites (user_id,grid_key,enabled_at) VALUES (?,?,?)',[$uid,$grid,now()]);
        });
    } else {
        garden_require($action==='refresh');
        $grid=val('SELECT grid_key FROM garden_sites WHERE user_id=?',[$uid]);
        garden_require((bool)$grid);
    }
    $key='gardenWeather:'.$uid;
    garden_require(throttle_count($key,3600)<5);
    throttle_hit($key);
    try { garden_fetch_forecast($grid); }
    catch (DomainException $e) {
        throw new DomainException(garden_words('Location saved. Forecast unavailable. Check again later.', 'حُفظ الموقع وتعذّر تحديث التوقعات. حاول لاحقاً.'));
    }
}
