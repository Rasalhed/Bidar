<?php
declare(strict_types=1);

// Each row is a sparse patch. Reference fields point to a specific type in this owner's register.
function gd_fields(): array
{
    return [
        'site'=>'name locality elevation_m area_m2 system timezone',
        'area'=>'site name level_m area_m2 slope exposure drainage',
        'row'=>'area name orientation length_m width_m',
        'position'=>'row name x_m y_m state',
        'feature'=>'area name feature_type x_m y_m length_m width_m',
        'group'=>'name criteria',
        'species'=>'name_en name_ar name_bn scientific aliases external_code',
        'plant'=>'name_en name_ar name_bn crop qty age age_as_of planted cultivar rootstock position species group irrigation_group place',
        'batch'=>'name season species planted harvested seed_kg area_m2 state',
        'occupancy'=>'batch position start end',
        'source'=>'name water_type',
        'valve'=>'name source zone_id',
        'outlet'=>'valve position flow_lph tested count',
        'sample'=>'sample_type area source depth_cm measured lab method',
        'result'=>'sample analyte value unit method qualifier',
        'product'=>'name lot composition basis expires',
        'amendment'=>'name lot treatment maturity moisture_pct analysis',
        'application'=>'plant_ref area product amendment measured value unit operator',
        'harvest'=>'plant_ref batch measured value unit grade',
        'inspection'=>'plant_ref area measured stage organ symptom severity suspected follow_up',
        'sensor'=>'name position depth_cm calibrated',
        'reading'=>'sensor measured time_local analyte value unit',
        'evidence'=>'name url region published scope',
        'climate'=>'site period analyte value unit',
        'observation'=>'area measured time_local analyte value unit',
        'stock'=>'product measured value unit',
        'decision'=>'name effective reason',
    ];
}

function gd_key(string $s): string
{
    garden_require((bool)preg_match('/^[\p{L}\p{N}][\p{L}\p{M}\p{N}_.:\/ -]{0,59}$/uD',$s));
    return mb_strtolower($s);
}

