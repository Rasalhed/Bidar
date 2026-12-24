<?php
declare(strict_types=1);

function garden_zone_fields(): array
{
    return [
        'area'=>[garden_words('Wetted area (m²)','المساحة المبتلة (م²)'),0.01,100000],
        'depth'=>[garden_words('Root depth (cm)','عمق الجذور (سم)'),1,300],
        'capacity'=>[garden_words('Field capacity (% VWC)','السعة الحقلية (%)'),0.1,100],
        'trigger'=>[garden_words('Refill trigger (% VWC)','حد بدء الري (%)'),0.1,99.9],
        'target'=>[garden_words('Target moisture (% VWC)','الرطوبة المستهدفة (%)'),0.1,100],
        'efficiency'=>[garden_words('Application efficiency (%)','كفاءة الري (%)'),1,100],
        'flow'=>[garden_words('Measured total flow (L/h)','التدفق الكلي المقاس (لتر/ساعة)'),0.1,1000000],
        'max_minutes'=>[garden_words('Approved maximum (min)','الحد الأقصى المعتمد (دقيقة)'),1,240],
    ];
}

function garden_zone_settings(array $values): array
{
    $s=[];
    foreach(garden_zone_fields() as $k=>[, $min,$max]) $s[$k]=garden_number($values[$k]??null,$min,$max);
    garden_require($s['trigger']<$s['target'] && $s['target']<=$s['capacity'],
        garden_words('Target must be above the trigger and within field capacity.', 'يجب أن يتجاوز الهدف حد بدء الري وألا يتعدى السعة الحقلية.'));
    return $s;
}

function garden_layout_write(int $uid): void
{
    if (post('act')==='orient') {
        garden_orient($uid);
        redirect('/garden/layout#planner');
    }
    if (in_array(post('act'),['optimise','drop_proposal'],true)) {
        irrigation_write($uid);
        redirect('/garden/layout?design=1#optimise');
    }
    if(post('act')==='remove_mark') {
        $id=garden_integer('id');
        garden_record($uid,'landmarks',$id);
        q('DELETE FROM garden_landmarks WHERE user_id=? AND id=?',[$uid,$id]);
        return;
    }
    $id=garden_integer('plant_id');
    garden_record($uid,'plants',$id);
    if(post('act')==='unmap'){
        q('DELETE FROM garden_map WHERE plant_id=? AND user_id=?',[$id,$uid]);
        return;
    }
    garden_require(post('act')==='place');
    $x=garden_integer('x',1,12);
    $y=garden_integer('y',1,8);
    $zone=garden_integer('zone_id',0);
    if($zone) garden_record($uid,'zones',$zone);
    garden_tx(function() use ($uid,$id,$x,$y,$zone){
        chat_lock_map($uid);
        foreach(garden_landmarks($uid) as $mark) {
            garden_require((int)$mark['x']!==$x || (int)$mark['y']!==$y,L('الخانة مشغولة بمعلم.','A landmark occupies this cell.'));
        }
        q('DELETE FROM garden_map WHERE plant_id=? AND user_id=?',[$id,$uid]);
        q('INSERT INTO garden_map (user_id,plant_id,x,y,zone_id) VALUES (?,?,?,?,?)',[$uid,$id,$x,$y,$zone]);
    });
}

