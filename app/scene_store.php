<?php
declare(strict_types=1);

// Drawing coordinates are independent of physical measurements and of controller settings.
function scene_kind_shape(string $kind): string
{
    return match ($kind) {
        'path','wall','fence','pipe'=>'line',
        'bed','seasonal','building','terrace','pond'=>'area',
        'gate','steps','tank','pump','source','valve','sensor','dripper','sprinkler','filter','controller','junction','marker'=>'point',
        default=>'',
    };
}

function scene_points(string $kind, array $points): array
{
    $shape = scene_kind_shape($kind);
    $min = ['point'=>1,'line'=>2,'area'=>3][$shape] ?? 0;
    $error = L('تحقّق من نقاط الرسم وحدود المخطط.', 'Check the number and position of the points on the map.');
    garden_require($min && array_is_list($points) && count($points)>=$min
        && count($points)<=($shape==='point'?1:128),$error);
    foreach ($points as $i=>$p) {
        garden_require(is_array($p) && array_is_list($p) && count($p)===2,$error);
        foreach ([1200,900] as $axis=>$max) {
            $n = $p[$axis];
            garden_require((is_int($n) || is_float($n)) && is_finite($n) && $n>=0 && $n<=$max,$error);
        }
        garden_require(!$i || $p!=$points[$i-1], $error);
    }
    if ($shape==='area') {
        if ($points[0]==end($points)) array_pop($points);
        $previous = end($points);
        $area = 0;
        foreach ($points as $p) {
            $area += $previous[0]*$p[1] - $previous[1]*$p[0];
            $previous = $p;
        }
        garden_require(abs($area)>0.000001, L('ارسم مساحة مغلقة لا تقع نقاطها على خط واحد.', 'Draw an area with at least three points off a single line.'));
    }
    return $points;
}

function scene_storage(): void
{
    // Create the existing private options table before beginning the map transaction.
    $tail = db_driver()==='mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    db()->exec("CREATE TABLE IF NOT EXISTS garden_map_options (
        user_id INT NOT NULL, option_name VARCHAR(24) NOT NULL, content MEDIUMTEXT NOT NULL,
        PRIMARY KEY (user_id,option_name)
    )$tail");
}

// Assistant landmarks predate free-form drawings. Their only recorded geometry is one
// cell, so use that footprint until the owner traces the item's actual outline.
function scene_landmark(array $mark, array $slots): array
{
    $cell = chat_cell((int)$mark['x'],(int)$mark['y']);
    $s = $slots[$cell] ?? [];
    $x = $s['x'] ?? ($mark['x']-.5)*100;
    $y = $s['y'] ?? ($mark['y']-.5)*112.5;
    $w = ($s['w'] ?? 100)*.45;
    $h = ($s['h'] ?? 112.5)*.45;
    $left = max(0,$x-$w);
    $right = min(1200,$x+$w);
    $kind = ['water'=>'source','outlet'=>'dripper','irrigation'=>'junction'][$mark['kind']] ?? $mark['kind'];
    if (!scene_kind_shape($kind)) $kind = 'marker';
    $points = match (scene_kind_shape($kind)) {
        'line'=>[[$left,$y],[$right,$y]],
        'area'=>scene_import_rectangle($left,max(0,$y-$h),$right,min(900,$y+$h)),
        default=>[[$x,$y]],
    };
    return compact('cell','kind','points') + ['id'=>'src:mark:'.$mark['id'],'name'=>$mark['label'],'ref'=>$cell,
        'approximate'=>true,'notes'=>'','width'=>12,'length_m'=>null,'width_m'=>null,'level_m'=>null];
}

// The immutable import is the base. Keep only manual differences, so a new import
// can update an untouched name, route or measurement independently of other edits.
function scene_base(array $source, array $marks): array
{
    $base = scene_import($source);
    foreach ($marks as $mark) $base['features'][] = scene_landmark($mark,$base['slots']);
    return $base;
}

