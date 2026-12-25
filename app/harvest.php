<?php
declare(strict_types=1);

function harvest_seasons(): array
{
    return ['annual'=>L('السنة كاملة','Whole year'), 'winter'=>L('الشتاء','Winter'), 'spring'=>L('الربيع','Spring'),
        'summer'=>L('الصيف','Summer'), 'autumn'=>L('الخريف','Autumn')];
}

function harvest_title(): string { return L('الحصاد الموسمي','Seasonal harvest'); }

// Store whole grams to keep subtotals exact, including very small harvests and crop failures.
function harvest_grams(string $kg): int
{
    $value=str_replace(['٫',','],'.',ascii_digits(trim($kg)));
    garden_require((bool)preg_match('/^([0-9]{1,8})(?:\.([0-9]{1,3}))?$/D',$value,$m),
        L('أدخل الوزن بالكيلوغرام حتى ثلاث منازل عشرية.','Enter kilograms with up to three decimal places.'));
    return (int)$m[1]*1000+(int)str_pad($m[2]??'',3,'0');
}

function harvest_kg(int $grams): string
{
    return intdiv($grams,1000).($grams%1000 ? '.'.rtrim(sprintf('%03d',$grams%1000),'0') : '');
}

function harvest_label(array $row): string
{
    $name=crop_name($row['crop']) ?: $row['crop_name'];
    return $row['plant_id'] ? $name.' · '.$row['plant_ref'] : $name.' · '.L('إجمالي المحصول','Crop total');
}

// An individual measurement requires its own plant record. A row for ten
// trees is eligible for the crop total, never multiplied by the quantity.
function harvest_targets(int $uid): array
{
    $totals=$plants=[];
    foreach (plants_by_type(plants_of($uid)) as $p) {
        $crop=plant_display_crop($p);
        if ($crop==='bee') continue;
        $name=crop_name($crop) ?: $crop;
        if (in_array($crop,['other','veg','orn'],true)) {
            $name=farm_first_name($p,['name_en','name_ar','name_bn']);
            if ($name==='') continue;
            $crop='custom-'.hash('sha256',farm_name_key($name));
        }
        $info=['crop'=>$crop,'crop_name'=>$name];
        $totals['all:'.$crop]=$info+['plant_id'=>0,'plant_ref'=>''];
        if ((int)$p['qty']===1) $plants['plant:'.$p['id']]=$info+['plant_id'=>(int)$p['id'],'plant_ref'=>$p['plant_ref']];
    }
    return [$totals,$plants];
}

function harvest_record(int $uid,int $id): array
{
    $row=one('SELECT * FROM garden_harvests WHERE user_id=? AND id=?',[$uid,$id]);
    garden_require((bool)$row,L('سجل الحصاد غير متاح.','Harvest record unavailable.'));
    return $row;
}

// Called in a transaction. Lock the same garden key as deletion and imports,
// so concurrent submissions cannot both claim the same harvest.
function harvest_apply(int $uid): int
{
    chat_lock_map($uid);
    $id=garden_integer('id',0);
    if (post('act')==='delete_harvest') {
        $row=harvest_record($uid,$id);
        q('DELETE FROM garden_harvests WHERE user_id=? AND id=?',[$uid,$id]);
        return (int)$row['season_year'];
    }
    garden_require(post('act')==='harvest');
    $year=garden_integer('year',1900,(int)date('Y'));
    $season=post('season');
    garden_require(isset(harvest_seasons()[$season]));
    $grams=harvest_grams(post('kg'));
    if ($id) {
        // Preserve the original crop and plant reference even if a tree was removed.
        $target=harvest_record($uid,$id);
    } else {
        [$totals,$plants]=harvest_targets($uid);
        $target=($totals+$plants)[post('target')]??null;
        garden_require((bool)$target,L('اختر محصولاً أو نبتة من هذه الحديقة.','Choose a crop or plant from this garden.'));
    }
    $plant=(int)$target['plant_id'];
    $crop=$target['crop'];
    $others=all('SELECT crop,season,plant_id FROM garden_harvests WHERE user_id=? AND season_year=? AND id<>?
        AND (crop=? OR (plant_id=? AND plant_id<>0))',[$uid,$year,$id,$crop,$plant]);
    foreach ($others as $row) {
        $sameSeason=$row['season']===$season;
        garden_require($sameSeason || ($season!=='annual' && $row['season']!=='annual'),
            L('لهذا المحصول، اختر إجمالي السنة أو سجلات المواسم المنفصلة.','For this crop, use either the whole year or separate seasons.'));
        if (!$sameSeason) continue;
        garden_require((int)$row['plant_id']!==$plant,
            L('هذا الحصاد مسجّل. عدّل الوزن في السجل الحالي.','This harvest is already recorded. Edit the existing weight.'));
        garden_require($plant && $row['plant_id'],
            L('لتجنّب تكرار الوزن، اختر إجمالي المحصول أو أوزان النباتات المنفردة لهذا الموسم.','To avoid double counting, use either a crop total or individual plant weights for this season.'));
    }
    if ($id) {
        q('UPDATE garden_harvests SET season_year=?,season=?,grams=?,updated_at=? WHERE user_id=? AND id=?',[$year,$season,$grams,now(),$uid,$id]);
    } else {
        q('INSERT INTO garden_harvests (user_id,season_year,season,crop,crop_name,plant_id,plant_ref,grams,updated_at)
            VALUES (?,?,?,?,?,?,?,?,?)',[$uid,$year,$season,$crop,$target['crop_name'],$plant,$target['plant_ref'],$grams,now()]);
    }
    return $year;
}

function harvest_write(int $uid): never
{
    try {
        garden_tx(function () use ($uid,&$year) { $year=harvest_apply($uid); });
        flash('ok',L('تم تحديث سجل الحصاد.','Harvest records updated.'));
        redirect('/garden/harvest?year='.$year);
    } catch (DomainException $e) {
        garden_error($e->getMessage(),'harvest');
    }
}

function harvest_view(int $uid): void
{
    $edit=one('SELECT * FROM garden_harvests WHERE user_id=? AND id=?',[$uid,(int)qs('edit')]);
    [$totals,$plants]=harvest_targets($uid);
    $target='plant:'.(int)qs('plant');
    $year=(int)($edit['season_year']??qs('year',date('Y')));
    if ($year<1900 || $year>(int)date('Y')) $year=(int)date('Y');
    $years=array_column(all('SELECT DISTINCT season_year FROM garden_harvests WHERE user_id=? ORDER BY season_year DESC',[$uid]),'season_year');
    $seasons=harvest_seasons();
    $groups=[];
    foreach (all('SELECT * FROM garden_harvests WHERE user_id=? AND season_year=? ORDER BY crop,plant_ref,id',[$uid,$year]) as $r) {
        $groups[$r['season']][$r['crop']][]=$r;
    }
    echo view('harvest',compact('year','years','seasons','edit','target','totals','plants','groups'));
}
