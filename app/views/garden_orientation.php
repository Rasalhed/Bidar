<?php
$sides = garden_sides();
$current = $plan['viewNorth'];
$original = $plan['scene']['north'] ?: $plan['north'];
$arrows = ['top'=>'↑','right'=>'→','bottom'=>'↓','left'=>'←'];
?>
<details class="map-compass" id="orientation">
<summary><?php if ($current): ?><bdi dir="ltr" class="map-arrow"><?= $arrows[$current] ?></bdi>
<?= e(L('الشمال','North').' · '.$sides[$current]) ?> <span class="link small"><?= e(L('تدوير العرض','Rotate view')) ?></span>
<?php else: ?><?= e(L('حدّد اتجاه الشمال','Set north')) ?><?php endif; ?></summary>
<form method="post" action="<?= e(url('/garden/layout')) ?>" class="form card">
<?php garden_hidden('orient'); ?>
<p><?= e(L('حدّد الشمال في المخطط الأصلي. يمكنك تدوير العرض دون تغيير مواقع النباتات أو المعالم أو الأنابيب.', 'Choose the north edge of the original plan. Rotating the view keeps your plants, features and pipes in place.')) ?></p>
<div class="garden-fields">
<label><?= e(L('الشمال على المخطط الأصلي','North on original plan')) ?>
<select name="north" required><option value=""><?= e(L('اختر الحافة','Choose edge')) ?></option>
<?php foreach ($sides as $k=>$v): ?><option value="<?= $k ?>" <?= $original===$k?'selected':'' ?>><?= $arrows[$k] ?> <?= e($v) ?></option><?php endforeach; ?>
</select></label>
<label><?= e(L('إظهار الشمال في','Show north at')) ?>
<select name="view_north"><option value=""><?= e(L('اتجاه الشبكة الأصلي','Original orientation')) ?></option>
<?php foreach ($sides as $k=>$v): ?><option value="<?= $k ?>" <?= $current===$k && $current!==$original?'selected':'' ?>><?= $arrows[$k] ?> <?= e($v) ?></option><?php endforeach; ?>
</select></label></div>
<div class="cta"><?php garden_button('Save view','حفظ العرض'); ?>
<button class="link" name="automatic" value="1" formnovalidate><?= e(L('استعادة الاتجاه التلقائي','Restore automatic view')) ?></button></div>
</form></details>
