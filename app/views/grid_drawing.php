<?php
declare(strict_types=1);
$rows = $drawing['rows'];
$edges = $drawing['compass'];
?>
<div id="gp-plot" data-initial="<?= $drawing['north']===$plan['viewNorth']?'plan':'grid' ?>" hidden>
<?php if ($edges): ?><div class="plot-edge"><bdi><?= e($edges['top']) ?></bdi></div><?php endif; ?>
<?php foreach ($rows as $i=>$row):
    $level = $row['level'];
    $bed = $row['bed'];
    $tank = $row['tank'];
    if ($row['divider']): ?>
<div class="plot-divider"><bdi><?= e($row['divider']) ?></bdi><bdi><?= e($drawing['door']) ?></bdi></div>
<?php endif; ?>
<div class="plot-row" role="group" aria-label="<?= e($row['ref']) ?>">
<div class="plot-label"><bdi><?= e($row['ref']) ?></bdi>
<?php if ($level!==null && $level!=0): ?><small dir="ltr"><?= e($level.' '.L('م','m')) ?></small><?php endif; ?></div>
<?php foreach (['west','east'] as $side):
    if ($side==='east'):
        $step = $drawing['steps'] && $level!==null && isset($rows[$i+1]['level']) && $rows[$i+1]['level']!=$level; ?>
<div class="plot-path<?= $step?' plot-step':'' ?>"><?php if ($i===intdiv(count($rows),2)): ?><bdi><?= e(L('ممر','Path')) ?></bdi><?php endif; ?></div>
<?php endif; ?>
<div class="plot-side <?= $side ?>">
<?php if ($side==='west' && $bed):
    $same = ($rows[$i-1]['bed']['ref'] ?? '')===$bed['ref'];
    $more = ($rows[$i+1]['bed']['ref'] ?? '')===$bed['ref']; ?>
<div class="plot-bed<?= $same?' continued':'' ?><?= $more?' continues':'' ?>">
<?php if (!$same): ?><bdi><?= e($bed['name']) ?></bdi><?php endif; ?>
<?php if (!$more && isset($bed['length_m'],$bed['width_m'])): ?><small dir="ltr"><?= e($bed['length_m'].' × '.$bed['width_m'].' '.L('م','m')) ?></small><?php endif; ?>
</div>
<?php elseif ($side==='west' && $drawing['margin']): ?>
<div class="plot-margin"><?php if ($tank): ?><div class="plot-tank"><?= icon('drop') ?><bdi><?= e($tank['name']) ?></bdi></div><?php endif; ?></div>
<?php endif; ?>
<?php foreach ($row[$side] as $spot): ?>
<div class="plot-spot<?= count($spot['slots'])>1?' paired':'' ?>" role="group" aria-label="<?= e($spot['ref']) ?>">
<?php if ($spot['season']!==''): ?>
<div class="plot-season"><bdi><?= e($spot['ref']) ?></bdi><bdi><?= e($spot['season']) ?></bdi></div>
<?php endif; ?>
<?php foreach ($spot['slots'] as $cell=>$ref): ?>
<div class="plot-slot" data-slot="<?= e($cell) ?>" data-position="<?= e($ref) ?>"></div>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
<?php if ($edges): ?><div class="plot-edge"><bdi><?= e($edges['left']) ?></bdi><strong><?= e($edges['bottom']) ?></strong><bdi><?= e($edges['right']) ?></bdi></div><?php endif; ?>
</div>
