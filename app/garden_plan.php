<?php
declare(strict_types=1);

use function Bidar\Garden\{ask,schema};

function garden_plan_inputs(int $uid,array $plant,string $start,int $months): array
{
    $p=one('SELECT location,elevation FROM garden_profiles WHERE user_id=?',[$uid]);
    $place=garden_place($uid);
    $elevation=garden_elevation($place,$p['elevation']??null);
    $town=$place['saved'] && $place['mode']==='town' ? $place['wilayat'].' '.$place['town'] : ($p['location']??null);
    $obs=one('SELECT observed_date,rain,moisture FROM garden_observations WHERE user_id=? ORDER BY observed_date DESC,id DESC LIMIT 1',[$uid]);
    $lab=one('SELECT measured,readings FROM garden_lab WHERE user_id=? ORDER BY measured DESC,id DESC LIMIT 1',[$uid]);
    $monthsData=[];
    $first=new DateTimeImmutable(substr($start,0,7).'-01');
    foreach(range(0,$months-1) as $offset) {
        $m=$first->modify("+$offset months");
        $rules=[];
        foreach(tasks_for($plant['crop'],(int)$m->format('n')) as [$type,$text]){
            $key=['water'=>'inspect_water','feed'=>'review_nutrition','prune'=>'review_prune','protect'=>'inspect_pests'][$type]??null;
            if ($key) $rules[]=$key;
        }
        $monthsData[$m->format('Y-m')]=array_values(array_unique($rules));
    }
    $plant['variety']=(string)val('SELECT variety FROM garden_varieties WHERE user_id=? AND plant_id=?',[$uid,$plant['id']]);
    $v=plant_variety($plant);
    return [
        'variety'=>$v ? ['key'=>$plant['variety'],'name'=>$v['name'],'guidance'=>$v['advice']] : null,
        'species'=>$plant['crop'] ?: garden_label($plant,'name'), 'age'=>$plant['age'] ?: (['young'=>'under 3 years','mid'=>'3-7 years','old'=>'over 7 years'][$plant['age_band']??'']??null),
        'quantity'=>(int)$plant['qty'],'town'=>$town,'elevation_m'=>$elevation,'elevation_estimated'=>is_int($elevation),
        'latest_observation'=>$obs,'latest_lab'=>$lab ? ['date'=>$lab['measured'],'values'=>json_decode($lab['readings'],true)] : null,
        'start'=>$start,'months'=>$monthsData,
    ];
}

function garden_plan_rules(array $inputs): array
{
    $out=[];
    foreach($inputs['months'] as $ym=>$rules) {
        $checks=$rules;
        if (!$checks) $checks=['inspect_water','inspect_pests'];
        if (!$out && !$inputs['latest_lab']) $checks[]='review_nutrition';
        if (!$out && $inputs['latest_observation']) {
            $checks[]=in_array($inputs['latest_observation']['moisture'],['standing','saturated'],true) ? 'check_drainage' : 'inspect_water';
        }
        // Only the first check takes place on the start date. Do not use a
        // short-term forecast for subsequent weeks or months.
        $forecast=$inputs['forecast']??null;
        if (!$out && $forecast) {
            if ($forecast['rain_mm_covered_hours']>0 ||
                in_array($inputs['latest_observation']['moisture']??'',['standing','saturated'],true)) {
                array_unshift($checks,'check_drainage');
            } elseif ($forecast['high_c']>=35 || $forecast['max_wind_m_s']>=8) {
                array_unshift($checks,'inspect_water');
            } elseif ($forecast['this_hour_humidity_pct']>=80) {
                array_unshift($checks,'inspect_pests');
            }
        }
        $out[]=['month'=>$ym,'checks'=>array_slice(array_values(array_unique($checks)),0,4)];
    }
    return ['schedule'=>$out];
}

