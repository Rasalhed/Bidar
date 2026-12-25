<?php
declare(strict_types=1);

// The signed user_id in garden records is a storage key. Original records keep
// their positive member ID and all existing foreign references. Each additional
// garden uses the negative of a permanent, never reused garden_spaces ID.
// Never use that negative key for authentication, billing or community records.
function garden_owner_id(int $key): int
{
    if ($key>=0) return $key;
    return (int)val('SELECT owner_id FROM garden_spaces WHERE id=?',[-$key]);
}

function garden_owner_sql(string $column): string
{
    // Column names are internal constants, never request values.
    return "(CASE WHEN $column>0 THEN $column ELSE
        (SELECT gs.owner_id FROM garden_spaces gs WHERE gs.id=-($column)) END)";
}

// Includes the original storage key for account erasure, even after the
// member deleted that garden. No join on users during account deletion.
function garden_keys(int $owner): array
{
    if ($owner<=0) return [];
    $rows=all('SELECT id FROM garden_spaces WHERE owner_id=? ORDER BY id',[$owner]);
    return [$owner,...array_map(static fn($r)=>-(int)$r['id'],$rows)];
}

function garden_available(int $owner): array
{
    $keys=garden_keys($owner);
    if (count($keys)>1 && !val('SELECT 1 FROM garden_profiles WHERE user_id=?',[$owner])) array_shift($keys);
    return $keys;
}

// Changing garden invalidates the existing forms, including map AJAX requests
// and upload previews in other tabs. Each browser session can select independently.
function garden_activate(int $owner,int $key): void
{
    garden_require(in_array($key,garden_available($owner),true),L('الحديقة غير متاحة.','Garden unavailable.'));
    $prior=$_SESSION['garden_active']??null;
    if ($prior && $prior['owner']===$owner && $prior['key']===$key) return;
    foreach (['heal','ask'] as $form) {
        $previous=$prior && $prior['owner']===$owner ? $prior['key'] : $owner;
        if (isset($_SESSION['photo_drafts'][$form])) {
            $_SESSION['garden_photos'][$previous][$form]=$_SESSION['photo_drafts'][$form];
        }
        unset($_SESSION['photo_drafts'][$form]);
        if (isset($_SESSION['garden_photos'][$key][$form])) {
            $_SESSION['photo_drafts'][$form]=$_SESSION['garden_photos'][$key][$form];
            unset($_SESSION['garden_photos'][$key][$form]);
        }
    }
    $_SESSION['garden_active']=compact('owner','key');
    unset($_SESSION['csrf'],$_SESSION['garden_delete']);
}

function garden_current(int $owner): int
{
    if ($owner<=0) return 0;
    $current=$_SESSION['garden_active']??null;
    $keys=garden_available($owner);
    if ($current && $current['owner']===$owner) {
        if (in_array($current['key'],$keys,true)) return $current['key'];
        garden_activate($owner,$keys[0]);
    } elseif ((int)($_SESSION['uid']??0)===$owner) {
        $_SESSION['garden_active']=['owner'=>$owner,'key'=>$keys[0]];
    }
    return $keys[0];
}

