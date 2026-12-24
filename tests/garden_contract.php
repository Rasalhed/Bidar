<?php
declare(strict_types=1);
// Run only against a private in-memory database or the empty CI service.
if (PHP_SAPI!=='cli') exit(1);
require __DIR__.'/../app/bootstrap.php';
$GLOBALS['CFG']=['db_driver'=>'sqlite','sqlite_path'=>':memory:','ai_mock'=>false];
if (($argv[1]??'')==='mysql') {
    if (getenv('GITHUB_ACTIONS')!=='true' || !getenv('BIDAR_CI_DB_PASS')) exit(1);
    $GLOBALS['CFG']=['db_driver'=>'mysql','db_host'=>'127.0.0.1','db_name'=>'garden_ci','db_user'=>'garden_ci','db_pass'=>getenv('BIDAR_CI_DB_PASS')];
    if (db()->query('SHOW TABLES')->fetchColumn()!==false) exit(1);
}
function verify(bool $condition,string $label): void
{
    if (!$condition) throw new RuntimeException($label);
    echo "PASS $label\n";
}
function rejected(callable $fn,string $label): void
{
    try { $fn(); } catch(DomainException $e){ verify(true,$label); return; }
    throw new RuntimeException($label);
}

// First bring up the pre-garden tables, then populate the v4 foundation.
foreach([schema_sql(),schema_sql2()] as $group) {
    foreach($group['tables'] as $ddl) {
        if (!str_contains($ddl,'EXISTS garden_')) db()->exec($ddl);
    }
}
migrate_columns();
set_setting('schema_v','3');
$uid=ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',['Test owner','test@example.com','fixture',now()]);
foreach(schema_sql2()['tables'] as $ddl) {
    if (preg_match('/EXISTS garden_(profiles|plants|observations|tasks) /',$ddl)) db()->exec($ddl);
}
set_setting('schema_v','4');
q('INSERT INTO garden_profiles (user_id,name,updated_at) VALUES (?,?,?)',[$uid,'بستان',now()]);
$plant=ins('INSERT INTO garden_plants (user_id,plant_ref,name_en,name_bn,crop,created_at) VALUES (?,?,?,?,?,?)',[$uid,'A','Lime','লেবু','lemon',now()]);
// Entries in the two older lists, before the plant lists are joined (version 6).
foreach([['date',12],['lemon',3]] as [$c,$n]) q('INSERT INTO care_trees (user_id,crop,qty,age,irrigation,water,wilayat,created_at) VALUES (?,?,?,?,?,?,?,?)',[$uid,$c,$n,'mid','drip','well','barka',now()]);
foreach(['date','mango'] as $c) q('INSERT INTO my_crops (user_id,crop) VALUES (?,?)',[$uid,$c]);
ensure_schema();
install_schema();
verify(val("SELECT v FROM settings WHERE k='schema_v'")==='7' && val('SELECT name FROM garden_profiles')==='بستان'
    && val('SELECT name_bn FROM garden_plants')==='লেবু' && (int)val('SELECT COUNT(*) FROM users')===1,'repeat migration preserves existing multilingual data');

$date=one("SELECT * FROM garden_plants WHERE crop='date'");
verify((int)val('SELECT COUNT(*) FROM garden_plants')===3 && (int)$date['qty']===12 && $date['irrigation']==='drip' && $date['age_band']==='mid','care calendar entry copied into the plant list once');
verify((int)val("SELECT qty FROM garden_plants WHERE crop='mango'")===0,'crop from My crops joins without an invented quantity');
verify((int)val("SELECT COUNT(*) FROM garden_plants WHERE crop='lemon'")===1 && (int)val("SELECT plant_id FROM care_trees WHERE crop='lemon'")===0,'possible duplicate waits for the grower');
verify((int)val('SELECT COUNT(*) FROM care_trees')===2 && (int)val('SELECT COUNT(*) FROM my_crops')===2,'older lists are kept');
q('DELETE FROM garden_plants WHERE id<>?',[$plant]);

