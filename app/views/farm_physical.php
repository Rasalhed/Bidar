<?php
declare(strict_types=1);

// Keep the source order and physical positions independent of the editable map grid.
$index = $byRow = $at = $water = $uses = $occupied = [];
foreach ($records as $r) {
    $index[$r['kind']][$r['ref']] = $r;
    switch ($r['kind']) {
        case 'position': $byRow[$r['row']][] = $r; break;
        case 'plant': if (isset($r['position'])) $at[$r['position']][] = $r; break;
        case 'outlet': $water[$r['position']] = ($water[$r['position']] ?? 0) + (int)($r['count'] ?? 1); break;
        case 'occupancy':
            $uses[$r['position']][] = $r['batch'];
            $occupied[$r['batch']][] = $r['position'];
            break;
    }
}
if (!$byRow && !isset($index['site']) && !isset($index['feature']) && !isset($index['batch'])) return;
$live = array_column($plants, null, 'plant_ref');
$nameOf = static fn(array $r) => garden_label($r, 'name') ?: (string)($r['ref'] ?? $r['plant_ref']);
$metre = L('م', 'm');
require_once APP_DIR.'/physical_helpers.php';
$chart = physical_diagram($index, $byRow, $north ?? '');
$sourcePlants = $index['plant'] ?? [];
$missing = $preview ? [] : array_diff_key($sourcePlants,$live);
$matched = count($sourcePlants) - count($missing);
$shared = count(array_filter($at, static fn($items)=>count($items)>1));
$visibility = $preview ? sprintf(L('%d سجلات نباتية','%d plant records'), count($sourcePlants))
    : sprintf(L('%d من %d نبتة في السجل','%d of %d plants in inventory'),$matched,count($sourcePlants));
$rows = array_values($chart['rows']);
$features = $chart['features'];
$compass = $chart['compass'];
// Heights follow the recorded walk through the rows, independent of the screen rotation.
$levels = $changes = [];
$lastLevel = null;
foreach ($index['row'] ?? [] as $line) {
    $level = $index['area'][$line['area'] ?? '']['level_m'] ?? null;
    if ($level === null) { $lastLevel = null; continue; }
    $row = $line['ref'];
    $levels[$row] = $level;
    if ($lastLevel !== null && $level != $lastLevel) $changes[$row] = round($level - $lastLevel,6);
    $lastLevel = $level;
}
?>
<div class="farm-physical">
<div class="farm-heading">
<h2><?= e(L('المخطط الميداني', 'Physical layout')) ?></h2>
<?php if ($chart['direction']): ?><span class="badge"><bdi dir="ltr"><?= e($chart['direction']) ?></bdi></span><?php endif; ?>
</div>
<div class="farm-audit">
<strong><?= e($visibility) ?></strong>
<?php foreach ([[$at,L('مواقع زراعة','planting positions')],[$uses,L('مواقع موسمية','seasonal positions')]] as [$items,$label]):
    if ($items): ?><span><?= count($items) ?> <?= e($label) ?></span><?php endif; endforeach; ?>
<?php if ($shared): ?><span><?= $shared ?> <?= e(L('مواقع مشتركة','shared positions')) ?></span><?php endif; ?>
<?php if ($water): ?><span><?= (int)array_sum($water) ?> <?= e(L('مخارج ري','water outlets')) ?></span><?php endif; ?>
</div>
<?php if ($missing): ?>
<p class="farm-missing"><?= e(L('رموز غير موجودة في سجل النباتات','IDs missing from inventory')) ?> · <bdi><?= e(implode(', ',array_keys($missing))) ?></bdi></p>
<?php endif; ?>
<?= view('farm_water_summary',compact('index','chart','byRow','water','metre','levels','changes')) ?>
<?php if ($byRow): ?>
<p class="muted small"><?= e(L('رسم تقريبي. تظهر النباتات التي تتشارك موقعاً معاً. مرّر أفقياً لرؤية جميع المواقع.',
    'Schematic layout. Plants sharing a hole appear together. Scroll sideways to see the entire plan.')) ?></p>
