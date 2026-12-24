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
$rows = $index['row'] ?? [];
$orientations = array_unique(array_column($rows, 'orientation'));
$directions = count($orientations) === 1 && count(array_column($rows, 'orientation')) === count($rows) ? reset($orientations) : '';
if (strtolower((string)$directions) === 'west to east') $directions = L('من الغرب إلى الشرق', 'West to east');
?>
<div class="farm-physical">
<div class="farm-heading">
<h2><?= e(L('المخطط الميداني', 'Physical layout')) ?></h2>
<?php if ($directions): ?><span class="badge"><bdi><?= e($directions) ?></bdi></span><?php endif; ?>
</div>
<p class="muted small"><?= e(L('رسم تقريبي حسب ترتيب الملف. تظهر النباتات التي تتشارك موقعاً في خانة واحدة.', 'Schematic in file order. Plants sharing a position appear together.')) ?></p>
<?php if ($byRow): ?>
<div class="farm-scroll" dir="ltr" tabindex="0" role="region" aria-label="<?= e(L('صفوف الحديقة ومواقع النباتات', 'Garden rows and planting positions')) ?>">
<?php foreach ($rows as $line):
    $area = $index['area'][$line['area'] ?? ''] ?? [];
    $positions = $byRow[$line['ref']] ?? [];
    if (!$positions) continue; ?>
<div class="farm-row" role="group" aria-label="<?= e($nameOf($line)) ?>">
<div class="farm-line" title="<?= e($nameOf($line)) ?>">
<bdi><?= e($line['ref']) ?></bdi>
<?php if (isset($area['level_m'])): ?><small><?= e($area['level_m'].' '.$metre) ?></small><?php endif; ?>
</div>
<?php foreach ($positions as $position): $ref = $position['ref']; ?>
<div class="farm-spot<?= isset($uses[$ref]) ? ' seasonal' : '' ?>" dir="<?= dir_attr() ?>">
<?php if (!isset($at[$ref]) || count($at[$ref]) > 1 || $at[$ref][0]['ref'] !== $ref): ?>
<strong><bdi><?= e($ref) ?></bdi></strong>
<?php endif; ?>
<?php foreach ($at[$ref] ?? [] as $source):
    $current = $preview ? null : ($live[$source['ref']] ?? null);
    $p = $current ?? $source; ?>
<div class="farm-slot">
<?php if ($current): ?><a href="<?= e(url('/garden/plant/'.(int)$current['id'])) ?>"><?php endif; ?>
<bdi><?= e($source['ref']) ?></bdi>
<span dir="auto"><?= e($nameOf($p)) ?><?= (int)($p['qty'] ?? 1) > 1 ? ' ×'.(int)$p['qty'] : '' ?></span>
<?php if ($current): ?></a><?php endif; ?>
<?php if (!$preview && !$current): ?><small class="farm-missing"><?= e(L('غير موجودة في السجل', 'Missing from inventory')) ?></small>
<?php elseif (($p['age'] ?? '') !== ''): ?><small dir="auto"><?= e($p['age']) ?></small><?php endif; ?>
</div>
<?php endforeach; ?>
<?php foreach ($uses[$ref] ?? [] as $batchRef): $batch = $index['batch'][$batchRef]; ?>
<span dir="auto"><?= e($nameOf($batch)) ?></span><small dir="auto"><?= e($batch['season'] ?? $batchRef) ?></small>
<?php endforeach; ?>
<?php if (!isset($at[$ref]) && !isset($uses[$ref])): ?>
<span><?= e(($position['state'] ?? '') === 'reserved' ? L('محجوز', 'Reserved') : L('شاغر', 'Vacant')) ?></span>
<?php endif; ?>
<?php if (isset($water[$ref])): ?><small class="farm-outlet"><?= icon('drop') ?><?= e(L('مخارج الري', 'Outlets').' ×'.$water[$ref]) ?></small><?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
</div>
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
