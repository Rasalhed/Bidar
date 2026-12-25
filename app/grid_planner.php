<?php
declare(strict_types=1);
require_once __DIR__.'/scene_import.php';
require_once __DIR__.'/scene_store.php';

/** Private drawing data. Only expose a pairing flag, never controller credentials or sensor settings. */
function grid_planner_data(int $uid): array
{
    $plants = [];
    foreach (all('SELECT p.id,p.plant_ref,p.crop,p.name_ar,p.name_en,p.name_bn,p.age,p.age_band,p.qty,p.irrigation_group,
                      m.x,m.y,m.zone_id,v.variety FROM garden_plants p
                      LEFT JOIN garden_varieties v ON v.plant_id=p.id AND v.user_id=p.user_id LEFT JOIN garden_map m
                      ON m.plant_id=p.id AND m.user_id=p.user_id WHERE p.user_id=? ORDER BY p.plant_ref,p.id', [$uid]) as $p) {
        $plants[] = [
            'id'=>(int)$p['id'], 'ref'=>$p['plant_ref'], 'type'=>farm_crop_slug($p), 'label'=>garden_label($p,'name'),
            'variety'=>$p['variety']??'', 'needs'=>farm_group_info($p),
            'name'=>$p[plant_name_field()], 'age'=>$p['age'], 'band'=>ages()[$p['age_band']] ?? '',
            'qty'=>(int)$p['qty'], 'zone_id'=>(int)$p['zone_id'],
            'cell'=>$p['x'] ? chat_cell((int)$p['x'],(int)$p['y']) : '',
        ];
    }
    $marks = [];
    foreach (garden_landmarks($uid) as $m) {
        $marks[chat_cell((int)$m['x'],(int)$m['y'])] = ['id'=>(int)$m['id'], 'label'=>$m['label']];
    }
    $zones = all('SELECT id,name,(secret_hash IS NOT NULL) AS paired FROM garden_zones WHERE user_id=? ORDER BY name', [$uid]);
    $water = water_plan($uid);
    $scene = scene_data($uid);
    // A table-only import or a forgotten source may leave extended addresses
    // without a drawing. Give those a usable location even without a plan.
    $table = array_filter($plants,static fn($p)=>$p['cell'] && !isset($scene['slots'][$p['cell']])
        && !isset($scene['moves'][$p['cell']]) && !preg_match('/^[A-L][1-8]$/D',$p['cell']));
    if ($table) $scene['slots'] = scene_import_table($table,$scene['slots']);
    $compass = garden_map_option($uid,'compass');
    if ($compass) $scene['north'] = $compass['north'];
    return compact('plants','marks','zones','water','scene') + garden_orientation($uid);
}

// Entry point is garden_write, after checking the signed-in owner and CSRF token.
function grid_planner_save(int $uid): never
{
    $ajax = ($_SERVER['HTTP_X_BIDAR'] ?? '') === 'planner';
    $error = '';
    try {
        if (in_array(post('act'),['grid_plant','grid_unmap'],true)) grid_plant_write($uid);
        elseif (str_starts_with(post('act'),'scene_')) scene_write($uid);
        else water_write($uid);
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        if (!in_array((string)$e->getCode(), ['23000','23505'],true)) throw $e;
        $error = L('تغيّرت الخريطة. حدّث الصفحة وراجع المواقع.', 'Map changed. Refresh and review the positions.');
    }
    if (!$ajax) {
        if ($error !== '') garden_error($error,'layout');
        garden_saved('layout');
    }
    header('Content-Type: application/json; charset=utf-8');
    if ($error !== '') {
        http_response_code(422);
        echo garden_json(['error'=>$error]);
    } else {
        $data = ['plan'=>grid_planner_data($uid)];
        if (post('act') === 'grid_plant') {
            $plants = plants_of($uid);
            $records = farm_saved_layout($uid) ?: farm_rows_from_ids($plants);
            if ($records) $data['physical'] = view('farm_physical',compact('records','plants') + ['preview'=>false]);
        }
        echo garden_json($data);
    }
    exit;
}
