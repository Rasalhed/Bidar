<?php
declare(strict_types=1);

const GARDEN_WEATHER_URL='https://api.met.no/weatherapi/locationforecast/2.0/compact';
const GARDEN_WEATHER_INTERVAL=10800; // MET Locationforecast minimum outside the Nordic region.

function garden_weather_optional(mixed $value, float $limit): ?float
{
    return is_numeric($value) && is_finite((float)$value) && $value>=0 && $value<=$limit ? (float)$value : null;
}

function garden_weather_parse(array $data,int $now): array
{
    $p=$data['properties']??[];
    $updated=$p['meta']['updated_at']??null;
    $time=is_string($updated) ? strtotime($updated) : false;
    garden_require($time!==false && $time>=$now-12*3600 && $time<=$now+300);
    $units=$p['meta']['units']??[];
    garden_require(($units['precipitation_amount']??'')==='mm' && ($units['air_temperature']??'')==='celsius'
        && is_array($p['timeseries']??null));
    $hours=[];
    foreach($p['timeseries'] as $point) {
        $t=is_string($point['time']??null) ? strtotime($point['time']) : false;
        if ($t===false || $t%3600 || $t+3600<=$now || $t>$now+60*3600) continue;
        $next=$point['data']['next_1_hours']??[];
        $instant=$point['data']['instant']['details']??[];
        $r=$next['details']['precipitation_amount']??null;
        $c=$instant['air_temperature']??null;
        if ($r===null || $c===null) continue;
        $rh=($units['relative_humidity']??'')==='%' ? garden_weather_optional($instant['relative_humidity']??null,100) : null;
        $wind=($units['wind_speed']??'')==='m/s' ? garden_weather_optional($instant['wind_speed']??null,150) : null;
        $symbol=$next['summary']['symbol_code']??'';
        if (!is_string($symbol) || !preg_match('/^[a-z_]{1,60}$/D',$symbol)) $symbol='';
        $hours[$t]=[garden_number($r,0,1000),garden_number($c,-90,65),$rh,$wind,$symbol];
    }
    ksort($hours);
    garden_require(count($hours)>=6);
    return ['issued_at'=>$time,'hours'=>$hours];
}

// Both old [rain, temperature] rows and the extended hourly series are valid.
// Invalid or missing values cannot satisfy the irrigation coverage check.
function garden_weather_series(array $row,int $now): array
{
    if (($row['issued_at']??0)<$now-43200 || $row['issued_at']>$now+300
        || ($row['fetched_at']??0)<$now-21600 || $row['fetched_at']>$now+300) return [];
    $hours=json_decode((string)($row['hours']??''),true);
    if (!is_array($hours)) return [];
    foreach ($hours as $t=>$v) {
        if (!is_int($t) || $t%3600 || $t+3600<=$now || $t>$now+60*3600
            || !is_array($v) || garden_weather_optional($v[0]??null,1000)===null
            || !is_numeric($v[1]??null) || $v[1]<-90 || $v[1]>65) unset($hours[$t]);
    }
    ksort($hours);
    return $hours;
}

function garden_weather_covered(array $row,int $now): bool
{
    $hours=garden_weather_series($row,$now);
    $start=$now-$now%3600;
    for ($i=0;$i<6;++$i) if (!isset($hours[$start+3600*$i])) return false;
    return true;
}

// Claim the rounded grid before contacting MET so simultaneous visitors and
// the cron job share a single attempt. No transaction spans a network call.
function garden_weather_claim(string $grid,string $key): bool
{
    if (val('SELECT 1 FROM throttle WHERE k=? AND ts>?',[$key,now()])) return false;
    $claimed=false;
    garden_tx(function() use ($grid,$key,&$claimed) {
        $sql="INSERT INTO garden_forecasts (grid_key,issued_at,fetched_at,hours) VALUES (?,0,0,'[]')";
        $sql.=db_driver()==='mysql' ? ' ON DUPLICATE KEY UPDATE grid_key=VALUES(grid_key)' : ' ON CONFLICT(grid_key) DO NOTHING';
        q($sql,[$grid]);
        if (val('SELECT 1 FROM throttle WHERE k=? AND ts>?',[$key,now()])) return;
        q('DELETE FROM throttle WHERE k=?',[$key]);
        // Failed connections also back off, without altering the cached forecast.
        q('INSERT INTO throttle (k,ts) VALUES (?,?)',[$key,now()+300]);
        $claimed=true;
    });
    return $claimed;
}

function garden_weather_request(string $grid,int $modified,bool $quick): array
{
    [$lat,$lon]=explode(',',$grid);
    $url=GARDEN_WEATHER_URL.'?'.http_build_query(['lat'=>$lat,'lon'=>$lon]);
    $headers=$modified ? ['If-Modified-Since: '.gmdate('D, d M Y H:i:s',$modified).' GMT'] : [];
    if (cfg('ai_mock')) {
        $fixture=cfg('weather_transport');
        garden_require(is_callable($fixture));
        return $fixture($url,$headers,$quick);
    }
    garden_require(function_exists('curl_init'));
    $ch=curl_init($url);
    $dates=[];
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_USERAGENT=>'BidarGarden/1.0 https://thebidar.com/',CURLOPT_ENCODING=>'',
        CURLOPT_CONNECTTIMEOUT_MS=>$quick?900:5000,CURLOPT_TIMEOUT_MS=>$quick?2000:12000,
        CURLOPT_MAXFILESIZE=>1500000,CURLOPT_HTTPHEADER=>$headers,
        CURLOPT_HEADERFUNCTION=>static function($ch,$line) use (&$dates) {
            if (preg_match('/^(Expires|Last-Modified):\s*(.+)/i',$line,$m)) {
                $dates[strtolower($m[1])]=strtotime(trim($m[2])) ?: 0;
            }
            return strlen($line);
        }]);
    $raw=curl_exec($ch);
    garden_require(is_string($raw) && strlen($raw)<=1500000);
    return [(int)curl_getinfo($ch,CURLINFO_HTTP_CODE),$raw,$dates];
}