// Resolve labels in bulk. Do not infer any garden's address from the
// account, and do not read unrelated options (maps, irrigation proposals).
function garden_location_labels(array $keys,array $profiles): array
{
    $marks=implode(',',array_fill(0,count($keys),'?'));
    $grids=array_column(all("SELECT user_id,grid_key FROM garden_sites WHERE user_id IN ($marks)",$keys),'grid_key','user_id');
    try {
        $choices=array_column(all("SELECT user_id,content FROM garden_map_options
            WHERE option_name='place' AND user_id IN ($marks)",$keys),'content','user_id');
    } catch (PDOException $e) {
        if (!chat_missing_table($e)) throw $e;
        $choices=[];
    }
    $labels=[];
    foreach ($keys as $key) {
        $choice=isset($choices[$key])?json_decode($choices[$key],true,12,JSON_THROW_ON_ERROR):[];
        $place=garden_resolve_place($choice,$grids[$key]??'');
        $labels[$key]=$place['saved']?$place['label']:trim((string)($profiles[$key]['location']??''));
    }
    return $labels;
}

// Only return to a safe, garden-neutral route. Strip plant IDs, chat
// threads, pending reviews, search parameters and task edit IDs.
function garden_destinations(): array
{
    return ['home'=>'/garden','today'=>'/','care'=>'/care','heal'=>'/heal','crops'=>'/my-crops',
        'plants'=>'/garden/plants','tasks'=>'/garden/tasks','profile'=>'/garden/profile',
        'chat'=>'/garden/chat','import'=>'/garden/import','plan'=>'/garden/plan',
        'layout'=>'/garden/layout','forecast'=>'/garden/forecast','zones'=>'/garden/zones',
        'lab'=>'/garden/lab','watering'=>'/garden/watering','pruning'=>'/garden/pruning',
        'nutrition'=>'/garden/nutrition'];
}

function garden_switcher(int $key): string
{
    $owner=garden_owner_id($key);
    if (!$owner) return '';
    $keys=garden_available($owner);
    $profiles=array_column(all('SELECT user_id,name,location FROM garden_profiles WHERE user_id IN ('
        .implode(',',array_fill(0,count($keys),'?')).')',$keys),null,'user_id');
    $profile=$profiles[$key]??null;
    $name=$profile['name']??L('حديقتي','My garden');
    $labels=garden_location_labels($keys,$profiles);
    $place=$labels[$key]??'';
    $back=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
    $destination=array_search($back,array_map('url',garden_destinations()),true) ?: 'home';
    return view('garden_switcher',compact('keys','key','profiles','profile','name','place','labels','destination'));
}

function h_garden_switch(): void
{
    header('Cache-Control: private, no-store');
    $owner=(int)require_login()['id'];
    if (!is_post()) { redirect('/garden'); }
    csrf_check();
    try {
        $id=garden_integer('garden_id',0);
        garden_activate($owner,$id===0?$owner:-$id);
    } catch (DomainException $e) {
        http_response_code(403);
        page(t('err_title'),'<p>'.e(t('err_403')).'</p>',['noindex'=>true]);
        return;
    }
    redirect(garden_destinations()[post('back')]??'/garden');
}

// Profile text is private. A named place can be saved without sharing a
// forecast grid. Only a member's explicit weather setting creates garden_sites.
function garden_profile_save(int $key,bool $basic=false,bool $create=false): int
{
    $name=garden_value('name',120);
    garden_require($name!=='',L('أدخل اسم الحديقة.','Enter a garden name.'));
    $connect=post('consent')==='1';
    $choice=isset($_POST['place_mode']) || $create || $basic ? garden_place_input($connect) : null;
    $notes=garden_value('location',160);
    // The old profile form used one free-text location field.
    garden_require($choice!==null || $notes!=='' || garden_place($key)['saved'],
        L('حدّد موقع الحديقة.','Choose a garden location.'));
    // The directory is authoritative for automatic heights. Persist only
    // explicit values so a future location change cannot leave a stale height.
    $elevation=$choice && post('elevation_auto')==='1' ? '' : garden_value('elevation',40);
    $owner=garden_owner_id($key);
    garden_require($owner>0);
    scene_storage();
    garden_tx(function() use (&$key,$owner,$create,$basic,$choice,$name,$elevation,$connect,$notes) {
        chat_lock_map($key);
        if ($create) {
            $existing=val('SELECT 1 FROM garden_profiles WHERE user_id=?',[$owner]);
            if (!$existing && count(garden_keys($owner))===1) {
                $key=$owner;
            } else {
                $key=-ins('INSERT INTO garden_spaces (owner_id,created_at) VALUES (?,?)',[$owner,now()]);
            }
        }
        $old=one('SELECT * FROM garden_profiles WHERE user_id=?',[$key]);
        if ($choice) garden_store_place($key,$choice,$connect);
        $values=[$name,$basic?($old['location']??''):$notes,$elevation];
        foreach (['water_source'=>120,'soil'=>2000,'irrigation'=>2000,'visit_schedule'=>120] as $field=>$max) {
            $values[]=$basic?($old[$field]??''):garden_value($field,$max);
        }
        $values[]=now();
        $values[]=$key;
        if ($old) {
            q('UPDATE garden_profiles SET name=?,location=?,elevation=?,water_source=?,soil=?,irrigation=?,visit_schedule=?,updated_at=? WHERE user_id=?',$values);
        } else {
            q('INSERT INTO garden_profiles (name,location,elevation,water_source,soil,irrigation,visit_schedule,updated_at,user_id) VALUES (?,?,?,?,?,?,?,?,?)',$values);
        }
    });
    if ($create) garden_activate($owner,$key);
    if ($choice && $connect) garden_refresh_due($key);
    return $key;
}

function h_garden_new(): void
{
    header('Cache-Control: private, no-store');
    $owner=(int)require_login()['id'];
    $current=garden_current($owner);
    $first=$current===$owner && !val('SELECT 1 FROM garden_profiles WHERE user_id=?',[$owner]);
    $title=$first?L('إعداد حديقتي','Set up my garden'):L('إضافة حديقة','Add garden');
    $error='';
    if (is_post()) {
        csrf_check();
        try {
            garden_profile_save($current,true,true);
            flash('ok',L('حُفظت الحديقة.','Garden saved.'));
            redirect('/garden');
        } catch (DomainException $e) { $error=$e->getMessage(); }
    }
    $place=$first ? garden_place($owner) : ['mode'=>'town','wilayat'=>'','town'=>'','setting'=>'','saved'=>false,'connected'=>false];
    $profile=[];
    if ($error) {
        $profile=['name'=>post('name'),'elevation'=>post('elevation_auto')==='1'?'':post('elevation')];
        if (post('place_mode')==='manual') {
            $place=['mode'=>'manual','grid'=>garden_value('lat',25).','.garden_value('lon',25),
                'custom'=>garden_value('custom',80),'town'=>'','wilayat'=>''];
        } else {
            $place=oman_place(post('wilayat'),post('town'))??oman_place(post('wilayat'))??['mode'=>'town','wilayat'=>'','town'=>''];
        }
        $place['setting']=post('setting');
        $place['connected']=post('consent')==='1';
    }
    page($title,view('garden_new',compact('first','title','error','place','profile')),['noindex'=>true,'back'=>'/garden']);
}
