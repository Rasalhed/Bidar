<?php
declare(strict_types=1);

use function Bidar\Garden\{ask,schema};

function garden_lab_fields(): array
{
    return [
        'soil_ph'=>[garden_words('Soil pH','حموضة التربة'),14],
        'soil_ec'=>[garden_words('Soil EC','ملوحة التربة').' (dS/m)',60],
        'soil_om'=>[garden_words('Organic matter','المادة العضوية').' (%)',100],
        'water_ph'=>[garden_words('Water pH','حموضة الماء'),14],
        'water_ec'=>[garden_words('Water EC','ملوحة الماء').' (dS/m)',60],
    ];
}

function garden_validate_lab(array $data): array
{
    $out=[];
    foreach(garden_lab_fields() as $key=>[, $max]) {
        $raw=$data[$key]??null;
        if ($raw===null || $raw==='') continue;
        $out[$key]=round(garden_number($raw,0,$max),3);
    }
    garden_require((bool)$out,garden_words('Enter at least one clear reading in the listed units.','أدخل قراءة واضحة واحدة على الأقل بالوحدات المحددة.'));
    return $out;
}

function garden_extract_report(): array
{
    $file=$_FILES['report']??[];
    garden_require(post('consent')==='1' && ($file['error']??null)===UPLOAD_ERR_OK
        && is_string($file['tmp_name']) && is_uploaded_file($file['tmp_name']) && $file['size']<=5000000);
    // Never store lab documents in the public uploads directory or the session.
    $bytes=file_get_contents($file['tmp_name']);
    garden_require((bool)$bytes);
    if (str_starts_with($bytes,'%PDF-')){
        $part=['type'=>'input_file','filename'=>'report.pdf','file_data'=>'data:application/pdf;base64,'.base64_encode($bytes)];
    } else {
        $info=@getimagesizefromstring($bytes);
        garden_require($info && $info[0]*$info[1]<=24000000 && in_array($info['mime'],['image/jpeg','image/png','image/webp'],true));
        $part=['type'=>'input_image','image_url'=>'data:'.$info['mime'].';base64,'.base64_encode($bytes),'detail'=>'high'];
    }
    $properties=array_fill_keys(array_keys(garden_lab_fields()),['type'=>['number','null']]);
    return ask('garden_lab','Transcribe one sample only. Soil and irrigation water pH are unitless, EC is dS/m, soil organic matter is percent. '
        .'Return null for unclear, missing, conflicting or differently unitised results. No conversions or inferred values.',
        schema($properties),['task'=>'Extract numeric soil and irrigation water results.'], 'garden_validate_lab',
        fn()=>['soil_ph'=>7.2,'water_ec'=>0.5], $part);
}

function garden_fertiliser(float $target,float $percent,float $cap): float
{
    garden_require($target>0 && $percent>0 && $percent<=100 && $cap>0);
    $grams=100*$target/$percent;
    garden_require(is_finite($grams) && $grams<=1000000 && $grams<=$cap && $grams>=0.01,
        garden_words('Outside the confirmed product limit. Review the target and label with your adviser.', 'الكمية خارج حدود المنتج المؤكدة. راجع الهدف والملصق مع المختص.'));
    return floor($grams*100)/100;
}

function garden_lab_write(int $uid): void
{
    if (post('act')==='extract') {
        $_SESSION['garden_extract_'.$uid]=garden_extract_report();
        flash('info',garden_words('Check each extracted reading against the report before saving.', 'قارن كل قراءة بالتقرير قبل الحفظ.'));
        redirect('/garden/lab');
    }
    if (post('act')==='sample') {
        garden_limit('garden_lab',$uid,200,'lab');
        $date=post('measured');
        $source=garden_value('source',160);
        garden_require(garden_date_ok($date) && $date<=date('Y-m-d') && $source!=='' && post('verified')==='1');
        $values=garden_validate_lab($_POST);
        q('INSERT INTO garden_lab (user_id,measured,source,readings,created_at) VALUES (?,?,?,?,?)',[$uid,$date,$source,garden_json($values),now()]);
        return;
    }
    $lab=garden_record($uid,'lab',garden_integer('id'));
    if (post('act')==='remove_sample') {
        garden_tx(function() use ($uid,$lab){
            q('DELETE FROM garden_calcs WHERE user_id=? AND lab_id=?',[$uid,$lab['id']]);
            q('DELETE FROM garden_lab WHERE user_id=? AND id=?',[$uid,$lab['id']]);
        });
        return;
    }
    garden_require(post('act')==='fertiliser' && post('verified')==='1' && in_array(post('nutrient'),['N','P2O5','K2O'],true));
    $name=garden_value('product',120);
    garden_require($name!=='');
    $target=garden_number(post('target_g'),0.01,1000000);
    $pct=garden_number(post('pct'),0.01,100);
    $cap=garden_number(post('ceiling_g'),0.01,1000000);
    $quantity=garden_fertiliser($target,$pct,$cap);
    garden_limit('garden_calcs',$uid,500,'lab');
    q('INSERT INTO garden_calcs (user_id,lab_id,nutrient,target_g,pct,product_g,product,ceiling_g,created_at) VALUES (?,?,?,?,?,?,?,?,?)',
        [$uid,$lab['id'],post('nutrient'),$target,$pct,$quantity,$name,$cap,now()]);
}