function gd_clean(array $row): array
{
    $kind=$row['kind']??null;
    garden_require(is_string($kind) && isset(gd_fields()[$kind]) && is_string($row['ref']??null));
    $out=['kind'=>$kind,'ref'=>trim($row['ref'])];
    gd_key($out['ref']);
    $allowed=explode(' ',gd_fields()[$kind].' notes evidence basis_state');
    $ranges=['qty'=>[1,100000],'count'=>[1,100000],'zone_id'=>[1,2147483647],
        'area_m2'=>[0,1e10],'depth_cm'=>[0,1e5],'length_m'=>[0,1e6],'width_m'=>[0,1e6],
        'seed_kg'=>[0,1e8],'flow_lph'=>[0,1e8],'moisture_pct'=>[0,100],
        'elevation_m'=>[-500,9000],'level_m'=>[-10000,10000],'x_m'=>[-1e7,1e7],'y_m'=>[-1e7,1e7],'value'=>[-1e12,1e12]];
    foreach($row as $k=>$v){
        if(in_array($k,['kind','ref'],true)) continue;
        garden_require(in_array($k,$allowed,true),L('حقل غير معروف','Unknown field').' '.clip((string)$k,50));
        if($v===null || $v==='') continue;
        garden_require(is_string($v)||is_float($v)||is_int($v));
        $v=trim((string)$v);
        if($v==='') continue;
        garden_require(mb_check_encoding($v,'UTF-8') && mb_strlen($v)<=match($k){'age'=>40,'notes','url'=>500,default=>120});
        if(isset($ranges[$k])){
            $v=strtr($v,array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩০১২৩৪৫৬৭৮৯٫'),str_split('01234567890123456789.')));
            $v=garden_number($v,...$ranges[$k]);
            if(in_array($k,['qty','count','zone_id'],true)){
                garden_require(floor($v)===$v);
                $v=(int)$v;
            }
        } elseif(in_array($k,explode(' ','measured tested planted harvested start end effective published age_as_of calibrated expires follow_up'),true)){
            garden_require(garden_date_ok($v));
            if(in_array($k,['measured','tested','calibrated','published','age_as_of'],true)) garden_require($v<=date('Y-m-d'));
        } elseif($k==='time_local') garden_require((bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$v));
        elseif($k==='crop') garden_require(isset(crops()[$v]) && $v!=='other');
        elseif($k==='basis_state') garden_require(in_array($v,['reported','measured','assumed','published','calculated'],true));
        elseif($k==='unit') garden_require(in_array($v,explode(' ','g kg mg L mL mm cm m m2 % dS/m mS/cm µS/cm mg/L mg/kg ppm pH count °C kPa L/h t unitless'),true));
        elseif($k==='timezone') garden_require(in_array($v,DateTimeZone::listIdentifiers(),true));
        elseif($k==='url') garden_require(str_starts_with($v,'https://') && filter_var($v,FILTER_VALIDATE_URL)!==false);
        $out[$k]=$v;
    }
    garden_require(count($out)>2);
    return $out;
}

function gd_validate(array $r,array $all,int $uid): void
{
    $k=$r['kind'];
    $required=match($k){
        'occupancy'=>'batch position','outlet'=>'position','result'=>'sample analyte value unit',
        'reading'=>'sensor measured time_local analyte value unit','observation'=>'measured analyte value unit',
        'application','harvest'=>'measured value unit','stock'=>'product measured value unit',
        'climate'=>'site period analyte value unit','inspection'=>'measured','sample'=>'sample_type measured',
        'batch'=>'name season',default=>''
    };
    foreach(array_filter(explode(' ',$required)) as $field) garden_require(isset($r[$field]),$r['ref'].' / '.$field);
    if($k==='plant') garden_require(!empty($r['crop']) || !empty($r['name_en']) || !empty($r['name_ar']) || !empty($r['name_bn']));
    if($k==='application') garden_require((isset($r['product']) !== isset($r['amendment'])) && (isset($r['plant_ref']) || isset($r['area'])));
    if($k==='harvest') garden_require(isset($r['batch']) || isset($r['plant_ref']));
    if(in_array($k,['application','stock','harvest'],true)) garden_require($r['value']>=0 && in_array($r['unit'],['kg','g','mg','t','L','mL','count'],true));
    if(isset($r['zone_id'])) garden_record($uid,'zones',(int)$r['zone_id']);
    if(isset($r['start'],$r['end'])) garden_require($r['start']<=$r['end']);
    if(isset($r['planted'],$r['harvested'])) garden_require($r['planted']<=$r['harvested']);
    if(isset($r['analyte'])){
        $a=strtolower($r['analyte']);
        if($a==='ph') garden_require(in_array($r['unit'],['pH','unitless'],true) && $r['value']>=0 && $r['value']<=14);
        if($a==='ec') garden_require(in_array($r['unit'],['dS/m','mS/cm','µS/cm'],true) && $r['value']>=0);
        if($r['unit']==='%') garden_require($r['value']>=0 && $r['value']<=100);
    }
    foreach(['site','area','row','position','species','group','source','valve','sample','product','amendment','batch','sensor','evidence','plant_ref'] as $field){
        if(!isset($r[$field])) continue;
        $target=($field==='plant_ref'?'plant':$field).'/'.gd_key($r[$field]);
        garden_require(isset($all[$target]),L('مرجع غير موجود','Missing link').' '.$target);
    }
}

// Never clone an inventory. Merge extended attributes with the current plant at read time.
function gd_inventory(int $uid): array
{
    $out=[]; $extra=[];
    foreach(all('SELECT * FROM garden_records WHERE user_id=? ORDER BY id',[$uid]) as $row){
        $r=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
        if($row['plant_id']!==null) $extra[$row['plant_id']]=$r;
        else $out[$r['kind'].'/'.mb_strtolower($r['ref'])]=$r;
    }
    foreach(plants_of($uid) as $p){
        $r=['kind'=>'plant','ref'=>$p['plant_ref']];
        foreach(explode(' ','name_en name_ar name_bn age place irrigation_group crop qty') as $k){
            if($p[$k]!=='' && ($k!=='qty'||(int)$p[$k]>0)) $r[$k]=$k==='qty'?(int)$p[$k]:$p[$k];
        }
        $key='plant/'.mb_strtolower($p['plant_ref']);
        if(isset($out[$key])){
            $out[$key]['_ambiguous']=true;
            $out[$key.'#'.$p['id']]=$r+($extra[$p['id']]??[])+['_id'=>(int)$p['id']];
        }
        else $out[$key]=$r+($extra[$p['id']]??[])+['_id'=>(int)$p['id']];
    }
    return $out;
}

function gd_store(int $uid,array $r): void
{
    $kind=$r['kind']; $ref=$r['ref']; $pid=$r['_id']??null;
    unset($r['_id']);
    if($kind==='plant'){
        $values=['plant_ref'=>$ref];
        foreach(explode(' ','name_en name_ar name_bn age place irrigation_group crop qty') as $key){
            $values[$key]=$r[$key]??($key==='qty'?0:'');
            unset($r[$key]);
        }
        if($pid){
            $sets=implode('=?,',array_keys($values)).'=?';
            q("UPDATE garden_plants SET $sets WHERE user_id=? AND id=?",[...array_values($values),$uid,$pid]);
        } else {
            garden_require((int)val('SELECT COUNT(*) FROM garden_plants WHERE user_id=?',[$uid])<1000);
            garden_require(!val('SELECT id FROM garden_plants WHERE user_id=? AND plant_ref=?',[$uid,$ref]));
            $pid=add_plant($uid,$values);
        }
    }
    $old=$pid ? one('SELECT id FROM garden_records WHERE user_id=? AND plant_id=?',[$uid,$pid])
        : one('SELECT id FROM garden_records WHERE user_id=? AND kind=? AND ref=?',[$uid,$kind,$ref]);
    if($old) q('UPDATE garden_records SET ref=?,payload=?,revision=revision+1,updated_at=? WHERE id=? AND user_id=?',[$ref,garden_json($r),now(),$old['id'],$uid]);
    else q('INSERT INTO garden_records (user_id,kind,ref,plant_id,payload,revision,updated_at) VALUES (?,?,?,?,?,1,?)',[$uid,$kind,$ref,$pid,garden_json($r),now()]);
}

function gd_positions(array $rows): array
{
    $places=[];
    foreach($rows as $key=>$r) if($r['kind']==='position') $places[mb_strtolower($r['ref'])]=['place'=>$r,'plant'=>[],'outlet'=>[],'occupancy'=>[]];
    foreach($rows as $r) if(isset($r['position']) && in_array($r['kind'],['plant','outlet','occupancy'],true)){
        $key=mb_strtolower($r['position']);
        if(isset($places[$key])) $places[$key][$r['kind']][]=$r;
    }
    return $places;
}

// Only derived, non-identifying facts can enter a programme request.
function gd_plan_context(int $uid,array $plant): array
{
    $rows=gd_inventory($uid);
    $p=$rows['plant/'.mb_strtolower($plant['plant_ref'])]??[];
    $position=$p['position']??'';
    $cell=gd_positions($rows)[mb_strtolower($position)]??null;
    $row=$rows['row/'.mb_strtolower($cell['place']['row']??'')]??[];
    $area=$rows['area/'.mb_strtolower($row['area']??'')]??[];
    $site=$rows['site/'.mb_strtolower($area['site']??'')]??[];
    return [
        'age_as_of'=>$p['age_as_of']??null,
        'shared_position'=>$cell ? count($cell['plant'])>1 : null,
        'registered_outlets'=>$cell && $cell['outlet'] ? count($cell['outlet']) : null,
        'level_m'=>$area['level_m']??null,
        'site_elevation_m'=>$site['elevation_m']??null,
        'site_specific'=>isset($area['site']),
    ];
}

function gd_rename(int $uid,int $id,string $from,string $to): void
{
    q('UPDATE garden_records SET ref=? WHERE user_id=? AND plant_id=?',[$to,$uid,$id]);
    foreach(all("SELECT id,payload FROM garden_records WHERE user_id=? AND kind IN ('inspection','harvest','application')",[$uid]) as $row){
        $data=gd_decode($row['payload']);
        if(mb_strtolower($data['plant_ref']??'')!==mb_strtolower($from)) continue;
        $data['plant_ref']=$to;
        q('UPDATE garden_records SET payload=?,revision=revision+1,updated_at=? WHERE user_id=? AND id=?',[garden_json($data),now(),$uid,$row['id']]);
    }
}