function garden_fetch_forecast(string $grid,bool $quick=false): void
{
    garden_require((bool)preg_match('/^(-?[0-9]{1,2}[.][0-9]{2}),(-?[0-9]{1,3}[.][0-9]{2})$/D',$grid,$parts)
        && abs((float)$parts[1])<=90 && abs((float)$parts[2])<=180);
    $cached=one('SELECT * FROM garden_forecasts WHERE grid_key=?',[$grid])??[];
    $covered=garden_weather_covered($cached,now());
    if ($covered && $cached['fetched_at']>now()-GARDEN_WEATHER_INTERVAL) return;
    $key='gardenMet:'.hash('sha256',$grid);
    if (!garden_weather_claim($grid,$key)) {
        garden_require((bool)garden_weather_series($cached,now()));
        return;
    }
    $modified=$covered ? (int)val('SELECT MAX(ts) FROM throttle WHERE k=?',[$key.':modified']) : 0;
    [$status,$body,$dates]=garden_weather_request($grid,$modified,$quick);
    $until=max(now()+GARDEN_WEATHER_INTERVAL,$dates['expires']??0);
    if (in_array($status,[200,203,304],true)) q('UPDATE throttle SET ts=? WHERE k=?',[$until,$key]);
    if ($status===304 && $modified && garden_weather_covered($cached,now())) {
        q('UPDATE garden_forecasts SET fetched_at=? WHERE grid_key=?',[now(),$grid]);
        return;
    }
    if ($status===203) error_log('MET Norway forecast API version deprecated');
    garden_require($status===200 || $status===203);
    $data=json_decode($body,true);
    garden_require(is_array($data));
    $f=garden_weather_parse($data,now());
    garden_require(!$covered || $f['issued_at']>=$cached['issued_at']);
    garden_tx(function() use ($grid,$f,$dates,$key) {
        // The cache cleanup job may have removed an expired row during the request.
        $sql='INSERT INTO garden_forecasts (grid_key,issued_at,fetched_at,hours) VALUES (?,?,?,?)';
        $sql.=db_driver()==='mysql'
            ? ' ON DUPLICATE KEY UPDATE issued_at=VALUES(issued_at),fetched_at=VALUES(fetched_at),hours=VALUES(hours)'
            : ' ON CONFLICT(grid_key) DO UPDATE SET issued_at=excluded.issued_at,fetched_at=excluded.fetched_at,hours=excluded.hours';
        q($sql,[$grid,$f['issued_at'],now(),garden_json($f['hours'])]);
        q('DELETE FROM throttle WHERE k=?',[$key.':modified']);
        if (($dates['last-modified']??0)>0) {
            q('INSERT INTO throttle (k,ts) VALUES (?,?)',[$key.':modified',$dates['last-modified']]);
        }
    });
}

// Private pages may refresh a connected site without relying on cron. A
// provider outage does not block unrelated garden work or extend stale data.
function garden_refresh_due(int $uid): void
{
    $owner = garden_owner_sql('s.user_id');
    $grid=val("SELECT s.grid_key FROM garden_sites s JOIN users u ON u.id=$owner WHERE s.user_id=? AND u.banned=0",[$uid]);
    if (!$grid) return;
    try { garden_fetch_forecast($grid,true); }
    catch (DomainException $e) { /* The page reports unavailable or expired coverage. */ }
}

function garden_forecast(int $uid): ?array
{
    $f=one('SELECT s.grid_key,f.issued_at,f.hours,f.fetched_at FROM garden_sites s LEFT JOIN garden_forecasts f ON s.grid_key=f.grid_key WHERE s.user_id=?',[$uid]);
    if (!$f) return null;
    $f['series']=garden_weather_series($f,now());
    $f['fresh']=(bool)$f['series'];
    $f['days']=[];
    foreach ($f['series'] as $t=>[$r,$c]) {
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
        scene_storage();
        garden_tx(function() use($uid) {
            chat_lock_map($uid);
            q('DELETE FROM garden_sites WHERE user_id=?',[$uid]);
            if ((garden_map_option($uid,'place')['mode']??'')==='manual') {
                q("DELETE FROM garden_map_options WHERE user_id=? AND option_name='place'",[$uid]);
            }
        });
        return;
    }
    if ($action==='shift') {
        $f=garden_forecast($uid);
        garden_require(!isset($_POST['site']) || hash_equals((string)($f['grid_key']??''),post('site')));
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
    garden_require(in_array($action,['connect','refresh'],true));
    $key='gardenWeather:'.$uid;
    garden_require(throttle_count($key,3600)<5,L('حاول تحديث الطقس لاحقاً.', 'Please try refreshing the forecast later.'));
    if ($action==='connect') {
        garden_require(post('consent')==='1');
        $choice=garden_place_input(true);
        $grid=$choice['grid'];
        scene_storage();
        garden_tx(fn()=>garden_store_place($uid,$choice,true));
    } else {
        $grid=val('SELECT grid_key FROM garden_sites WHERE user_id=?',[$uid]);
        garden_require((bool)$grid);
    }
    throttle_hit($key);
    try { garden_fetch_forecast($grid); }
    catch (DomainException $e) {
        throw new DomainException(garden_words('Location saved. Forecast unavailable. Check again later.', 'حُفظ الموقع وتعذّر تحديث التوقعات. حاول لاحقاً.'));
    }
}
