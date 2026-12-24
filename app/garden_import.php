<?php
declare(strict_types=1);

use function Bidar\Garden\{ask,schema};

function gd_csv(string $raw): array
{
    $fp=fopen('php://temp','w+');
    fwrite($fp,preg_replace('/^\xEF\xBB\xBF/','',$raw)); rewind($fp);
    $head=fgetcsv($fp,0,',','"','');
    garden_require(is_array($head));
    $head=array_map('trim',$head);
    garden_require(count(array_unique($head))===count($head) && in_array('ref',$head,true));
    $rows=[];
    while(($line=fgetcsv($fp,0,',','"',''))!==false){
        if($line===[null]) continue;
        garden_require(count($line)===count($head) && count($rows)<250);
        $row=array_combine($head,$line)+['kind'=>'plant'];
        $rows[]=array_filter($row,fn($v)=>$v!=='' && $v!==null);
    }
    fclose($fp);
    return $rows;
}

function gd_decode(string $raw): array
{
    try { $rows=json_decode($raw,true,16,JSON_THROW_ON_ERROR); }
    catch(JsonException $e){ throw new DomainException(L('تحقق من تنسيق JSON','Check the JSON formatting.')); }
    garden_require(is_array($rows));
    return $rows;
}

function gd_transcribe(string $text,?array $file): array
{
    $str=['type'=>'string'];
    $shape=schema(['records'=>['type'=>'array','items'=>schema([
        'kind'=>['type'=>'string','enum'=>array_keys(gd_fields())],'ref'=>$str,
        'fields'=>['type'=>'array','items'=>schema(['key'=>$str,'value'=>$str])],
        'excerpt'=>$str,'confidence'=>['type'=>'string','enum'=>['low','medium','high']],
        'missing'=>$str
    ])]]);
    return ask('garden_parse',
        'Extract only reported facts from a short inventory, diagram, photo, report or update. Use exact source IDs. If missing, propose a unique short label and flag this in missing. Preserve source language. No guessed quantities, species, dates or dimensions. Distinguish positions, shared outlets, biological groups, seasonal batches and perennial plants. One occupancy per batch-position pair. Never count a vacancy or equipment as a plant. Return sparse field pairs from the supplied dictionary only. Include short exact excerpt or page locator and uncertainties. Dates ISO YYYY-MM-DD only. For unsupported data report missing. Return an empty list if the complete input cannot fit.',
        $shape,['fields'=>gd_fields(),'text'=>$text,'crop_codes'=>array_keys(crops())],
        function($data){
            $rows=$data['records']??null;
            garden_require(is_array($rows)&&array_is_list($rows)&&count($rows)>0&&count($rows)<=100,
                L('قسّم البيانات إلى دفعات أصغر','No complete extraction. Try a smaller section.'));
            $out=[];
            foreach($rows as $item){
                garden_require(is_array($item) && count($item)===6 && is_array($item['fields']??null) && array_is_list($item['fields'])
                    && in_array($item['confidence']??'', ['low','medium','high'],true));
                foreach(['kind','ref','excerpt','missing'] as $k) garden_require(is_string($item[$k]??null) && mb_strlen($item[$k])<=500);
                $row=['kind'=>$item['kind'],'ref'=>$item['ref']];
                foreach($item['fields'] as $pair){
                    garden_require(is_array($pair) && count($pair)===2 && is_string($pair['key']??null) && is_string($pair['value']??null) && !isset($row[$pair['key']]));
                    $row[$pair['key']]=$pair['value'];
                }
                $out[]=['row'=>gd_clean($row),'source'=>$item['excerpt'],'confidence'=>$item['confidence'],'missing'=>$item['missing']];
            }
            return $out;
        },fn()=>['records'=>[['kind'=>'plant','ref'=>'DEMO-1','fields'=>[['key'=>'name_en','value'=>'Demo lime']],'excerpt'=>'Simulation','confidence'=>'low','missing'=>'quantity']] ],$file);
}

