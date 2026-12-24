<?php
$sides = garden_sides();
$current = $plan['viewNorth'];
$arrows = ['top'=>'↑','right'=>'→','bottom'=>'↓','left'=>'←'];
?>
<details class="map-compass" id="orientation">
<summary><?php if ($current): ?><bdi dir="ltr" class="map-arrow"><?= $arrows[$current] ?></bdi>
<?= e(L('الشمال','North').' · '.$sides[$current]) ?> <span class="link small"><?= e(L('تدوير العرض','Rotate view')) ?></span>
<?php else: ?><?= e(L('حدّد اتجاه الشمال','Set north')) ?><?php endif; ?></summary>
<form method="post" action="<?= e(url('/garden/layout')) ?>" class="form card">
<?php garden_hidden('orient'); ?>
<p><?= e(L('حدّد الشمال في الشبكة الأصلية حيث A1 أعلى اليسار وL1 أعلى اليمين. يمكنك تدوير العرض دون تغيير الخانات أو الأنابيب أو الرسم الأصلي.', 'Set north on the original grid with A1 at the top left and L1 at the top right. Rotate the view without moving plants, pipes or the source drawing.')) ?></p>
<div class="garden-fields">
<label><?= e(L('الشمال على الشبكة الأصلية','North on original grid')) ?>
<select name="north" required><option value=""><?= e(L('اختر الحافة','Choose edge')) ?></option>
<?php foreach ($sides as $k=>$v): ?><option value="<?= $k ?>" <?= $plan['north']===$k?'selected':'' ?>><?= $arrows[$k] ?> <?= e($v) ?></option><?php endforeach; ?>
</select></label>
<label><?= e(L('إظهار الشمال في','Show north at')) ?>
<select name="view_north"><option value=""><?= e(L('اتجاه الشبكة الأصلي','Original orientation')) ?></option>
<?php foreach ($sides as $k=>$v): ?><option value="<?= $k ?>" <?= $current===$k && $current!==$plan['north']?'selected':'' ?>><?= $arrows[$k] ?> <?= e($v) ?></option><?php endforeach; ?>
</select></label></div>
<div class="cta"><?php garden_button('Save view','حفظ العرض'); ?>
<button class="link" name="automatic" value="1" formnovalidate><?= e(L('استعادة الاتجاه التلقائي','Restore automatic view')) ?></button></div>
</form></details>
