<?php
declare(strict_types=1);

// Account locations are suggestions. The weather site belongs to the garden,
// which may be in a different wilayat. No browser geolocation is required.
function oman_areas(): array
{
    return [
        'coast'=>L('الساحل','Coast'), 'interior'=>L('الداخل','Inland'),
        'highlands'=>L('المرتفعات','Highlands'), 'foothills'=>L('السفوح','Foothills'),
        'desert'=>L('الصحراء','Desert'), 'island'=>L('الجزر','Island'),
        'dhofar'=>L('منطقة خريف ظفار','Dhofar khareef region'),
    ];
}

function oman_index_path(): string
{
    $public = defined('PUBLIC_DIR') ? PUBLIC_DIR : ROOT_DIR.(is_dir(ROOT_DIR.'/public')?'/public':'/public_html');
    return $public.'/assets/oman-towns.json';
}

function oman_index(): array
{
    static $places = null;
    return $places ??= json_decode(file_get_contents(oman_index_path()), true, 4, JSON_THROW_ON_ERROR);
}

function oman_place(string $wilayat, string $town=''): ?array
{
    $w = oman_wilayats()[$wilayat] ?? null;
    if (!$w) return null;
    if ($town==='') $p = $w;
    elseif (isset(oman_towns()[$town])) {
        $p = oman_towns()[$town];
        if ($p['wilayat']!==$wilayat) return null;
    } else {
        if (!preg_match('/\Ag[0-9]{1,12}\z/',$town)) return null;
        $record = oman_index()[$town] ?? null;
        if (!$record || $record[0]!==$wilayat) return null;
        [, $en,$ar,$lat,$lon,$area] = $record;
        $p = compact('en','ar','lat','lon','area');
    }
    $name = L($p['ar'] ?: $p['en'], $p['en']);
    $label = $town==='' ? $name : $name.' · '.L($w['ar'], $w['en']);
    $grid = sprintf('%.2F,%.2F',$p['lat'],$p['lon']);
    $row = $record ?? oman_index()[$town!=='' ? $town : 'w_'.$wilayat] ?? null;
    // Preserve sea level (0) and negative DEM values. Do not guess if the
    // directory is stale or the named place has moved to another grid.
    $estimate = is_int($row[7] ?? null) && $row[0]===$wilayat && sprintf('%.2F,%.2F',$row[3],$row[4])===$grid
        ? $row[7] : null;
    return compact('wilayat','town','name','label','grid') + ['area'=>$p['area'],'setting'=>'','mode'=>'town','elevation_m'=>$estimate];
}

function account_place(int $uid): ?array
{
    $wilayat = (string)val('SELECT wilayat FROM users WHERE id=?',[$uid]);
    return oman_place($wilayat,pref($uid,'town')) ?? oman_place($wilayat);
}

function garden_place(int $uid): array
{
    $saved = garden_map_option($uid,'place');
    $grid = (string)val('SELECT grid_key FROM garden_sites WHERE user_id=?',[$uid]);
    return garden_resolve_place($saved,$grid,$uid);
}

function garden_resolve_place(array $saved,string $grid,int $uid=0): array
{
    $place = $saved ? oman_place($saved['wilayat'] ?? '',$saved['town'] ?? '') : null;
    $setting = $saved['setting'] ?? '';
    // Legacy manually connected gardens must never be silently moved to the
    // account town. The grid remains authoritative if a directory entry moves.
    if ($grid!=='' && (!$place || $grid!==$place['grid'] || ($saved['mode']??'')==='manual')) {
        $name = ($saved['custom'] ?? '') ?: L('موقع مخصّص','Custom location');
        $place = ['name'=>$name,'label'=>$name,'grid'=>$grid,'area'=>'','mode'=>'manual',
            'custom'=>$saved['custom']??'','wilayat'=>'','town'=>''];
    }
    $place ??= ($uid>0 ? account_place($uid) : null) ?? ['wilayat'=>'','town'=>'','grid'=>'','name'=>'','label'=>'','area'=>'','mode'=>'town'];
    if (isset(oman_areas()[$setting])) $place['area']=$setting;
    return ['connected'=>$grid!=='','setting'=>$setting,'saved'=>(bool)$saved || $grid!==''] + $place;
}

// Coordinates are derived from the server's directory. Only an explicit
// manual choice accepts coordinates, rounded before storage or provider use.
function garden_place_input(bool $connect): array
{
    $wilayat = post('wilayat');
    $town = post('town');
    $setting = post('setting');
    garden_require($setting==='' || isset(oman_areas()[$setting]));
    $mode = post('place_mode',isset($_POST['lat']) && !isset($_POST['wilayat'])?'manual':'town');
    if ($mode==='manual') {
        garden_require($connect, L('يحتاج ربط الإحداثيات إلى موافقتك على الطقس.', 'Enable weather to save a coordinate location.'));
        $lat = garden_number(post('lat'),16.55,26.55);
        $lon = garden_number(post('lon'),51.8,60.05);
        $grid = sprintf('%.2F,%.2F',$lat,$lon);
        $custom = water_text('custom',80);
        return compact('mode','setting','grid','custom') + ['wilayat'=>'','town'=>''];
    }
    garden_require($mode==='town');
    $p = oman_place($wilayat,$town);
    garden_require((bool)$p,L('اختر ولاية وبلدة متطابقتين من القائمة.', 'Select a wilayat and a matching town from the list.'));
    return compact('mode','wilayat','town','setting') + ['grid'=>$p['grid']];
}

// Called after scene_storage(), inside the same transaction as any profile
// updates. garden_map_options is already removed by full garden deletion.
function garden_store_place(int $uid,array $choice,bool $connect): void
{
    chat_lock_map($uid);
    $grid = $choice['grid'];
    unset($choice['grid']);
    q("DELETE FROM garden_map_options WHERE user_id=? AND option_name='place'",[$uid]);
    q("INSERT INTO garden_map_options (user_id,option_name,content) VALUES (?,'place',?)",[$uid,garden_json($choice)]);
    q('DELETE FROM garden_sites WHERE user_id=?',[$uid]);
    if ($connect) q('INSERT INTO garden_sites (user_id,grid_key,enabled_at) VALUES (?,?,?)',[$uid,$grid,now()]);
}

// A blank profile value follows the saved place. Manual and imported values
// take priority. An account suggestion is never a confirmed garden location.
function garden_elevation(array $place, ?string $override): int|string|null
{
    if (trim((string)$override)!=='') return $override;
    return !empty($place['saved']) && $place['mode']==='town' ? ($place['elevation_m'] ?? null) : null;
}

function garden_location_fields(int $uid,bool $required,bool $mustLocate=false,?array $editProfile=null): string
{
    $place=garden_place($uid);
    return view('location_picker',['place'=>$place,'garden'=>true,'required'=>$required,'mustLocate'=>$mustLocate,'editProfile'=>$editProfile]);
}

function garden_local_card(int $uid,string $size='brief',?array &$summary=null): string
{
    $place = garden_place($uid);
    $summary = [];
    if (!$place['connected'] && $size==='compact') return '';
    if ($place['connected']) garden_refresh_due($uid);
    $f = garden_forecast($uid);
    $summary = weather_summary($f);
    $observation=oman_observation($uid,$place);
    return view('local_weather',compact('place','f','size','summary','observation'));
}