function gd_preview(int $uid): void
{
    $mode=post('mode'); $text=post('records'); $label=garden_value('source_label',160);
    garden_require(in_array($mode,['csv','json','ai'],true) && $label!=='' && strlen($text)<=200000);
    $file=null; $digest=hash('sha256',$text);
    if(($_FILES['file']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
        $up=$_FILES['file'];
        garden_require($up['error']===UPLOAD_ERR_OK && is_uploaded_file($up['tmp_name']) && $up['size']<=($mode==='ai'?5000000:200000));
        $bytes=file_get_contents($up['tmp_name']);
        garden_require(is_string($bytes) && $bytes!=='');
        $digest=hash('sha256',$text."\0".$bytes);
        if($mode!=='ai'){
            garden_require($text===''); $text=$bytes;
        } elseif(str_starts_with($bytes,'%PDF-')){
            $file=['type'=>'input_file','filename'=>'garden.pdf','file_data'=>'data:application/pdf;base64,'.base64_encode($bytes)];
        } else {
            $info=@getimagesizefromstring($bytes);
            garden_require($info && $info[0]*$info[1]<=24000000 && in_array($info['mime'],['image/jpeg','image/png','image/webp'],true));
            $file=['type'=>'input_image','image_url'=>'data:'.$info['mime'].';base64,'.base64_encode($bytes),'detail'=>'high'];
        }
    }
    garden_require(($text!=='' || $file) && mb_check_encoding($text,'UTF-8'));
    $entries=[];
    if($mode==='ai'){
        garden_require(mb_strlen($text)<=12000);
        $entries=gd_transcribe($text,$file);
        if(cfg('ai_mock')) $mode='simulation';
    } else {
        $rows=$mode==='csv'?gd_csv($text):gd_decode($text);
        garden_require(array_is_list($rows) && count($rows)>0 && count($rows)<=250);
        foreach($rows as $i=>$raw){
            garden_require(is_array($raw));
            try { $clean=gd_clean($raw); }
            catch(DomainException $e){ throw new DomainException('#'.($i+1).' '.$e->getMessage()); }
            $entries[]=['row'=>$clean,'raw'=>$raw,'source'=>'#'.($i+1),'confidence'=>'','missing'=>''];
        }
    }
    $inventory=gd_inventory($uid); $seen=[];
    foreach($entries as $i=>$entry){
        $r=$entry['row']; $key=$r['kind'].'/'.gd_key($r['ref']);
        garden_require(!isset($seen[$key]),L('رمز مكرر','Duplicate reference').' '.$key);
        $seen[$key]=true;
        garden_require(empty($inventory[$key]['_ambiguous']),L('وحّد رموز النباتات أولاً','Resolve duplicate inventory labels first.'));
        $entries[$i]['before']=$inventory[$key]??[];
    }
    $payload=garden_json($entries);
    garden_require(strlen($payload)<=1000000);
    q("DELETE FROM garden_imports WHERE user_id=? AND state='pending' AND created_at<?",[$uid,now()-86400]);
    garden_require((int)val("SELECT COUNT(*) FROM garden_imports WHERE user_id=? AND state='pending'",[$uid])<10,L('راجع المسودات المفتوحة أولاً','Finish or discard pending imports first.'));
    $id=ins("INSERT INTO garden_imports (user_id,origin,digest,source_label,preview,state,created_at) VALUES (?,?,?,?,?,'pending',?)",
        [$uid,$mode,$digest,$label,$payload,now()]);
    redirect('/garden/data?review='.$id);
}

function gd_apply(int $uid,int $id,array $selected,array $edits): void
{
    garden_tx(function() use($uid,$id,$selected,$edits){
        if(db_driver()==='mysql') one('SELECT id FROM users WHERE id=? FOR UPDATE',[$uid]);
        garden_require(q("UPDATE garden_imports SET state='approved',decided_at=? WHERE user_id=? AND id=? AND state='pending' AND created_at>=?",
            [now(),$uid,$id,now()-86400])->rowCount()===1);
        $job=garden_record($uid,'imports',$id);
        $preview=gd_decode($job['preview']); $inventory=gd_inventory($uid); $changes=[];
        garden_require(count($selected)>0 && count($selected)<=250);
        foreach($selected as $i){
            garden_require(is_string($i) && ctype_digit($i) && isset($preview[$i]));
            $entry=$preview[$i]; $r=$entry['row'];
            if(isset($edits[$i])){
                garden_require(is_string($edits[$i]) && strlen($edits[$i])<=12000);
                $patch=gd_clean(gd_decode($edits[$i]));
                garden_require($patch['kind']===$r['kind'] && $patch['ref']===$r['ref']);
                $r=$patch;
            }
            $key=$r['kind'].'/'.gd_key($r['ref']);
            $prior=$inventory[$key]??[];
            garden_require($entry['before']===$prior && (!$prior || $prior['ref']===$r['ref']),
                L('تغيّرت البيانات، أعد المعاينة','Record changed or reference case differs. Preview again.').' '.$key);
            $next=$r+$prior;
            if($next==$prior) continue;
            $inventory[$key]=$next; $changes[$key]=[$prior,$next];
        }
        garden_require((bool)$changes,L('لا توجد تغييرات جديدة','No new changes.'));
        garden_require(count($inventory)<=10000);
        foreach($changes as [$prior,$next]) gd_validate($next,$inventory,$uid);
        $audit=[];
        foreach($changes as $key=>[$prior,$next]){
            gd_store($uid,$next);
            foreach($preview as $entry) if($entry['row']['kind'].'/'.gd_key($entry['row']['ref'])===$key) $audit[]=$entry;
            q('INSERT INTO garden_revisions (user_id,import_id,kind,ref,prior_data,accepted_data,approved_at) VALUES (?,?,?,?,?,?,?)',
                [$uid,$id,$next['kind'],$next['ref'],garden_json($prior),garden_json($next),now()]);
        }
        q('UPDATE garden_imports SET preview=? WHERE id=? AND user_id=?',[garden_json($audit),$id,$uid]);
    });
}

function garden_data_write(int $uid): void
{
    if(post('act')==='single'){
        garden_require(is_array($_POST['fields']??null));
        $_POST['records']=garden_json([array_filter($_POST['fields'],fn($v)=>$v!=='')]);
        $_POST['mode']='json';
        gd_preview($uid);
        return;
    }
    if(post('act')==='preview'){ gd_preview($uid); return; }
    $id=garden_integer('id');
    if(post('act')==='discard'){
        q("DELETE FROM garden_imports WHERE user_id=? AND id=? AND state='pending'",[$uid,$id]);
        return;
    }
    garden_require(post('act')==='apply' && post('approve')==='1' && is_array($_POST['take']??null) && is_array($_POST['edit']??[]));
    gd_apply($uid,$id,$_POST['take'],$_POST['edit']??[]);
}

function garden_data_export(): void
{
    $uid=(int)require_login()['id'];
    header('Cache-Control: private, no-store');
    if(qs('format')==='csv'){
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="bidar-records.csv"');
        $rows=gd_inventory($uid);
        $keys=['kind'=>true,'ref'=>true];
        foreach($rows as $row) $keys+=array_fill_keys(array_keys($row),true);
        unset($keys['_id'],$keys['_ambiguous']);
        $fp=fopen('php://output','w');
        fwrite($fp,"\xEF\xBB\xBF");
        fputcsv($fp,array_keys($keys),',','"','');
        foreach($rows as $row){
            $line=[];
            foreach($keys as $k=>$_){
                $v=$row[$k]??'';
                if(is_string($v) && preg_match('/^[\s\p{C}]*[=+@-]/u',$v)) $v="'".$v;
                $line[]=$v;
            }
            fputcsv($fp,$line,',','"','');
        }
        fclose($fp);
        return;
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="bidar-records.json"');
    $rows=array_values(gd_inventory($uid));
    foreach($rows as &$r) unset($r['_id'],$r['_ambiguous']);
    echo garden_json($rows);
}
