<?php
declare(strict_types=1);

$equipment = $near = $outlets = $bands = [];
foreach ($chart['waterByRow'] ?? [] as $row=>$items) {
    foreach ($items as $item) $near[$item['ref']][$row] = true;
}
foreach ($chart['tanks'] as $row=>$item) $near[$item['ref']][$row] = true;
foreach ($index['feature'] ?? [] as $item) {
    if (in_array($item['feature_type']??'',FARM_WATER_FEATURES,true)) $equipment[$item['ref']] = $item['name'];
}

$band = null;
foreach ($index['row'] ?? [] as $row=>$line) {
    $counts = [];
    foreach ($byRow[$row] ?? [] as $position) $counts[] = $water[$position['ref']] ?? 0;
    if ($total = array_sum($counts)) $outlets[$row] = [$total, min($counts)===1 && max($counts)===1];
    if (!isset($levels[$row])) { $band = null; continue; }
    if ($band===null || isset($changes[$row])) {
        $band = $row;
        $bands[$band] = ['level'=>$levels[$row],'last'=>$row];
    } else $bands[$band]['last'] = $row;
}
$stairs = !empty($chart['features']['steps']);
if (!$equipment && !$outlets && !$bands && !$stairs) return;
?>
<div class="farm-overview">
<?php if ($equipment || $outlets): ?>
<section class="farm-supply">
<h3><?= icon('drop') ?><?= e(L('المياه والري','Water and irrigation')) ?></h3>
<div class="farm-reading">
<?php foreach ($equipment as $ref=>$name): ?>
<span><bdi><?= e($name) ?></bdi><?php if (isset($near[$ref])): ?>
 · <?= e(L('قرب','near')) ?> <bdi><?= e(implode(', ',array_keys($near[$ref]))) ?></bdi><?php endif; ?></span>
<?php endforeach; ?>
<?php foreach ($outlets as $row=>[$total,$single]): ?>
<span><bdi><strong><?= e($row) ?></strong></bdi> · <?= e($total===1 ? L('مخرج ري واحد','1 outlet') : sprintf(L('%d مخارج ري','%d outlets'),$total)) ?>
<?= $single ? e(L(' · مخرج لكل موقع',' · one per position')) : '' ?></span>
<?php endforeach; ?>
</div>
</section>
<?php endif; ?>
<?php if ($bands || $stairs): ?>
<section class="farm-terrain">
<h3><?= e($stairs ? L('الدرج والمناسيب النسبية','Steps and relative levels') : L('المناسيب النسبية','Relative levels')) ?></h3>
<div class="farm-reading">
<?php if (!$bands): ?>
<?php foreach ($chart['features']['steps'] as $item): ?><span><bdi><?= e($item['name']) ?></bdi></span><?php endforeach; ?>
<?php endif; ?>
<?php foreach ($bands as $first=>['level'=>$level,'last'=>$last]): $delta = $changes[$first] ?? 0; ?>
<span><bdi><strong><?= e($first.($first===$last?'':'…'.$last)) ?></strong></bdi> · <bdi dir="ltr"><?= e(($level>0?'+':'').$level.' '.$metre) ?></bdi>
<?php if ($delta): ?><small><?= $delta>0 ? e(L('↑ صعود','↑ Rise')) : e(L('↓ هبوط','↓ Drop')) ?> <bdi dir="ltr"><?= e(abs($delta).' '.$metre) ?></bdi></small><?php endif; ?>
</span>
<?php endforeach; ?>
</div>
</section>
<?php endif; ?>
</div>