function garden_plan_validate(array $data,array $inputs): array
{
    $months=array_keys($inputs['months']);
    $schedule=$data['schedule']??null;
    $error=garden_words('Incomplete or invalid programme. No tasks added.','البرنامج غير مكتمل أو غير صالح. لم تتم إضافة مهام.');
    garden_require(is_array($schedule) && array_is_list($schedule) && count($schedule)===count($months),$error);
    $out=[];
    foreach($schedule as $i=>$row){
        $ym=$months[$i];
        $keys=$row['checks']??null;
        garden_require(($row['month']??null)===$ym && is_array($keys) && array_is_list($keys) && count($keys)>=1 && count($keys)<=4,$error);
        $seen=[];
        foreach($keys as $k){
            garden_require(is_string($k) && isset(garden_templates()[$k]) && !isset($seen[$k]),$error);
            $seen[$k]=true;
            $day=max($inputs['start'],$ym.'-01');
            $last=(int)date('t',strtotime($day));
            $d=(int)substr($day,8)+intdiv(($last+1-(int)substr($day,8))*(count($seen)-1),count($keys));
            $out[]=['day'=>sprintf('%s-%02d',$ym,$d),'check'=>$k,'guide'=>in_array($k,$inputs['months'][$ym],true)];
        }
    }
    return $out;
}

function garden_plan_references(array $inputs): array
{
    $species = $inputs['species'];
    $crop = isset(page_crops()[$species]) ? [$species] : [];
    $topics = $species.' '.($inputs['variety']['key']??'').' irrigation pests pruning';
    if (!empty($inputs['town'])) $topics.=' '.$inputs['town'];
    if (($inputs['elevation_m']??null)!==null) $topics.=' elevation';
    if (!empty($inputs['latest_lab'])) $topics.=' soil test salinity';
    if (in_array($inputs['latest_observation']['moisture']??'',['standing','saturated'],true)) $topics.=' standing rain saturated drainage';
    return knowledge_select(knowledge_records(),$topics,$crop,'plan');
}

function garden_plan_shared(array $inputs): array
{
    // Keep the original town and elevation in the member's private evidence.
    // The provider receives only the broad terrain category and numeric elevation.
    unset($inputs['town']);
    $elevation=$inputs['elevation_m']??null;
    $inputs['elevation_m']=is_numeric($elevation) && (float)$elevation>=-500 && (float)$elevation<=9000 ? (float)$elevation : null;
    return $inputs;
}

function garden_make_plan(array $inputs,bool $ai,?array &$sources=null): array
{
    $sources=[];
    $validate=fn($data)=>garden_plan_validate($data,$inputs);
    $rules=fn()=>garden_plan_rules($inputs);
    if (!$ai) return $validate($rules());
    $references = garden_plan_references($inputs);
    $sources = array_map('knowledge_fingerprint',$references);
    if ($references) $inputs['references'] = knowledge_facts($references);
    $shape=schema(['schedule'=>['type'=>'array','items'=>schema([
        'month'=>['type'=>'string','enum'=>array_keys($inputs['months'])],
        'checks'=>['type'=>'array','items'=>['type'=>'string','enum'=>array_keys(garden_templates())]],
    ])]]);
    return ask('garden_plan',
        'Plan monthly garden checks in Oman. Return each listed year-month exactly once in order. For each select one to four distinct checks in priority order. '
        .'Use species, selected variety and its guidance when known, age, area type, elevation, season, dated observations, laboratory data and monthly crop guide tags. Prioritise review_nutrition if a test is missing. '
        .'Use a supplied short-term forecast only to prioritise the first check today. Do not infer dry weather from missing hours or extrapolate to later dates. '
        .'inspect_water means verify soil moisture, not irrigate. review_prune is an assessment only. inspect_pests is a visual check. Do not assume future conditions. '
        .knowledge_instructions().'Use relevant crop and protocol excerpts to prioritise checks. Never schedule treatment.',
        $shape,garden_plan_shared($inputs),$validate,$rules);
}