function scene_data(int $uid, ?array $source=null): array
{
    [$base,$edits] = scene_snapshot($uid,$source);
    $features = $removed = [];
    foreach ($base['features'] as $feature) {
        $id = $feature['id'];
        if (isset($edits['hidden'][$id])) {
            $removed[] = $feature;
            continue;
        }
        if (isset($edits['changes'][$id])) {
            $feature = $edits['changes'][$id] + ['edited'=>true] + $feature;
            if (isset($edits['changes'][$id]['points'])) unset($feature['approximate']);
        }
        $features[] = $feature;
    }
    foreach ($edits['manual'] ?? [] as $feature) $features[] = $feature;
    return ['features'=>$features,'removed'=>$removed,'moves'=>$edits['moves'] ?? []] + $base;
}

function scene_snapshot(int $uid, ?array $source=null): array
{
    $source ??= farm_saved_layout($uid);
    $marks = garden_landmarks($uid);
    $edits = garden_map_option($uid,'scene');
    $base = scene_base($source,$marks);
    $base['version'] = hash('sha256',garden_json([$uid,$source,$marks,$edits['stamp'] ?? '']));
    return [$base,$edits];
}

function scene_change(int $uid, string $expectedVersion): array
{
    garden_require((bool)val('SELECT 1 FROM users WHERE id=? AND banned=0',[garden_owner_id($uid)]));
    [$base,$edits] = scene_snapshot($uid);
    garden_require(hash_equals($base['version'],$expectedVersion),
        L('تغيّر المخطط. حدّث الصفحة قبل الحفظ.', 'The map changed. Refresh to review the latest layout before saving.'));
    return [$base,$edits];
}

// All callers hold the owner map lock inside the same transaction as the read.
function scene_store(int $uid, array $edits): void
{
    $edits['stamp'] = bin2hex(random_bytes(16));
    $json = garden_json($edits);
    garden_require(strlen($json)<=1048576 && count($edits['manual'] ?? [])<=1000,
        L('بلغ المخطط الحد الأقصى. اختصر الملاحظات أو بسّط الأشكال.', 'The layout is full. Shorten notes or simplify shapes.'));
    q("DELETE FROM garden_map_options WHERE user_id=? AND option_name='scene'",[$uid]);
    q("INSERT INTO garden_map_options (user_id,option_name,content) VALUES (?,'scene',?)",[$uid,$json]);
}

// Run in the import transaction. Retire overrides for objects no longer present,
// including moved slots that would otherwise apply to a different plant reference.
function scene_reconcile(int $uid, array $source): void
{
    $edits = garden_map_option($uid,'scene');
    if (!$edits) return;
    $base = scene_base($source,garden_landmarks($uid));
    $features = array_column($base['features'],null,'id');
    foreach (['changes','hidden'] as $key) $edits[$key] = array_intersect_key($edits[$key] ?? [],$features);
    foreach ($edits['origins'] ?? [] as $cell=>$ref) {
        if (($base['slots'][$cell]['ref'] ?? null)!==$ref) unset($edits['origins'][$cell],$edits['moves'][$cell]);
    }
    scene_store($uid,$edits);
}

// Shared with plant placement. The caller has already created the option table
// and locked the owner, so the location and inventory commit or roll back together.
function scene_set_move(int $uid, string $cell, ?array $point, string $expectedVersion): void
{
    garden_require(db()->inTransaction() && preg_match('/\A[A-Z][1-9][0-9]?\z/',$cell)===1);
    [$base,$edits] = scene_change($uid,$expectedVersion);
    $slot = $base['slots'][$cell] ?? null;
    garden_require($slot || isset($edits['moves'][$cell]) ||
        val('SELECT 1 FROM garden_map WHERE user_id=? AND x=? AND y=?',[$uid,ord($cell[0])-64,(int)substr($cell,1)]),
        L('اختر موقعاً تابعاً لحديقتك.', 'Choose a position on your own map.'));
    unset($edits['origins'][$cell],$edits['moves'][$cell]);
    if ($point!==null) {
        $edits['moves'][$cell] = scene_points('marker',[$point])[0];
        if ($slot) $edits['origins'][$cell] = $slot['ref'];
    }
    scene_store($uid,$edits);
}

