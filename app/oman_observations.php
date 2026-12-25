<?php
declare(strict_types=1);

require_once __DIR__.'/oman_stations.php';

// Oman OOMS land observations, distributed unchanged in the NOAA raw feed.
// One national cache. No garden IDs, coordinates or elevations leave Bidar.
const OMAN_OBSERVATION_MAX_AGE = 6000;
const OMAN_OBSERVATION_CACHE = 'oman_synop_v1';

function oman_report_type(int $hour): string
{
    return match ((int)gmdate('G',$hour)%6) { 0=>'sm', 3=>'si', default=>'sn' };
}

function oman_report_url(string $type): string
{
    if (!in_array($type,['sm','si','sn'],true)) throw new InvalidArgumentException();
    return "https://tgftp.nws.noaa.gov/data/raw/$type/{$type}om66.ooms..txt";
}

// WMO FM 12 SYNOP. The header carries only day and hour, so match explicitly
// against recent UTC hours and the file timestamp, including month boundaries.
function oman_decode_report(string $type,string $text,int $modified,int $now): array
{
    if ($modified>$now+120 || $modified<$now-OMAN_OBSERVATION_MAX_AGE || strlen($text)>32768) return [];
    $text=trim($text," \r\n\t\x01\x03");
    if (!preg_match('/\A(S[MIN])OM66\s+OOMS\s+(\d{4})00(?:\s+[A-Z]{3})?\s+AAXX\s+(\d{4})[0134]\s+/',$text,$h)
        || strtolower($h[1])!==$type || $h[2]!==$h[3]) return [];
    $time=$now-$now%3600;
    if (gmdate('dH',$time)!==$h[2]) $time-=3600;
    if (gmdate('dH',$time)!==$h[2] || oman_report_type($time)!==$type
        || $now-$time>OMAN_OBSERVATION_MAX_AGE || $modified<$time-300) return [];
    $data=[];
    $records=explode('=',substr($text,strlen($h[0])));
    array_pop($records); // A final report without its terminator may be truncated.
    foreach ($records as $record) {
        // Fixed position only: IIiii iRiXhVV Nddff 1snTTT. A later 1-group
        // after 333 is a maximum, never the current observation.
        if (!preg_match('/^\s*(4\d{4})\s+[\d\/]{5,6}\s+[\d\/]{5}\s+1([01])(\d{3})(?=\s|$)/D',$record,$m)) continue;
        $id=(int)$m[1];
        $temperature=(int)$m[3]*($m[2]==='1' ? -1 : 1)/10;
        if (!isset(oman_stations()[$id]) || $temperature < -25 || $temperature>60) continue;
        $data[$id]=['observed_at'=>$time,'temperature'=>$temperature];
    }
    return $data;
}

function oman_fetch_report(string $type,int $now): array
{
    $url=oman_report_url($type);
    if (cfg('ai_mock')) {
        $fixture=cfg('oman_observation_transport');
        if (!is_callable($fixture)) return [];
        [$status,$body,$modified]=$fixture($url);
    } else {
        if (!function_exists('curl_init') || !($ch=curl_init($url))) return [];
        curl_setopt_array($ch,[
            CURLOPT_FOLLOWLOCATION=>false,CURLOPT_FILETIME=>true,CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_MAXFILESIZE=>32768,CURLOPT_CONNECTTIMEOUT_MS=>1500,CURLOPT_TIMEOUT_MS=>2600,
            CURLOPT_USERAGENT=>'BidarGarden/1.0 https://thebidar.com/',
        ]);
        $body=curl_exec($ch);
        $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);
        $modified=curl_getinfo($ch,CURLINFO_FILETIME);
    }
    if ($status!==200 || !is_string($body) || !is_int($modified)) return [];
    return oman_decode_report($type,$body,$modified,$now);
}

function oman_fresh_readings(array $rows,int $now): array
{
    return array_filter($rows,static fn($r)=>is_array($r) && is_int($r['observed_at']??null)
        && $r['observed_at']<=$now && $r['observed_at']>=$now-OMAN_OBSERVATION_MAX_AGE
        && is_numeric($r['temperature']??null) && $r['temperature']>=-25 && $r['temperature']<=60);
}

