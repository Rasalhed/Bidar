<?php
declare(strict_types=1);

// The saved view and advisory design are private and deliberately independent of the controller.
function garden_map_option(int $uid, string $name): array
{
    try { $json = val('SELECT content FROM garden_map_options WHERE user_id=? AND option_name=?',[$uid,$name]); }
    catch (PDOException $e) {
        if (chat_missing_table($e)) return [];
        throw $e;
    }
    return $json ? json_decode($json,true,12,JSON_THROW_ON_ERROR) : [];
}

function garden_save_option(int $uid, string $name, array $value): void
{
    $tail = db_driver()==='mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    db()->exec("CREATE TABLE IF NOT EXISTS garden_map_options (
        user_id INT NOT NULL, option_name VARCHAR(24) NOT NULL, content MEDIUMTEXT NOT NULL,
        PRIMARY KEY (user_id,option_name)
    )$tail");
    garden_tx(function() use ($uid,$name,$value) {
        chat_lock_map($uid);
        q('DELETE FROM garden_map_options WHERE user_id=? AND option_name=?',[$uid,$name]);
        if ($value) q('INSERT INTO garden_map_options (user_id,option_name,content) VALUES (?,?,?)',
            [$uid,$name,garden_json($value)]);
    });
}

function garden_sides(): array
{
    return ['top'=>L('أعلى','Top'),'right'=>L('يمين','Right'),'bottom'=>L('أسفل','Bottom'),'left'=>L('يسار','Left')];
}

function garden_orientation(int $uid): array
{
    $pref = garden_map_option($uid,'compass');
    if ($pref) return $pref;
    $source = farm_saved_layout($uid);
    // The exporter encodes the first garden line in column A. The original drawing stacks lines vertically.
    $edge = farm_source_north($source);
    if ($edge==='bottom') {
        foreach ($source as $r) if ($r['kind']==='site' && preg_match('/\b(north to south|south to north)\b/i',$r['notes']??'',$order)) {
            return ['north'=>strtolower($order[1])==='north to south'?'left':'right','viewNorth'=>'bottom'];
        }
    }
    return ['north'=>$edge,'viewNorth'=>$edge];
}

function garden_orient(int $uid): void
{
    $north = post('north');
    $viewNorth = post('view_north') ?: $north;
    $automatic = post('automatic')==='1';
    $sides = garden_sides();
    garden_require($automatic || isset($sides[$north],$sides[$viewNorth]),
        L('حدّد اتجاه الشمال في الشبكة الأصلية.', 'Choose the north edge of the original grid.'));
    garden_save_option($uid,'compass',$automatic ? [] : compact('north','viewNorth'));
}

// Convert a display-only layer in the same way as the editable grid. Cell codes never change.
function garden_display_grid(array $plan): array
{
    $sides = array_flip(array_keys(garden_sides()));
    $turns = $plan['north'] ? (4 + $sides[$plan['viewNorth']] - $sides[$plan['north']]) % 4 : 0;
    $grid = [];
    for ($y=1;$y<=8;$y++) for ($x=1;$x<=12;$x++) {
        [$i,$j] = match ($turns) {
            1=>[$x,9-$y], 2=>[9-$y,13-$x], 3=>[13-$x,$y], default=>[$y,$x]
        };
        $grid[$i][$j] = chat_cell($x,$y);
    }
    ksort($grid);
    foreach ($grid as &$row) ksort($row);
    return $grid;
}