function scene_item(array $old): array
{
    $kind = water_text('kind',24);
    $name = water_text('name',120);
    garden_require(scene_kind_shape($kind)!=='' && $name!=='',
        L('اختر نوع المعلم وأدخل اسمه.', 'Choose a feature type and enter its name.'));
    $raw = json_decode(water_text('points',16384),false,4);
    garden_require(is_array($raw));
    // A feature without coordinates may still be renamed before positioning it.
    $points = $raw===[] && ($old['points'] ?? null)===[] && $kind===$old['kind'] ? [] : scene_points($kind,$raw);
    $width = water_text('width',24);
    $width = $width==='' ? ($old['width'] ?? 12) : garden_number($width,1,120);
    $notes = isset($_POST['notes']) ? water_text('notes',2000) : ($old['notes'] ?? '');
    $item = compact('kind','name','points','width','notes');
    foreach (['level_m','length_m','width_m'] as $field) {
        if (!isset($_POST[$field])) {
            $item[$field] = $old[$field] ?? null;
            continue;
        }
        $v = water_text($field,32);
        $item[$field] = $v==='' ? null : ($field==='level_m' ? garden_number($v,-12000,12000) : garden_number($v,0.000001,1000000));
    }
    return $item;
}

function scene_write(int $uid): void
{
    $action = post('act');
    garden_require(in_array($action,['scene_save','scene_remove','scene_restore','scene_move'],true));
    scene_storage();
    garden_tx(function() use ($uid,$action) {
        chat_lock_map($uid);
        $version = water_text('scene_version',64);
        if ($action==='scene_move') {
            garden_require(isset($_POST['x'],$_POST['y']));
            $x = water_text('x',24);
            $y = water_text('y',24);
            $point = $x==='' && $y==='' ? null : [garden_number($x,0,1200),garden_number($y,0,900)];
            scene_set_move($uid,water_text('cell',3),$point,$version);
            return;
        }
        [$base,$edits] = scene_change($uid,$version);
        $id = water_text('id',100);
        $original = array_column($base['features'],null,'id')[$id] ?? null;
        $manual = $edits['manual'][$id] ?? null;
        $error = L('هذا المعلم غير متاح. حدّث المخطط.', 'Feature unavailable. Refresh your map.');
        if ($action==='scene_restore') {
            garden_require($original && (isset($edits['hidden'][$id]) || isset($edits['changes'][$id])),$error);
            unset($edits['hidden'][$id],$edits['changes'][$id]);
        } elseif ($action==='scene_remove') {
            garden_require(($manual || $original) && !isset($edits['hidden'][$id]),$error);
            if ($manual) unset($edits['manual'][$id]);
            else {
                $edits['hidden'][$id] = true;
                unset($edits['changes'][$id]);
            }
        } else {
            garden_require($id==='' || (($manual || $original) && !isset($edits['hidden'][$id])),$error);
            $item = scene_item($manual ?? (($edits['changes'][$id] ?? []) + ($original ?? [])));
            if ($original) {
                $changes = [];
                foreach ($item as $field=>$value) {
                    $from = $original[$field] ?? null;
                    // Compare the wire format so integral coordinates survive a JSON round trip.
                    if (garden_json([$value])===garden_json([$from])) continue;
                    $changes[$field] = $value;
                }
                // Kind and geometry must stay compatible if a later export changes the shape.
                if (isset($changes['points']) || isset($changes['kind'])) {
                    $changes += ['points'=>$item['points'],'kind'=>$item['kind']];
                }
                if ($changes) $edits['changes'][$id] = $changes;
                else unset($edits['changes'][$id]);
            } else {
                if ($id==='') $id = 'user:'.bin2hex(random_bytes(12));
                $edits['manual'][$id] = ['id'=>$id,'ref'=>''] + $item;
            }
        }
        scene_store($uid,$edits);
    });
}