function garden_sample_save(array $zone,array $data,string $origin): void
{
    $when=$data['measured_at']??null;
    garden_require(is_int($when) && $when<=now() && $when>=now()-7200 && is_bool($data['standing']??null));
    $vwc=garden_number($data['vwc']??null,0,100);
    $rain=garden_number($data['rain_mm']??null,0,1000);
    $owner=[$zone['user_id'],$zone['id']];
    garden_tx(function() use($owner,$origin,$vwc,$rain,$when,$data) {
        // A reading can be in flight when its owner removes a zone or the whole garden.
        chat_lock_map((int)$owner[0]);
        garden_record((int)$owner[0],'zones',(int)$owner[1]);
        $last=val('SELECT MAX(measured_at) FROM garden_samples WHERE user_id=? AND zone_id=?',$owner);
        garden_require($when>$last,garden_words('A newer reading already exists.', 'توجد قراءة أحدث بالفعل.'));
        q('INSERT INTO garden_samples (user_id,zone_id,measured_at,vwc,rain_mm,standing,origin) VALUES (?,?,?,?,?,?,?)',
            [...$owner,$when,$vwc,$rain,(int)$data['standing'],$origin]);
        q('DELETE FROM garden_samples WHERE user_id=? AND zone_id=? AND measured_at<? AND id NOT IN (SELECT sample_id FROM garden_runs WHERE zone_id=?)',
            [...$owner,now()-30*86400,$owner[1]]);
    });
}

// Root-zone water deficit in litres: delta VWC × effective soil volume.
// A measured reading already reflects past water. Never subtract rain a second time.
function garden_water_balance(array $settings,float $vwc): array
{
    $s=garden_zone_settings($settings);
    garden_number($vwc,0,100);
    garden_require($vwc<$s['trigger'],garden_words('Moisture is at or above the refill trigger.', 'الرطوبة عند حد بدء الري أو أعلى منه.'));
    $mm=($s['target']-$vwc)/100*$s['depth']*10;
    $litres=$mm*$s['area']/($s['efficiency']/100);
    $seconds=(int)floor(3600*$litres/$s['flow']);
    garden_require($seconds>0 && $seconds<=$s['max_minutes']*60,
        garden_words('Runtime outside the verified limit. Recheck flow and root-zone settings.', 'المدة خارج الحد المعتمد. راجع التدفق وبيانات الجذور.'));
    return ['seconds'=>$seconds,'litres'=>round($litres,2),'mm'=>round($mm,2)];
}

function garden_latest_sample(array $zone): ?array
{
    return one('SELECT * FROM garden_samples WHERE user_id=? AND zone_id=? ORDER BY measured_at DESC LIMIT 1',[$zone['user_id'],$zone['id']]);
}

function garden_runtime(array $zone,int $start): array
{
    $uid=(int)$zone['user_id'];
    $sample=garden_latest_sample($zone);
    $obs=one('SELECT * FROM garden_observations WHERE user_id=? ORDER BY observed_date DESC,id DESC LIMIT 1',[$uid]);
    garden_require($sample && $sample['measured_at']>=max(now(),$start)-7200,
        garden_words('Measure the root zone within two hours of the start.', 'قِس رطوبة الجذور خلال ساعتين قبل الموعد.'));
    $blocked=$obs && (in_array($obs['moisture'],['standing','saturated'],true)
        || ($obs['observed_date']===date('Y-m-d') && $obs['rain']==='yes'));
    garden_require(!$blocked && !(int)$sample['standing'] && (float)$sample['rain_mm']===0.0,
        garden_words('Rain or standing water recorded. Pause and check drainage and soil again.', 'سُجّلت أمطار أو مياه راكدة. أوقف الري وافحص الصرف والتربة مجدداً.'));
    $calc=garden_water_balance(json_decode($zone['settings'],true),(float)$sample['vwc']);
    $forecast=garden_forecast($uid);
    $rain=garden_forecast_rain($forecast,now(),max(now(),$start)+$calc['seconds']+3*3600);
    garden_require($rain!==null,garden_words('Refresh weather before planning a run.', 'حدّث الطقس قبل تحديد موعد الري.'));
    garden_require($rain==0,garden_words('Rain forecast. Wait for an on-site check.', 'الأمطار متوقعة. انتظر الفحص الميداني.'));
    return $calc+['sample_id'=>(int)$sample['id'],'issued_at'=>(int)$forecast['issued_at']];
}