$_SESSION=['uid'=>$uid];
$_POST=['consent'=>'1'];
// Exercise the real Responses request and response validation at the transport boundary.
function ai_post(string $provider,array $payload): array
{
    verify($provider==='openai' && $payload['store']===false && $payload['text']['format']['strict']===true,'structured request uses existing provider');
    $data=json_decode($payload['input'][0]['content'][0]['text'],true);
    $answer=garden_plan_rules($data);
    if (!empty($GLOBALS['invalid'])) $answer['schedule'][0]['checks']=['unreviewed_dose'];
    return ['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>garden_json($answer)]]]]];
}
$input=garden_plan_inputs($uid,garden_record($uid,'plants',$plant),'2028-02-29',12);
$checks=garden_make_plan($input,true);
verify($checks[0]['day']==='2028-02-29' && str_starts_with(end($checks)['day'],'2029-01'),'leap-day programme crosses year boundary');
$GLOBALS['invalid']=true;
rejected(fn()=>garden_make_plan($input,true),'unapproved AI action rejected');
verify((int)val('SELECT COUNT(*) FROM ai_log')===1,'invalid provider reply uses no credit');
verify(!Bidar\Garden\openai_response(['status'=>'incomplete'])['ok'],'partial AI result rejected');
rejected(fn()=>garden_validate_lab(['soil_ph'=>-0.1]),'lab values range checked');
rejected(fn()=>garden_fertiliser(12,0,100),'zero nutrient fraction rejected');
$time=now();
$grid='23.60,58.40';
$meta=['updated_at'=>gmdate('c',$time),'units'=>['precipitation_amount'=>'mm','air_temperature'=>'celsius']];
$ts=[];
for($i=0;$i<50;$i++) $ts[]=['time'=>gmdate('c',$time-$time%3600+$i*3600),'data'=>[
    'instant'=>['details'=>['air_temperature'=>25]],'next_1_hours'=>['details'=>['precipitation_amount'=>0]]]];
$parsed=garden_weather_parse(['properties'=>['meta'=>$meta,'timeseries'=>$ts]],$time);
rejected(fn()=>garden_weather_parse(['properties'=>['meta'=>$meta,'timeseries'=>$ts]],$time+50000),'outdated provider data rejected');
q('INSERT INTO garden_sites VALUES (?,?,?)',[$uid,$grid,$time]);
q('INSERT INTO garden_forecasts VALUES (?,?,?,?)',[$grid,$time,$time,garden_json($parsed['hours'])]);
$f=garden_forecast($uid);
verify(garden_forecast_rain($f,$time,$time+6*3600)===0.0,'full dry window');
unset($f['series'][$time-$time%3600+3600]);
verify(garden_forecast_rain($f,$time,$time+6*3600)===null,'gap does not mean zero rain');
$spec=['area'=>2,'depth'=>20,'capacity'=>30,'trigger'=>20,'target'=>25,'efficiency'=>80,'flow'=>100,'max_minutes'=>60];
rejected(fn()=>garden_water_balance($spec,20),'trigger reached');
rejected(fn()=>garden_water_balance(['target'=>45]+$spec,12),'target above field capacity');
rejected(fn()=>garden_water_balance(['max_minutes'=>1]+$spec,12),'long runtime held');
$secret=bin2hex(random_bytes(32));
$id=ins('INSERT INTO garden_zones (user_id,name,settings,secret_hash,created_at) VALUES (?,?,?,?,?)',[$uid,'A',garden_json($spec),hash('sha256',$secret),$time]);
$data=['action'=>'reading','vwc'=>15,'measured_at'=>$time-60,'rain_mm'=>0,'standing'=>false];
rejected(fn()=>garden_gateway(bin2hex(random_bytes(32)),$data),'unknown device denied');
rejected(fn()=>garden_gateway($secret,['measured_at'=>$time-7500]+$data),'old sample rejected');
verify(garden_gateway($secret,$data)['stored'],'gateway receives reading');
rejected(fn()=>garden_gateway($secret,$data),'sample replay rejected');
$zone=garden_record($uid,'zones',$id);
$calc=garden_runtime($zone,$time+900);
verify($calc['litres']==50 && $calc['seconds']===1800,'root-zone deficit and calibrated runtime');
$run=ins("INSERT INTO garden_runs (user_id,zone_id,sample_id,start_at,seconds,litres,status,created_at,updated_at) VALUES (?,?,?,?,?,?,'approved',?,?)",
    [$uid,$id,$calc['sample_id'],$time+900,$calc['seconds'],$calc['litres'],$time,$time]);
$poll=['action'=>'schedule'];
$preview=garden_gateway($secret,$poll);
verify($preview['local_confirmation_required'] && $preview['schedule']['id']===$run && !isset($preview['schedule']['user_id']),'schedule only and no owner identity');
rejected(fn()=>garden_gateway($secret,['action'=>'report','status'=>'completed','id'=>$run]),'future completion refused');
garden_gateway($secret,['measured_at'=>$time,'standing'=>true]+$data);
verify(garden_gateway($secret,$poll)['schedule']===null,'new standing water blocks pending schedule');
verify(garden_gateway($secret,['action'=>'report','status'=>'skipped','id'=>$run])['recorded'],'controller feedback');
q('UPDATE garden_zones SET secret_hash=NULL');
rejected(fn()=>garden_gateway($secret,$poll),'revoked device denied');

$impPlant=['kind'=>'plant','ref'=>'Q7','name_en'=>'Quince','qty'=>3];
garden_tx(fn()=>gd_store($uid,$impPlant));
$read=gd_inventory($uid)['plant/q7'];
verify($read['qty']===3 && $read['_id']>0,'imported plant attached to native inventory');
gd_store($uid,['qty'=>4]+$read);
verify(gd_inventory($uid)['plant/q7']['qty']===4,'quantity revision updates canonical plant');
rejected(fn()=>gd_clean(['kind'=>'plant','ref'=>'Z','qty'=>'1.2']),'fractional plant count refused');
rejected(fn()=>gd_clean(['kind'=>'plant','ref'=>'Z','user_id'=>1]),'ownership fields rejected');
rejected(fn()=>gd_validate(['kind'=>'result','ref'=>'R','sample'=>'S','analyte'=>'EC','value'=>1,'unit'=>'kg'],['sample/s'=>[]],$uid),'EC units enforced');
verify(gd_clean(['kind'=>'plant','ref'=>'Z','qty'=>'٣'])['qty']===3,'localized quantity normalized');

gd_store($uid,['kind'=>'position','ref'=>'Hole','state'=>'shared']);
gd_store($uid,['kind'=>'plant','ref'=>'Q7','position'=>'Hole']+gd_inventory($uid)['plant/q7']);
gd_store($uid,['kind'=>'plant','ref'=>'Q8','position'=>'Hole','name_en'=>'Mint']);
gd_store($uid,['kind'=>'outlet','ref'=>'Single','position'=>'Hole']);
$context=gd_plan_context($uid,['plant_ref'=>'Q7']);
verify($context['shared_position'] && $context['registered_outlets']===1,'two plant entries use one outlet in planner');