function garden_plan_write(int $uid): void
{
    if (post('act')==='draft') {
        garden_limit('garden_plans',$uid,60,'plan');
        $plant=garden_record($uid,'plants',garden_integer('plant_id'));
        $start=post('start');
        $months=garden_integer('months');
        garden_require(in_array($months,[3,12],true) && garden_date_ok($start) && $start>=date('Y-m-d') && $start<=date('Y-m-d',strtotime('+1 year')));
        $ai=post('method')==='ai';
        $input=garden_plan_inputs($uid,$plant,$start,$months);
        // Keep the changing forecast separate from the approval evidence.
        $conditions=weather_context($uid,$start===date('Y-m-d'));
        $items=garden_make_plan($input+$conditions,$ai,$sources);
        if ($sources) $input['sources']=$sources;
        $source=$ai ? (cfg('ai_mock')?'simulation':'OpenAI') : 'Daleeluk';
        q('INSERT INTO garden_plans (user_id,plant_id,first_day,source,evidence,items,created_at) VALUES (?,?,?,?,?,?,?)',
          [$uid,$plant['id'],$start,$source,garden_json($input),garden_json($items),now()]);
        return;
    }
    $id=garden_integer('id');
    if (post('act')==='remove_plan'){
        q('DELETE FROM garden_plans WHERE user_id=? AND id=?',[$uid,$id]);
        return;
    }
    garden_require(post('act')==='approve_plan' && is_array($_POST['include']??null) && count($_POST['include'])>0);
    garden_tx(function() use ($uid,$id){
        $plan=garden_record($uid,'plans',$id);
        $plant=garden_record($uid,'plants',(int)$plan['plant_id']);
        $evidence=json_decode($plan['evidence'],true);
        $fresh=garden_plan_inputs($uid,$plant,$plan['first_day'],count($evidence['months']));
        if (isset($evidence['sources'])) {
            $fresh['sources']=array_map('knowledge_fingerprint',garden_plan_references($fresh));
        }
        garden_require($evidence==$fresh && !$plan['approved_at'],garden_words('Garden data or references changed, or the plan was already approved. Create a new draft.','تغيّرت بيانات الحديقة أو المراجع أو سبق اعتماد البرنامج. أنشئ مسودة جديدة.'));
        garden_require(q('UPDATE garden_plans SET approved_at=? WHERE user_id=? AND id=? AND approved_at=0',[now(),$uid,$id])->rowCount()===1);
        $tasks=(int)val('SELECT COUNT(*) FROM garden_tasks WHERE user_id=?',[$uid]);
        $items=json_decode($plan['items'],true);
        $accepted=[];
        foreach($_POST['include'] as $i){
            garden_require(is_string($i) && ctype_digit($i) && isset($items[$i]));
            $t=$items[$i];
            $day=$t['day'];
            $key=$t['check'];
            garden_require($day>=date('Y-m-d') && isset(garden_templates()[$key]));
            if(val('SELECT 1 FROM garden_tasks WHERE user_id=? AND plant_ref=? AND due_date=? AND template_key=?',[$uid,$plant['plant_ref'],$day,$key])) continue;
            garden_require(++$tasks<=3000);
            [$cat,$labels]=garden_templates()[$key];
            q('INSERT INTO garden_tasks (user_id,category,plant_ref,due_date,template_key,title,title_ar,title_bn,notes,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
             [$uid,$cat,$plant['plant_ref'],$day,$key,$labels['en'],$labels['ar'],$labels['bn'],'',now()]);
            $accepted[]=$t;
        }
        garden_require((bool)$accepted,garden_words('Those checks are already in the calendar.','هذه الفحوص موجودة في التقويم.'));
        q('UPDATE garden_plans SET items=? WHERE id=? AND user_id=?',[garden_json($accepted),$id,$uid]);
    });
}