<div class="farm-scroll" dir="ltr" tabindex="0" role="region" aria-label="<?= e(L('صفوف الحديقة ومواقع النباتات', 'Garden rows and planting positions')) ?>">
<div class="farm-diagram">
<?php if ($compass): ?>
<div class="farm-end"><bdi><?= e($compass['top']) ?></bdi></div>
<?php endif; ?>
<?php foreach ($rows as $i=>$line):
    $row = $line['ref'];
    $positions = $byRow[$row];
    $split = $chart['splits'][$row] ?? null;
    $sides = $split === null ? [$positions] : [array_slice($positions,0,$split),array_slice($positions,$split)];
    $tank = $chart['tanks'][$row] ?? null;
    $bed = $chart['beds'][$row] ?? null;
    $previous = $rows[$i-1]['ref'] ?? '';
    $next = $rows[$i+1]['ref'] ?? '';
    $wall = $chart['divisions'][$previous][$row] ?? null;
    $door = $features['door'][0] ?? $features['gate'][0] ?? null;
    if ($wall): ?>
<div class="farm-divider"><span><?= e($wall) ?></span><?php if ($door): ?><bdi><?= e($door['name']) ?></bdi><?php endif; ?></div>
<?php endif; ?>
<div class="farm-row" role="group" aria-label="<?= e($nameOf($line)) ?>">
<div class="farm-line" title="<?= e($nameOf($line)) ?>">
<bdi><?= e($row) ?></bdi>
<?php if (isset($levels[$row])): ?><small dir="ltr"><?= e($levels[$row].' '.$metre) ?></small><?php endif; ?>
</div>
<?php foreach ($sides as $side=>$group):
if ($side): $steps = isset($features['steps']) && !empty($changes[$row]); ?>
<div class="farm-path<?= $steps?' steps':'' ?>"><bdi><?= e($steps?L('درج','Steps'):L('ممر','Path')) ?></bdi>
<?php if ($steps): ?><bdi dir="ltr"><?= $changes[$row]>0?'↑':'↓' ?> <?= e(abs($changes[$row])) ?></bdi><?php endif; ?></div>
<?php endif; ?>
<div class="farm-band<?= $split !== null && !$side ? ' west' : '' ?>">
<?php if (!$side && $bed):
    $continued = ($chart['beds'][$previous]['ref'] ?? '') === $bed['ref'];
    $continues = ($chart['beds'][$next]['ref'] ?? '') === $bed['ref']; ?>
<div class="farm-bed<?= $continued?' continued':'' ?><?= $continues?' continues':'' ?>">
<?php if (!$continued): ?>
<strong dir="auto"><?= e($bed['name']) ?></strong>
<?php if (isset($bed['length_m'],$bed['width_m'])): ?><small><?= e($bed['length_m'].' × '.$bed['width_m'].' '.$metre) ?></small><?php endif; ?>
<?php endif; ?>
</div>
<?php elseif (!$side && ($tank || ($split !== null && $chart['tanks']))): ?>
<div class="farm-margin"><?php if ($tank): ?><div class="farm-tank"><?= icon('drop') ?><bdi><?= e($tank['name']) ?></bdi></div><?php endif; ?></div>
<?php endif; ?>
<?php foreach ($group as $position): $ref = $position['ref'];
    $seasonal = isset($uses[$ref]);
    $slots = $at[$ref] ?? [];
    $vacant = [];
    if (preg_match('/\bslot ([a-z]) vacant\b/i',$position['notes'] ?? '',$match)) {
        $slot = $ref.'-'.strtoupper($match[1]);
        if (!in_array($slot,array_column($slots,'ref'),true)) $vacant[] = $slot;
    } ?>
<div class="farm-spot<?= $seasonal ? ' seasonal' : '' ?>" dir="<?= dir_attr() ?>">
<?php if (!$slots || count($slots)>1 || $slots[0]['ref'] !== $ref): ?>
<strong><bdi><?= e($ref) ?></bdi></strong>
<?php endif; ?>
<?php foreach ($vacant as $slot): ?><span class="farm-vacant"><bdi><?= e($slot) ?></bdi> · <?= e(L('شاغر', 'Vacant')) ?></span><?php endforeach; ?>
<?php foreach ($slots as $source):
    $current = $preview ? null : ($live[$source['ref']] ?? null);
    $p = $current ?? $source; ?>