// Refresh at most once per ten minutes across all gardens. A short claim keeps
// parallel visitors from waiting for one another or making the same request.
function oman_readings(int $now): array
{
    $key=OMAN_OBSERVATION_CACHE;
    $raw=setting_now($key);
    $cache=json_decode($raw,true);
    $rows=oman_fresh_readings((array)($cache['rows']??[]),$now);
    if (($cache['next']??0)>$now || db()->inTransaction()) return $rows;
    $hour=$now-$now%3600;
    if ($rows && max(array_column($rows,'observed_at'))===$hour) return $rows;
    $claim=garden_json(['rows'=>$rows,'next'=>$now+90]);
    if ($raw==='') {
        try { q('INSERT INTO settings (k,v) VALUES (?,?)',[$key,$claim]); }
        catch (PDOException $e) {
            if ((string)$e->getCode()==='23000') return $rows;
            throw $e;
        }
    } elseif (!q('UPDATE settings SET v=? WHERE k=? AND v=?',[$claim,$key,$raw])->rowCount()) {
        return $rows;
    }
    $types=[oman_report_type($hour)];
    // On a cold start the previous bulletin may still be the freshest one
    // available while this hour's observations are in transit.
    if (!$rows && $now-($hour-3600)<=OMAN_OBSERVATION_MAX_AGE) $types[]=oman_report_type($hour-3600);
    foreach (array_unique($types) as $type) {
        if ($rows && max(array_column($rows,'observed_at'))===$hour) break;
        foreach (oman_fetch_report($type,$now) as $id=>$row) {
            if (($rows[$id]['observed_at']??0)<=$row['observed_at']) $rows[$id]=$row;
        }
    }
    $next=min($hour+3600,$now+600);
    q('UPDATE settings SET v=? WHERE k=? AND v=?',[garden_json(compact('rows','next')),$key,$claim]);
    return $rows;
}

// Use the connected garden's grid, never the account address. Limit the
// catchment in mountains and where we cannot compare the two elevations.
function oman_nearby_stations(array $place,?float $elevation): array
{
    if (empty($place['connected']) || !preg_match('/^(\d{2}\.\d{2}),(\d{2}\.\d{2})$/D',$place['grid']??'',$m)) return [];
    $lat=(float)$m[1];
    $lon=(float)$m[2];
    $mountain=($place['area']??'')==='highlands' || $elevation>=1000;
    $near=[];
    foreach (oman_stations() as $id=>$station) {
        $distance=111.195*hypot($lat-$station['lat'],($lon-$station['lon'])*cos(deg2rad($lat)));
        $delta=$elevation!==null && $station['alt']!==null ? abs($elevation-$station['alt']) : null;
        if ($distance>($delta===null ? 3 : ($mountain ? 6 : 10)) || $delta>150) continue;
        $near[$id]=$distance;
    }
    asort($near,SORT_NUMERIC);
    return $near;
}

function oman_observation(int $uid,array $place): ?array
{
    if (empty($place['connected']) || (cfg('ai_mock') && !is_callable(cfg('oman_observation_transport')))) return null;
    $override=(string)val('SELECT elevation FROM garden_profiles WHERE user_id=?',[$uid]);
    $height=garden_elevation($place,$override);
    $near=oman_nearby_stations($place,is_numeric($height) ? (float)$height : null);
    if (!$near) return null;
    try { $readings=oman_fresh_readings(oman_readings(now()),now()); }
    catch (Throwable) { return null; }
    foreach ($near as $id=>$distance) {
        if (!isset($readings[$id])) continue;
        $station=oman_stations()[$id];
        $reading=$readings[$id];
        return $reading+['id'=>$id,'name'=>L($station['ar'],$station['name']),'distance'=>round($distance,1),
            'url'=>oman_report_url(oman_report_type($reading['observed_at']))];
    }
    return null;
}
