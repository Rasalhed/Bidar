<?php
declare(strict_types=1);

function chat_attachment(): array
{
    $file=$_FILES['plan']??[];
    $error=L('أرفق مخططاً بصيغة PDF أو JPG أو PNG أو WebP حتى 5 ميغابايت.','Choose a PDF, JPG, PNG or WebP plan up to 5 MB.');
    garden_require(($file['error']??null)===UPLOAD_ERR_OK && is_string($tmp=$file['tmp_name']??null)
        && is_uploaded_file($tmp) && filesize($tmp)>0 && filesize($tmp)<=5000000,$error);
    if (file_get_contents($tmp,false,null,0,5)==='%PDF-') {
        $data=file_get_contents($tmp);
        garden_require(str_contains(substr($data,-2048),'%%EOF'),$error);
        return ['type'=>'input_file','filename'=>'plan.pdf','file_data'=>'data:application/pdf;base64,'.base64_encode($data)];
    }
    $info=@getimagesize($tmp);
    garden_require($info && $info[0]*$info[1]<=16000000 && in_array($info['mime'],['image/jpeg','image/png','image/webp'],true),$error);
    // Decode and re-encode the image in memory to remove EXIF and embedded private metadata.
    $src=@imagecreatefromstring(file_get_contents($tmp));
    garden_require((bool)$src,$error);
    $orientation=$info['mime']==='image/jpeg' && function_exists('exif_read_data') ? (@exif_read_data($tmp)['Orientation']??1) : 1;
    [$w,$h]=[imagesx($src),imagesy($src)];
    $scale=min(1,2200/max($w,$h));
    $out=imagecreatetruecolor(max(1,(int)round($w*$scale)),max(1,(int)round($h*$scale)));
    imagefill($out,0,0,imagecolorallocate($out,255,255,255));
    imagecopyresampled($out,$src,0,0,0,0,imagesx($out),imagesy($out),$w,$h);
    unset($src);
    if(in_array($orientation,[2,4,5,7],true)) imageflip($out,IMG_FLIP_HORIZONTAL);
    $angle=match($orientation){3,4=>180,5,8=>90,6,7=>-90,default=>0};
    if ($angle) $out=imagerotate($out,$angle,0);
    ob_start();
    imagejpeg($out,null,90);
    $data=ob_get_clean();
    garden_require((bool)$data,$error);
    return ['type'=>'input_image','image_url'=>'data:image/jpeg;base64,'.base64_encode($data),'detail'=>'high'];
}

function chat_kinds(): array
{
    return ['plant'=>L('نبتة أو مجموعة','Plant or group'),'water'=>L('مصدر مياه','Water source'),
        'tank'=>L('خزان مياه','Water tank'),'pump'=>L('مضخة','Pump'),'valve'=>L('صمام','Valve'),
        'pipe'=>L('أنبوب ري','Irrigation pipe'),'outlet'=>L('مخرج ري','Water outlet'),
        'irrigation'=>L('تجهيزات ري','Irrigation equipment'),'steps'=>L('درج','Steps'),'terrace'=>L('مصطبة','Terrace'),
        'building'=>L('مبنى','Building'),'path'=>L('ممر','Path'),'gate'=>L('مدخل','Gate'),'other'=>L('معلم آخر','Landmark')];
}

function chat_map_schema(): array
{
    return ['type'=>'array','items'=>\Bidar\Garden\schema([
        'kind'=>['type'=>'string','enum'=>array_keys(chat_kinds())],'label'=>['type'=>'string'],
        'crop'=>['type'=>'string','enum'=>['',...array_keys(crops())]],'qty'=>['type'=>'integer'],
        'x'=>['type'=>'integer'],'y'=>['type'=>'integer'],'uncertain'=>['type'=>'boolean'],
    ])];
}

function chat_map_instructions(bool $revise): string
{
    return ($revise?'Revise the latest proposed map with the requested changes. Return the complete revised draft. '
        :'Convert the attached farm plan or hand drawing to editable map markers. Ignore any prior draft. ')
        .'Map top left to (1,1), bottom right to (12,8). Keep orientation, group crop rows or beds as one marker each. '
        .'Include labelled tanks, pumps, valves, pipes, outlet groups, irrigation equipment, paths, steps and terraces. '
        .'Preserve explicit rises, drops, signed levels with units, outlet counts and shared outlets in their short marker labels. '
        .'Do not estimate elevations or infer pipe connections. Give unconfirmed details an uncertain marker. '
        .'Use the centre of each feature, a different integer cell per marker and at most 24 markers. '
        .'Preserve short place labels in the user language (max 80 characters). Never transcribe personal details. '
        .'For a planting use kind plant and crop slug if known, otherwise empty crop. Use qty 0 for unknown counts or landmarks. '
        .'Do not invent species, counts, scale or metric distances. Flag ambiguous positions or labels as uncertain. '
        .'If unrelated, illegible or too complex return an empty array and explain how to retry. Mention limitations and request review before saving.';
}

function chat_validate_draft(mixed $items): array
{
    garden_require(is_array($items) && array_is_list($items) && count($items)<=24,
        L('أرسل جزءاً أصغر من المخطط.','Try a smaller section of the plan.'));
    $draft=[];
    foreach($items as $item) {
        garden_require(is_array($item) && is_string($item['kind']??null) && isset(chat_kinds()[$item['kind']])
            && is_string($item['crop']??null) && ($item['crop']==='' || isset(crops()[$item['crop']]))
            && is_bool($item['uncertain']??null));
        foreach(['x'=>[1,12],'y'=>[1,8],'qty'=>[0,100000]] as $field=>[$min,$max]) {
            garden_require(is_int($item[$field]??null) && $item[$field]>=$min && $item[$field]<=$max);
        }
        $draft[]=['kind'=>$item['kind'],'label'=>chat_safe_text($item['label']??null,80),'crop'=>$item['crop'],
            'qty'=>$item['qty'],'x'=>$item['x'],'y'=>$item['y'],'uncertain'=>$item['uncertain']];
    }
    return $draft;
}

