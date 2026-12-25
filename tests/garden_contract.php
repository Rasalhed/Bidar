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

// A fresh CI database grants ALTER. Krystal's runtime does not. Ensure every
// application upgrade is covered by the separately staged MariaDB script.
(function () {
    $sql=file_get_contents(__DIR__.'/../ops/schema6-mariadb.sql');
    $staged=trim(preg_replace('/\s+/', ' ', preg_replace('/^--.*$/m', '', $sql)));
    $expected=[];
    foreach (schema6_columns() as $table=>$columns) {
        $changes=[];
        foreach ($columns as $name=>$type) {
            $changes[]="ADD COLUMN IF NOT EXISTS $name $type";
        }
        $expected[]="ALTER TABLE $table ".implode(', ', $changes).';';
    }
    if ($staged!==implode(' ', $expected)) {
        throw new RuntimeException('Krystal cannot ALTER tables. Update ops/schema6-mariadb.sql and stage the missing columns before deploying to main.');
    }
    echo "PASS Krystal staging script covers all schema6_columns definitions\n";
})();

// First bring up the pre-garden tables, then populate the v4 foundation.
foreach([schema_sql(),schema_sql2()] as $group) {
    foreach($group['tables'] as $ddl) {
        if (!str_contains($ddl,'EXISTS garden_')) db()->exec($ddl);
    }
}
migrate_legacy_columns(); // The v3 fixture predates garden_plants and the v6 links.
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
if (db_driver()==='sqlite') {
    // Interrupt the join after its inserts and links, just before the completion marker.
    db()->exec("CREATE TRIGGER fail_join BEFORE INSERT ON settings WHEN NEW.k='plants_joined'
        BEGIN SELECT RAISE(ABORT, 'interrupted join'); END");
    try { ensure_schema(); throw new RuntimeException('expected join failure'); }
    catch (PDOException $e) { verify(str_contains($e->getMessage(),'interrupted join'),'join interrupted at marker'); }
    verify(setting_now('schema_v')==='4' && setting_now('plants_joined')==='' && (int)val('SELECT COUNT(*) FROM garden_plants')===1,
        'failed join rolls back records and flags');
    db()->exec('DROP TRIGGER fail_join');
}
ensure_schema();
install_schema();
q("UPDATE garden_plants SET place='patio' WHERE id=?",[$plant]);
db()->exec('ALTER TABLE questions DROP COLUMN plant_note');
verify(!schema_current(),'missing column detected even with both markers present');
ensure_schema();
verify(schema_current() && column_exists('questions','plant_note') && val('SELECT place FROM garden_plants WHERE id=?',[$plant])==='patio',
    'v6 repair restores the missing column and keeps existing values');
verify(val("SELECT v FROM settings WHERE k='schema_v'")==='6' && val('SELECT name FROM garden_profiles')==='بستان'
    && val('SELECT name_bn FROM garden_plants')==='লেবু' && (int)val('SELECT COUNT(*) FROM users')===1,'repeat migration preserves existing multilingual data');

(function () {
    $priority=explode(' ', 'date lemon mango banana papaya sidr grape pomegranate guava fig bee olive rose garlic watermelon onion tomato cauliflower cucumber pepper eggplant radish coconut carrot lettuce muskmelon');
    verify(array_slice(array_keys(page_crops()),0,count($priority))===$priority
        && array_slice(array_keys(crops()),0,count($priority))===$priority,
        'Daleeluk and crop pickers follow the same priority across built-in and published crops');
    $picker=crop_picker('crops[]',array_keys(page_crops()),['wheat'],'Crops','checkbox');
    verify(str_contains($picker,'value="wheat" checked') && substr_count($picker,'type="checkbox"')===count(page_crops())
        && str_contains($picker,crop_more()) && str_contains(view('crops'),crop_more()),
        'Show more keeps every crop and saved selection in the page even without JavaScript');
    $keys=array_merge(...array_values(BOTANICAL_SHEETS));
    verify(!array_diff(array_keys(crops()),$keys) && count(array_unique(array_map('botanical',$keys)))===count($keys),
        'each built-in crop and picker category has distinct artwork');
    foreach (BOTANICAL_SHEETS as $sheet=>$entries) {
        [$w,$h]=getimagesize(ROOT_DIR.'/public/assets/img/botanical/'.$sheet.'.webp');
        verify(count($entries)===12 && $w*3===$h*4 && $w%4===0,'four by three botanical sheet '.$sheet);
    }
    verify(plant_art(['name_ar'=>'الزعتر'])===crop_art('thyme') && plant_art(['name_en'=>'Mulberry'])===botanical('mulberry')
        && plant_art(['crop'=>'apple','name_en'=>'Cinnamon'])===crop_art('apple'),'named imports use matching artwork and explicit crops take priority');
})();

require __DIR__.'/plant_art.php';
require __DIR__.'/plant_sort.php';
require __DIR__.'/harvest.php';
require __DIR__.'/varieties.php';
require __DIR__.'/event_calendar.php';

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

// Exercise lazy table creation, the Responses structure and a reviewed import on both engines.
chat_storage();
chat_storage();
foreach([false,true] as $map) {
    [$instructions,$schema]=chat_protocol($map);
    $request=Bidar\Garden\request_body($map?'farm_map':'garden_chat',$instructions,$schema,
        ['message'=>'A garden check'], $map?['type'=>'input_file','filename'=>'plan.pdf','file_data'=>'data:application/pdf;base64,JVBERi0=']:null);
    verify(!$request['store'] && $request['text']['format']['strict'] && isset($schema['properties']['items'])===$map
        && count($request['input'][0]['content'])===($map?2:1),'private structured chat and plan request');
}
foreach(['Apply 8 ml per litre','نصف ملعقة سماد','Mix two tablespoons','استخدم ٥ كجم من السماد','Spray 3% pesticide'] as $bad) {
    rejected(fn()=>chat_safe_text($bad,2200),'unsafe answer withheld');
}
rejected(fn()=>chat_reply(['tool'=>'open_valve','answer'=>'OK'],false),'assistant cannot operate a valve');
$marker=['kind'=>'plant','label'=>'Lime','crop'=>'lemon','x'=>1,'y'=>8,'qty'=>0,'uncertain'=>false];
rejected(fn()=>chat_validate_draft([['x'=>13]+$marker]),'outside map grid rejected');
rejected(fn()=>chat_validate_draft(array_fill(0,25,$marker)),'oversize map rejected');
$thread=bin2hex(random_bytes(12));
$tid=ins('INSERT INTO garden_chat_turns (user_id,thread,seq,question,answer,tool,draft,created_at) VALUES (?,?,?,?,?,?,?,?)',
    [$uid,$thread,1,'Sketch','Review your map','map',garden_json([$marker]),now()]);
$rows=chat_history($uid,$thread);
rejected(fn()=>chat_history($uid+1,$thread),'cannot read another garden chat');
$before=(int)val('SELECT COUNT(*) FROM garden_plants');
$_POST=['turn'=>(string)$tid,'reviewed'=>'1','items'=>[['use'=>'1','cell'=>'A8','plant'=>$plant]+$marker]];
chat_apply($uid,$rows);
verify((int)val('SELECT COUNT(*) FROM garden_plants')===$before && (int)val('SELECT COUNT(*) FROM garden_map WHERE x=1 AND y=8 AND plant_id=? AND zone_id=0',[$plant])===1,
    'link existing inventory without duplicating or assigning valves');
rejected(fn()=>chat_apply($uid,$rows),'simultaneous approval cannot reapply');

$photo = ['type'=>'input_image','image_url'=>'data:image/jpeg;base64,/9j/','detail'=>'high'];
$request = Bidar\Garden\request_body('heal','test',heal_format(),['crop'=>'Date palm','note'=>'Sticky leaves'],[$photo,$photo]);
verify(!$request['store'] && $request['text']['format']['strict'] && array_slice($request['input'][0]['content'],1)===[$photo,$photo],
    'one private multimodal request retains both plant photos');
$result = ['outcome'=>'possible','diagnosis'=>'Possible Dubas bug','second'=>'','confidence'=>'medium',
    'library_hint'=>'dubas-bug','explanation'=>'Sticky spots on a palm.','next_step'=>'Look for insects on the underside.'];
verify(heal_validate($result)['library_hint']==='dubas-bug','valid photo finding');
foreach (['retake','unclear','no_visible_issue'] as $outcome) {
    $clean = heal_validate(['outcome'=>$outcome]+$result);
    verify($clean['diagnosis']==='' && $clean['library_hint']==='' && $clean['treatment_types']===[], 'no forced diagnosis on '.$outcome);
}
foreach (['next_step'=>'Mix two tablespoons','explanation'=>'استخدم ٥ كجم من السماد','second'=>'Apply 10 ml per litre',
          'confidence'=>'certain','library_hint'=>'unknown','outcome'=>'confirmed','diagnosis'=>''] as $field=>$value) {
    rejected(fn()=>heal_validate([$field=>$value]+$result),'unsafe or invalid photo field withheld: '.$field);
}

// Structured imports can share a physical position, never a map cell or a member's data.
$source = [
    ['kind'=>'site','ref'=>'X','name'=>'Example farm'],
    ['kind'=>'area','ref'=>'East','site'=>'X','name'=>'East'],
    ['kind'=>'row','ref'=>'R','area'=>'East','name'=>'Row'],
    ['kind'=>'position','ref'=>'R5','row'=>'R','state'=>'shared','name'=>'Shared'],
    ['kind'=>'plant','ref'=>'R5-A','position'=>'R5','name_en'=>'Mango','age'=>'6 years'],
    ['kind'=>'plant','ref'=>'R5-B','position'=>'R5','name_en'=>'Lime','name_ar'=>'ليمون'],
];
$import = farm_json_records(garden_json($source));
verify(array_column($import,'cell') === ['A1','B1'], 'shared position preserves two plant IDs and grid cells');
rejected(fn()=>farm_json_records(garden_json([...$source,$source[4]])), 'duplicate plant ref refused');
$owner = ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',['Test farm','farm@example.com','fixture',now()]);
farm_apply($owner,$import);
verify(farm_saved_layout($owner)===$import && !farm_saved_layout($uid) && count(plants_of($owner))===2
    && (int)val('SELECT COUNT(*) FROM garden_map WHERE user_id=? AND zone_id=0',[$owner])===2, 'private imported garden and unassigned grid');
verify(!farm_review($owner,$import)['actions'], 'identical farm upload is a no-op');
$collision = [['cell'=>'C1','ref'=>'R9']+$import[4],['cell'=>'B1','ref'=>'R8']+$import[5]];
rejected(fn()=>farm_apply($owner,$collision), 'occupied cell prevents the whole import');
verify(count(plants_of($owner))===2,'no partial import');

require __DIR__.'/grid_plants.php';
require __DIR__.'/grid_drawing.php';
require __DIR__.'/water_plan.php';
require __DIR__.'/farm_classify.php';
require __DIR__.'/pdf_layout.php';
require __DIR__.'/standalone_layout.php';
require __DIR__.'/farm_revisions.php';
require __DIR__.'/irrigation_advice.php';
require __DIR__.'/garden_delete.php';
require __DIR__.'/admin_members.php';
require __DIR__.'/research.php';
require __DIR__.'/knowledge_context.php';
require __DIR__.'/admin_knowledge.php';
require __DIR__.'/scene_import.php';
require __DIR__.'/scene_store.php';
require __DIR__.'/scene_integration.php';
require __DIR__.'/oman_places.php';
require __DIR__.'/weather_advice.php';
require __DIR__.'/weather_provider.php';
require __DIR__.'/garden_locations.php';
require __DIR__.'/garden_spaces_admin.php';
require __DIR__.'/garden_spaces.php';
require __DIR__.'/expert_applications.php';
require __DIR__.'/seller_applications.php';
require __DIR__.'/expert_booking.php';
require __DIR__.'/expert_lessons.php';
require __DIR__.'/quick_answers.php';
require __DIR__.'/expert_advice.php';
require __DIR__.'/chat_context.php';
require __DIR__.'/chat_allowance.php';

require __DIR__.'/first_name.php';
require __DIR__.'/locales.php';
require __DIR__.'/community_levels.php';
require __DIR__.'/grower_help.php';
require __DIR__.'/post_provider.php';
require __DIR__.'/post_translation.php';
require __DIR__.'/market_coverage.php';