<div class="farm-slot">
<?php if ($current): ?><a href="<?= e(url('/garden/plant/'.(int)$current['id'])) ?>"><?php endif; ?>
<bdi><?= e($source['ref']) ?></bdi>
<span dir="auto"><?= e($nameOf($p)) ?><?= (int)($p['qty'] ?? 1)>1 ? ' ×'.(int)$p['qty'] : '' ?></span>
<?php if (($p['age'] ?? '') !== ''): ?><small dir="auto"><?= e($p['age']) ?></small><?php endif; ?>
<?php if ($current): ?></a><?php endif; ?>
<?php if (!$preview && !$current): ?><small class="farm-missing"><?= e(L('غير موجودة في السجل', 'Missing from inventory')) ?></small><?php endif; ?>
</div>
<?php endforeach; ?>
<?php foreach ($uses[$ref] ?? [] as $batchRef): $batch = $index['batch'][$batchRef]; ?>
<span dir="auto"><?= e($nameOf($batch)) ?></span><small dir="auto"><?= e($batch['season'] ?? $batchRef) ?></small>
<?php endforeach; ?>
<?php if (!$slots && !$seasonal && !$vacant): ?>
<span><?= e(($position['state'] ?? '') === 'reserved' ? L('محجوز', 'Reserved') : L('شاغر', 'Vacant')) ?></span>
<?php endif; ?>
<?php if (isset($water[$ref])): ?><small class="farm-outlet"><?= icon('drop') ?><?= e(L('مخارج الري', 'Outlets').' ×'.$water[$ref]) ?></small><?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
<?php if ($compass): ?>
<div class="farm-end farm-edges">
<bdi><?= e($compass['left']) ?></bdi>
<strong><bdi><?= e($compass['bottom']) ?></bdi></strong>
<bdi><?= e($compass['right']) ?></bdi>
</div>
<?php endif; ?>
</div></div>
<?php endif; ?>
<?php foreach ($index['batch'] ?? [] as $batch): ?>
<div class="farm-batch small">
<strong><?= e(L('محصول موسمي', 'Seasonal crop')) ?></strong> · <bdi><?= e($nameOf($batch).' '.($batch['season'] ?? '')) ?></bdi>
<p dir="ltr"><?= e(implode(' + ', $occupied[$batch['ref']] ?? [])) ?></p>
<?php if (!empty($batch['notes'])): ?><p dir="auto"><?= e($batch['notes']) ?></p><?php endif; ?>
</div>
<?php endforeach; ?>
<?php foreach ([
    L('الموقع والمناطق', 'Site and areas') => ['site','area'],
    L('معالم الحديقة', 'Garden features') => ['feature'],
    L('اتجاه الصفوف وملاحظاتها', 'Row directions and notes') => ['row'],
    L('مخارج الري', 'Water outlets') => ['outlet'],
] as $heading => $kinds):
    $entries = array_merge(...array_map(fn($kind) => array_values($index[$kind] ?? []), $kinds));
    if (!$entries) continue; ?>
<details class="more">
<summary><?= e($heading) ?></summary>
<?php foreach ($entries as $r):
    $info = [];
    foreach (['locality','system','timezone','orientation','position'] as $key) if (!empty($r[$key])) $info[] = $r[$key];
    if (isset($index['area'][$r['area'] ?? ''])) $info[] = $nameOf($index['area'][$r['area']]);
    foreach (['elevation_m'=>L('الارتفاع','Elevation'),'level_m'=>L('المستوى','Level')] as $key=>$label)
        if (isset($r[$key])) $info[] = $label.' '.$r[$key].' '.$metre;
    if (isset($r['length_m'], $r['width_m'])) $info[] = $r['length_m'].' × '.$r['width_m'].' '.$metre;
    if (isset($r['area_m2'])) $info[] = $r['area_m2'].' '.$metre.'²';
    ?>
<div class="garden-record small">
<bdi><strong><?= e($nameOf($r)) ?></strong></bdi>
<?php if ($info): ?><p class="muted" dir="auto"><?= e(implode(' · ', $info)) ?></p><?php endif; ?>
<?php if (!empty($r['notes'])): ?><p dir="auto"><?= e($r['notes']) ?></p><?php endif; ?>
</div>
<?php endforeach; ?>
</details>
<?php endforeach; ?>
</div>
