<?php
declare(strict_types=1);

/** Only the inline fields can change here. The inventory owns translations, tasks and reference changes. */
function grid_plant_fields(array $plant): array
{
    $locale = plant_name_field();
    $values = [];
    foreach (['name'=>120, 'plant_ref'=>60, 'age'=>40, 'crop'=>30, 'irrigation_group'=>120] as $key=>$limit) {
        $column = $key === 'name' ? $locale : $key;
        if (!array_key_exists($key, $_POST)) {
            $values[$column] = $plant[$column] ?? '';
            continue;
        }
        $text = $_POST[$key];
        garden_require(is_string($text) && mb_check_encoding($text, 'UTF-8')
            && mb_strlen($text) <= $limit && !preg_match('/[\x00-\x1f\x7f]/', $text),
            L('راجع طول وصيغة بيانات النبتة.', 'Check the length and format of the plant details.'));
        $values[$column] = trim($text);
    }
    garden_require(!$plant || $values['plant_ref'] === '' || $values['plant_ref'] === $plant['plant_ref'],
        L('غيّر رمز النبتة من سجل النباتات.', 'Change a plant ID in the inventory.'));
    garden_require($values['crop'] === '' || isset(crops()[$values['crop']]),
        L('اختر نوعاً من القائمة.', 'Choose a plant type from the list.'));
    if ($values['crop'] === 'other' && ($plant['crop'] ?? '') !== 'other') $values['crop'] = '';
    $names = $values + $plant;
    garden_require($values['crop'] !== '' || ($names['name_en'] ?? '') !== ''
        || ($names['name_ar'] ?? '') !== '' || ($names['name_bn'] ?? '') !== '',
        L('اختر نوع النبتة أو أدخل اسمها.', 'Choose a plant type or enter its name.'));
    return $values;
}

function grid_plant_write(int $uid): void
{
    $id = garden_integer('plant_id', 0);
    $remove = post('act') === 'grid_unmap';
    garden_require($remove ? $id > 0 : post('act') === 'grid_plant');
    $from = $_POST['from_cell'] ?? null;
    $cell = post('cell');
    $version = post('scene_version');
    $point = null;
    if (!$remove && (isset($_POST['x']) || isset($_POST['y']))) {
        garden_require($version!=='' && is_numeric(post('x')) && is_numeric(post('y')));
        $point = scene_points('marker',[[(float)post('x'),(float)post('y')]])[0];
        scene_storage();
    }
    $spatial = $version!=='' && preg_match('/^[A-Z][1-9][0-9]?$/D',$cell) && ($point || $from===$cell);
    garden_require($remove || $spatial || preg_match('/^[A-L][1-8]$/D', $cell),
        L('اختر موقعاً على المخطط.', 'Choose a position on the plan.'));

    garden_tx(function () use ($uid, $id, $remove, $from, $cell, $point, $version) {
        chat_lock_map($uid);
        if ($version!=='' && !$point) scene_change($uid,$version);
        $lock = db_driver() === 'mysql' ? ' FOR UPDATE' : '';
        $plant = $id ? one("SELECT * FROM garden_plants WHERE user_id=? AND id=?$lock", [$uid,$id]) : [];
        garden_require($plant !== null, L('النبتة غير متاحة.', 'This plant is unavailable.'));
        $map = $id ? one("SELECT x,y,zone_id FROM garden_map WHERE user_id=? AND plant_id=?$lock", [$uid,$id]) : null;
        // An empty source means the inventory item must still be unplaced.
        $expected = $map ? chat_cell((int)$map['x'], (int)$map['y']) : '';
        garden_require($from === $expected && (!$remove || $map),
            L('تغيّر موقع النبتة. حدّث الخريطة أولاً.', 'The plant position changed. Refresh the map first.'));
        if ($remove) {
            q('DELETE FROM garden_map WHERE user_id=? AND plant_id=?', [$uid,$id]);
            return;
        }

        $x = ord($cell[0])-64;
        $y = (int)substr($cell,1);
        $zone = array_key_exists('zone_id', $_POST) ? garden_integer('zone_id', 0) : (int)($map['zone_id'] ?? 0);
        if ($zone) garden_require((bool)val("SELECT id FROM garden_zones WHERE user_id=? AND id=?$lock", [$uid,$zone]),
            L('اختر منطقة ري من حديقتك.', 'Choose an irrigation zone in your garden.'));
        garden_require(!val('SELECT 1 FROM garden_map WHERE user_id=? AND x=? AND y=? AND plant_id<>?', [$uid,$x,$y,$id]),
            L('توجد نبتة أخرى في هذه الخانة.', 'Another plant occupies this cell.'));
        foreach (garden_landmarks($uid) as $mark) {
            garden_require((int)$mark['x'] !== $x || (int)$mark['y'] !== $y,
                L('الخانة مشغولة بمعلم.', 'A landmark occupies this cell.'));
        }

        $v = grid_plant_fields($plant);
        $variety = variety_input($v['crop']);
        if (array_key_exists('irrigation_group', $_POST)) {
            $v['irrigation_group'] = farm_form_group($v + $plant, $plant, $v['irrigation_group']);
        }
        if (!$id) {
            garden_require((int)val('SELECT COUNT(*) FROM garden_plants WHERE user_id=?', [$uid]) < 1000,
                L('وصلت إلى الحد الأقصى للنباتات.', 'Your plant inventory is full.'));
            if ($v['plant_ref'] !== '') {
                garden_require(!val('SELECT 1 FROM garden_plants WHERE user_id=? AND LOWER(plant_ref)=LOWER(?)', [$uid,$v['plant_ref']]),
                    L('رمز النبات مستخدم بالفعل.', 'This plant ID is already in use.'));
            }
            $id = add_plant($uid, $v);
        } else {
            $locale = plant_name_field();
            $band = $v['age'] === $plant['age'] ? $plant['age_band'] : '';
            q("UPDATE garden_plants SET $locale=?,crop=?,age=?,age_band=?,irrigation_group=? WHERE user_id=? AND id=?",
                [$v[$locale],$v['crop'],$v['age'],$band,$v['irrigation_group'],$uid,$id]);
        }
        save_plant_variety($uid,$id,$v['crop'],$variety);
        if ($map) {
            q('UPDATE garden_map SET x=?,y=?,zone_id=? WHERE user_id=? AND plant_id=?', [$x,$y,$zone,$uid,$id]);
        } else {
            q('INSERT INTO garden_map (user_id,plant_id,x,y,zone_id) VALUES (?,?,?,?,?)', [$uid,$id,$x,$y,$zone]);
        }
        // Both changes commit together, including moves that keep a plant's internal address.
        if ($point) scene_set_move($uid,$cell,$point,$version);
    });
}
