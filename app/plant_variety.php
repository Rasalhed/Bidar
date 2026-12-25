<?php
declare(strict_types=1);

require_once __DIR__.'/varieties.php';

// The selected slug is private inventory data. Resolve its label and guidance
// from the current catalogue in the reader's language, never from posted text.
function plant_variety(array $p): ?array
{
    if (empty($p['variety'])) return null;
    return crop_varieties($p['crop']??'')[$p['variety']]??null;
}

function variety_input(string $crop): ?string
{
    if (!array_key_exists('variety',$_POST)) return null;
    garden_require(is_string($_POST['variety']));
    $key=post('variety');
    garden_require($key==='' || isset(crop_varieties($crop)[$key]),
        L('اختر صنفاً للمحصول المحدد.','Choose a variety of the selected crop.'));
    return $key;
}

// Call inside the plant write transaction. An older client omitting the
// field should retain a compatible selection when moving a plant.
function save_plant_variety(int $uid,int $id,string $crop,?string $key): void
{
    if ($key===null) {
        $existing=val('SELECT variety FROM garden_varieties WHERE user_id=? AND plant_id=?',[$uid,$id]);
        if (!$existing || isset(crop_varieties($crop)[$existing])) return;
    }
    if ($key!==null && $key!=='') garden_require(isset(crop_varieties($crop)[$key]));
    q('DELETE FROM garden_varieties WHERE user_id=? AND plant_id=?',[$uid,$id]);
    if ($key===null || $key==='') return;
    $written=q('INSERT INTO garden_varieties (plant_id,user_id,variety,updated_at)
        SELECT id,user_id,?,? FROM garden_plants WHERE id=? AND user_id=? AND crop=?',[$key,now(),$id,$uid,$crop]);
    garden_require($written->rowCount()===1);
}

function variety_tip(array $plant): string
{
    $v=plant_variety($plant);
    if (!$v) return '';
    return '<aside class="variety-tip"><strong>'.e($v['name']).'</strong><p>'.e($v['advice']).'</p>'
        .'<a class="link" href="'.e($v['source']).'" target="_blank" rel="noopener noreferrer">'.e(L('المصدر','Source')).' ↗</a></aside>';
}

function variety_picker(string $crop='',string $selected='',bool $guide=false): string
{
    $types=$guide ? [$crop] : array_keys(variety_catalogue());
    if ($guide && !crop_varieties($crop)) return '';
    return view('variety_picker',compact('crop','selected','types','guide'));
}
