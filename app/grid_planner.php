<?php
declare(strict_types=1);

/** Private drawing data. Only expose a pairing flag, never controller credentials or sensor settings. */
function grid_planner_data(int $uid): array
{
    $plants = [];
    foreach (all('SELECT p.id,p.plant_ref,p.crop,p.name_ar,p.name_en,p.name_bn,p.age,p.age_band,p.qty,
                      m.x,m.y,m.zone_id FROM garden_plants p LEFT JOIN garden_map m
                      ON m.plant_id=p.id AND m.user_id=p.user_id WHERE p.user_id=? ORDER BY p.plant_ref,p.id', [$uid]) as $p) {
        $plants[] = [
            'id'=>(int)$p['id'], 'ref'=>$p['plant_ref'], 'type'=>$p['crop'], 'label'=>garden_label($p,'name'),
            'name'=>$p['name_'.lang()], 'age'=>$p['age'], 'band'=>ages()[$p['age_band']] ?? '',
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
    return compact('plants','marks','zones','water');
}

// Entry point is garden_write, after checking the signed-in owner and CSRF token.
function grid_planner_save(int $uid): never
{
    $ajax = ($_SERVER['HTTP_X_BIDAR'] ?? '') === 'planner';
    $error = '';
    try {
        if (in_array(post('act'),['grid_plant','grid_unmap'],true)) grid_plant_write($uid);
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
        if (post('act') === 'grid_plant' && ($records = farm_saved_layout($uid))) {
            $data['physical'] = view('farm_physical',['records'=>$records, 'plants'=>plants_of($uid), 'preview'=>false]);
        }
        echo garden_json($data);
    }
    exit;
}