function garden_run_safe(array $zone,array $run): bool
{
    if ($run['status']!=='approved' || $run['start_at']<now()-300) return false;
    try {
        $check=garden_runtime($zone,(int)$run['start_at']);
        return $check['seconds']===(int)$run['seconds'] && $check['sample_id']===(int)$run['sample_id'];
    } catch (DomainException $e) { return false; }
}

function garden_zone_write(int $uid): void
{
    $action=post('act');
    if ($action==='zone'){
        garden_limit('garden_zones',$uid,100,'zones');
        $name=garden_value('name',80);
        garden_require($name!=='' && post('verified')==='1');
        $settings=garden_zone_settings($_POST);
        q('INSERT INTO garden_zones (user_id,name,settings,created_at) VALUES (?,?,?,?)',[$uid,$name,garden_json($settings),now()]);
        return;
    }
    $id=garden_integer('id');
    $z=garden_record($uid,'zones',$id);
    if ($action==='pair' || $action==='revoke'){
        $secret=$action==='pair' ? bin2hex(random_bytes(32)) : '';
        q('UPDATE garden_zones SET secret_hash=? WHERE id=? AND user_id=?',[$secret ? hash('sha256',$secret):null,$id,$uid]);
        if ($secret) $_SESSION['zone_key_'.$uid]=[$id,$secret];
        else unset($_SESSION['zone_key_'.$uid]);
        return;
    }
    if ($action==='remove_zone'){
        garden_tx(function() use ($uid,$id){
            chat_lock_map($uid);
            water_forget_zone($uid,$id);
            q('UPDATE garden_map SET zone_id=0 WHERE user_id=? AND zone_id=?',[$uid,$id]);
            q('DELETE FROM garden_samples WHERE user_id=? AND zone_id=?',[$uid,$id]);
            q('DELETE FROM garden_runs WHERE user_id=? AND zone_id=?',[$uid,$id]);
            q('DELETE FROM garden_zones WHERE user_id=? AND id=?',[$uid,$id]);
        });
        unset($_SESSION['zone_key_'.$uid]);
        return;
    }
    if ($action==='sample'){
        garden_require(in_array(post('standing'),['yes','no'],true));
        garden_sample_save($z,['vwc'=>post('vwc'),'rain_mm'=>post('rain_mm'),'measured_at'=>now(),'standing'=>post('standing')==='yes'],'manual');
        return;
    }
    if ($action==='cancel'){
        q("UPDATE garden_runs SET status='cancelled',updated_at=? WHERE user_id=? AND zone_id=? AND id=? AND status='approved'",
            [now(),$uid,$id,garden_integer('run_id')]);
        return;
    }
    garden_require($action==='schedule' && post('approve')==='1');
    $start=strtotime(post('start'));
    garden_require($start!==false && date('Y-m-d\TH:i',$start)===post('start') && $start>=now() && $start<=now()+3600,garden_words('Select a start within the next hour.', 'اختر موعداً خلال الساعة القادمة.'));
    garden_tx(function() use($uid,$id,$start,$z){
        chat_lock_map($uid);
        garden_record($uid,'zones',$id);
        $c=garden_runtime($z,$start);
        garden_require($c['seconds']===garden_integer('seconds') && $c['sample_id']===garden_integer('sample_id'));
        garden_require(!val("SELECT 1 FROM garden_runs WHERE user_id=? AND zone_id=? AND status IN ('approved','completed') AND start_at+seconds>?",
            [$uid,$id,now()-300]),garden_words('A run is already scheduled or recent. Review it first.', 'يوجد موعد ري قائم أو حديث. راجعه أولاً.'));
        q("INSERT INTO garden_runs (user_id,zone_id,sample_id,start_at,seconds,litres,status,created_at,updated_at) VALUES (?,?,?,?,?,?,'approved',?,?)",
            [$uid,$id,$c['sample_id'],$start,$c['seconds'],$c['litres'],now(),now()]);
    });
}