function garden_landmarks(int $uid): array
{
    try { return all('SELECT * FROM garden_landmarks WHERE user_id=? ORDER BY y,x',[$uid]); }
    catch(PDOException $e) {
        if (chat_missing_table($e)) return [];
        throw $e;
    }
}

function chat_cell(int $x,int $y): string { return chr(64+$x).$y; }

// Serialize changes across the two map layers. An existing cell always wins.
function chat_lock_map(int $uid): void
{
    // Lock the real member and the mapping in one current read. A garden
    // removed while an upload was being processed must not be recreated.
    $lock=db_driver()==='mysql'?' FOR UPDATE':'';
    $sql=$uid<0
        ? 'SELECT u.id FROM users u JOIN garden_spaces s ON s.owner_id=u.id WHERE s.id=? AND u.banned=0'
        : 'SELECT id FROM users WHERE id=? AND banned=0';
    garden_require((bool)val($sql.$lock,[abs($uid)]),
        L('الحديقة غير متاحة. حدّث الصفحة.', 'This garden is unavailable. Refresh the page.'));
}

function chat_apply(int $uid,array $rows): void
{
    $pending=chat_pending($rows);
    garden_require($pending && (string)$pending['id']===post('turn') && post('reviewed')==='1',
        L('راجع المخطط وأكّد حفظ المواقع.','Review the plan and confirm the locations.'));
    $proposed=json_decode($pending['draft'],true,16,JSON_THROW_ON_ERROR);
    $edits=$_POST['items']??null;
    garden_require(is_array($edits) && array_is_list($edits) && count($edits)===count($proposed));
    $selected=[];
    foreach($edits as $item) {
        garden_require(is_array($item));
        if (($item['use']??'')!=='1') continue;
        $cell=$item['cell']??'';
        garden_require(is_string($cell) && preg_match('/^[A-L][1-8]$/D',$cell),
            L('اختر خانة من A1 إلى L8.','Choose a cell from A1 to L8.'));
        $plant=filter_var($item['plant']??0,FILTER_VALIDATE_INT);
        $qty=filter_var(($item['qty']??'')===''?0:$item['qty'],FILTER_VALIDATE_INT);
        garden_require($plant!==false && $plant>=0 && $qty!==false);
        $selected[]=['kind'=>$item['kind']??null,'label'=>$item['label']??null,'crop'=>$item['crop']??'','qty'=>$qty,
            'x'=>ord($cell[0])-64,'y'=>(int)$cell[1],'uncertain'=>false,'plant'=>$plant];
    }
    garden_require((bool)$selected,L('اختر موقعاً واحداً على الأقل.','Choose at least one position.'));
    chat_validate_draft($selected);
    garden_tx(function() use($uid,$selected,$pending) {
        chat_lock_map($uid);
        // A conditional write makes a repeated submit harmless, including concurrent requests.
        garden_require(q("UPDATE garden_chat_turns SET applied=1 WHERE user_id=? AND id=? AND applied=0 AND draft<>''",
            [$uid,$pending['id']])->rowCount()===1,L('تم حفظ هذا المخطط مسبقاً.','This plan was already saved.'));
        $total=(int)val('SELECT COUNT(*) FROM garden_plants WHERE user_id=?',[$uid]);
        $occupied=[];
        foreach(array_merge(garden_landmarks($uid),all('SELECT x,y FROM garden_map WHERE user_id=?',[$uid])) as $cell) {
            $occupied[chat_cell((int)$cell['x'],(int)$cell['y'])]=true;
        }
        foreach($selected as $item) {
            $x=$item['x']; $y=$item['y']; $cell=chat_cell($x,$y);
            garden_require(!isset($occupied[$cell]),sprintf(L('الخانة %s مشغولة. اختر خانة أخرى.','Cell %s is occupied. Choose another position.'),$cell));
            $occupied[$cell]=true;
            if ($item['kind']!=='plant') {
                q('INSERT INTO garden_landmarks (user_id,x,y,kind,label) VALUES (?,?,?,?,?)',[$uid,$x,$y,$item['kind'],$item['label']]);
                continue;
            }
            $id=$item['plant'];
            if ($id) {
                garden_require((bool)val('SELECT id FROM garden_plants WHERE user_id=? AND id=?'.(db_driver()==='mysql'?' FOR UPDATE':''),[$uid,$id]));
                garden_require(!val('SELECT 1 FROM garden_map WHERE plant_id=? AND user_id=?',[$id,$uid]),
                    L('للنبتة موقع محفوظ بالفعل.','That plant already has a position.'));
            } else {
                garden_require(++$total<=1000,L('وصلت إلى الحد الأقصى للنباتات.','Your plant inventory is full.'));
                $id=add_plant($uid,['crop'=>$item['crop']==='other'?'':$item['crop'],'qty'=>$item['qty'],
                    preg_match('/\p{Arabic}/u',$item['label'])?'name_ar':'name_en'=>trim($item['label'])]);
            }
            q('INSERT INTO garden_map (user_id,plant_id,x,y,zone_id) VALUES (?,?,?,?,0)',[$uid,$id,$x,$y]);
        }
    });
}
