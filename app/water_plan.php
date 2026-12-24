<?php
declare(strict_types=1);

// A private drawing only. Hardware, pairing and run approvals belong to the zones controller.
function water_plan(int $uid): array
{
    $lock = db_driver()==='mysql' && db()->inTransaction() ? ' FOR UPDATE' : '';
    try {
        $row = one("SELECT revision, drawing FROM garden_water_plans WHERE user_id=?$lock", [$uid]);
    } catch (PDOException $e) {
        if (!chat_missing_table($e)) throw $e;
        $row = null;
    }
    if (!$row) return ['version'=>0, 'nodes'=>[], 'pipes'=>[]];
    return ['version'=>(int)$row['revision']] + json_decode($row['drawing'], true, 8, JSON_THROW_ON_ERROR);
}

function water_store(int $uid, array $plan): void
{
    $version = $plan['version'];
    unset($plan['version']);
    $json = garden_json($plan);
    garden_require(strlen($json) <= 1048576 && count($plan['nodes']) + count($plan['pipes']) <= 512,
        L('بلغ مخطط الري الحد الأقصى. اختصر الملاحظات أو أزل عناصر غير مستخدمة.',
          'This irrigation plan is full. Shorten the notes or remove unused items.'));
    if (!$version) {
        q('INSERT INTO garden_water_plans (user_id, revision, drawing) VALUES (?,1,?)', [$uid,$json]);
    } else {
        $changed = q('UPDATE garden_water_plans SET revision=revision+1,drawing=? WHERE user_id=? AND revision=?',
            [$json,$uid,$version]);
        garden_require($changed->rowCount() === 1, water_stale());
    }
}

function water_stale(): string
{
    return L('تغيّر مخطط الري. حدّث الصفحة وراجع آخر تعديل.', 'The irrigation plan changed. Refresh the page to see the latest drawing.');
}

function water_text(string $key, int $max): string
{
    $raw = $_POST[$key] ?? '';
    garden_require(is_string($raw) && mb_check_encoding($raw, 'UTF-8') && mb_strlen($raw) <= $max
        && !preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f\x{202a}-\x{202e}]/u', $raw),
        L('تحقق من طول النص وأحرفه.', 'Check the text length and characters.'));
    return trim($raw);
}

function water_measure(string $key): ?float
{
    $raw = water_text($key, 32);
    if ($raw === '') return null;
    garden_require(is_numeric($raw) && is_finite((float)$raw) && (float)$raw >= 0,
        L('أدخل قيمة غير سالبة أو اترك القياس فارغاً.', 'Enter a non-negative measurement or leave it blank.'));
    return (float)$raw;
}

function water_item(int $uid, string $list, int $id): array
{
    $zone = water_text('zone_id', 10) === '' ? 0 : garden_integer('zone_id', 0);
    if ($zone) garden_require((bool)val('SELECT 1 FROM garden_zones WHERE user_id=? AND id=?', [$uid,$zone]),
        L('اختر منطقة ري من حديقتك.', 'Choose an irrigation zone in your garden.'));
    $kind = water_text('kind', 20);
    $name = water_text('name', 80);
    $item = ['id'=>$id,'kind'=>$kind,'name'=>$name,'zone_id'=>$zone,'notes'=>water_text('notes', 500)];
    // Retain linked cell references and allow independent bends anywhere on the drawing.
    $validCell = static function ($c) use ($uid): bool {
        if (!is_string($c)) return false;
        if (preg_match('/\A[A-L][1-8]\z/',$c)) return true;
        if (preg_match('/\A@(0|[1-9]\d{0,3}),(0|[1-9]\d{0,2})\z/',$c,$m)) return (int)$m[1]<=1200 && (int)$m[2]<=900;
        return preg_match('/\A[A-Z][1-9][0-9]?\z/',$c) && (bool)val(
            'SELECT 1 FROM garden_map WHERE user_id=? AND x=? AND y=?',[$uid,ord($c[0])-64,(int)substr($c,1)]);
    };
    if ($list === 'pipes') {
        garden_require(in_array($kind, ['main','branch','drip'], true));
        $cells = json_decode(water_text('cells', 2048), false, 3);
        $message = L('حدد مساراً من خانتين إلى 96 خانة دون تكرار متتالٍ.',
            'Choose 2 to 96 points along the pipe. Consecutive points must be different.');
        garden_require(is_array($cells) && count($cells) >= 2 && count($cells) <= 96, $message);
        foreach ($cells as $i=>$cell) {
            garden_require($validCell($cell) && (!$i || $cell !== $cells[$i-1]), $message);
        }
        return $item + ['cells'=>$cells,'diameter'=>water_measure('diameter'),'length'=>water_measure('length')];
    }
    $cell = water_text('cell', 12);
    $automation = water_text('automation', 20);
    if ($automation === '') $automation = 'manual';
    garden_require(in_array($kind, ['source','tank','pump','filter','valve','junction','dripper','sprinkler','sensor','controller'], true)
        && $validCell($cell) && $name !== '', L('حدد موقع المعدّة ونوعها واسمها.', 'Choose the equipment position, type and name.'));
    garden_require(in_array($automation, ['manual','timer','controller','sensor'], true));
    return $item + ['cell'=>$cell,'model'=>water_text('model', 100),'flow'=>water_measure('flow'),
        'pressure'=>water_measure('pressure'),'power'=>water_measure('power'),
        'automation'=>$automation,'schedule'=>water_text('schedule', 160)];
}

function water_write(int $uid): void
{
    $action = post('act');
    garden_require(in_array($action, ['plan_node','plan_pipe','plan_remove_node','plan_remove_pipe'], true));
    $list = str_ends_with($action, '_node') ? 'nodes' : 'pipes';
    $remove = str_starts_with($action, 'plan_remove_');
    $id = garden_integer('id', $remove ? 1 : 0);
    $version = garden_integer('version', 0);

    // DDL stays outside the edit transaction. Unused gardens need no schema changes.
    if (!$version) {
        $tail = db_driver()==='mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
        db()->exec("CREATE TABLE IF NOT EXISTS garden_water_plans (
            user_id INT PRIMARY KEY, revision INT NOT NULL, drawing MEDIUMTEXT NOT NULL
        )$tail");
    }
    garden_tx(function() use ($uid,$list,$remove,$id,$version) {
        chat_lock_map($uid);
        $plan = water_plan($uid);
        garden_require($version === $plan['version'], water_stale());
        $index = array_search($id, array_column($plan[$list], 'id'), true);
        garden_require(!$id || $index !== false, water_stale());
        if ($remove) array_splice($plan[$list], $index, 1);
        elseif ($id) $plan[$list][$index] = water_item($uid, $list, $id);
        // The next revision is a unique ID within this garden, even after deletion.
        else $plan[$list][] = water_item($uid, $list, $version + 1);
        water_store($uid, $plan);
    });
}

// The caller holds the map lock inside the zone removal transaction.
function water_forget_zone(int $uid, int $zoneId): void
{
    $plan = water_plan($uid);
    $changed = false;
    foreach (['nodes','pipes'] as $list) {
        foreach ($plan[$list] as $i=>$item) {
            if ($item['zone_id'] !== $zoneId) continue;
            $plan[$list][$i]['zone_id'] = 0;
            $changed = true;
        }
    }
    if ($changed) water_store($uid, $plan);
}

function water_forget_user(int $uid): void
{
    try { q('DELETE FROM garden_water_plans WHERE user_id=?', [$uid]); }
    catch (PDOException $e) { if (!chat_missing_table($e)) throw $e; }
}
