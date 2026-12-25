<?php if ($edit || $totals): ?>
<form method="post" class="form card" action="<?= e(url('/garden/harvest')) ?>">
<?= csrf_field() ?><input type="hidden" name="act" value="harvest"><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>">
<?php if ($edit): ?>
<h2><bdi><?= e(harvest_label($edit)) ?></bdi></h2>
<?php else: ?>
<label><?= e(L('المحصول أو النبتة','Crop or plant')) ?>
<select name="target" required>
<option value=""><?= e(L('اختر إجمالي المحصول أو نبتة واحدة','Choose a crop total or one plant')) ?></option>
<?php foreach ([L('إجمالي المحصول','Crop total')=>$totals,L('شجرة أو نبتة واحدة','Individual tree or plant')=>$plants] as $label=>$options): if (!$options) continue; ?>
<optgroup label="<?= e($label) ?>">
<?php foreach ($options as $key=>$option): ?><option value="<?= e($key) ?>" <?= $key===$target?'selected':'' ?>><?= e(harvest_label($option)) ?></option><?php endforeach; ?>
</optgroup>
<?php endforeach; ?>
</select></label>
<p class="hint"><?= e(L('لوزن كل شجرة على حدة، سجّل كل شجرة بنبتة واحدة في السجل. يشمل إجمالي المحصول كل النباتات من النوع نفسه.','To weigh trees individually, give each its own inventory record with quantity 1. A crop total covers all plants of that type.')) ?></p>
<?php endif; ?>
<div class="row2">
<label><?= e(L('سنة الحصاد','Harvest year')) ?><input type="number" name="year" min="1900" max="<?= date('Y') ?>" value="<?= $year ?>" required></label>
<label><?= e(L('الموسم','Season')) ?><select name="season" required>
<?php foreach ($seasons as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($edit['season']??'annual')===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
</select></label>
</div>
<label><?= e(L('وزن الحصاد (كغ)','Harvest weight (kg)')) ?><input type="text" inputmode="decimal" dir="ltr" name="kg" value="<?= $edit ? e(harvest_kg((int)$edit['grams'])) : '' ?>" placeholder="12.5" maxlength="12" required></label>
<div class="cta"><button class="btn" type="submit"><?= e($edit?t('save'):L('سجّل الحصاد','Record harvest')) ?></button>
<?php if ($edit): ?><a class="link" href="<?= e(url('/garden/harvest?year='.$year)) ?>"><?= e(t('cancel')) ?></a><?php endif; ?></div>
</form>
<?php else: ?>
<?= empty_state(L('أضف نبتة أولاً لتسجيل الحصاد.','Add a plant to start recording harvests.'),'/garden/plants?add=1',L('أضف نبتة','Add a plant')) ?>
<?php endif; ?>
<section class="stack">
<div class="head"><h2><?= e(L('سجل الحصاد','Harvest history')) ?> · <?= $year ?></h2></div>
<?php if ($years): ?><nav class="pills" aria-label="<?= e(L('سنة الحصاد','Harvest year')) ?>">
<?php foreach (array_unique([date('Y'),...$years]) as $y): ?><a href="<?= e(url('/garden/harvest?year='.(int)$y)) ?>" <?= (int)$y===$year?'class="on" aria-current="page"':'' ?>><?= (int)$y ?></a><?php endforeach; ?>
</nav><?php endif; ?>
<?php if (!$groups): ?><p class="muted"><?= e(L('لم يُسجّل حصاد هذا العام بعد.','No harvest recorded for this year yet.')) ?></p><?php endif; ?>
<?php foreach ($seasons as $key=>$label): if (empty($groups[$key])) continue; ?>
<section class="card">
<div class="head"><h3><?= e($label) ?></h3><span class="badge ok"><?= e(harvest_kg(array_sum(array_map(static fn($rows)=>array_sum(array_column($rows,'grams')),$groups[$key])))) ?> <?= e(L('كغ','kg')) ?></span></div>
<?php foreach ($groups[$key] as $crop=>$entries):
    $sum=harvest_kg(array_sum(array_column($entries,'grams')));
    $individual=(bool)$entries[0]['plant_id']; ?>
<article class="garden-record">
<div class="head"><bdi><strong><?= e(crop_name($crop) ?: $entries[0]['crop_name']) ?></strong></bdi><strong><?= e($sum) ?> <?= e(L('كغ','kg')) ?></strong></div>
<?php if ($individual): ?><details class="more"<?= count($entries)<4?' open':'' ?>><summary><?= e(L('شجرة أو نبتة واحدة','Individual tree or plant')) ?> · <?= count($entries) ?></summary><?php endif; ?>
<?php foreach ($entries as $entry): ?>
<div class="garden-actions">
<?php if ($individual): ?><bdi><?= e($entry['plant_ref']) ?></bdi> · <?= e(harvest_kg((int)$entry['grams'])) ?> <?= e(L('كغ','kg')) ?>
<?php else: ?><span class="muted small"><?= e(L('إجمالي المحصول','Crop total')) ?></span><?php endif; ?>
<a href="<?= e(url('/garden/harvest?edit='.(int)$entry['id'])) ?>"><?= e(L('تعديل','Edit')) ?></a>
<?php garden_action('delete_harvest',(int)$entry['id'],t('delete'),true); ?>
</div>
<?php endforeach; ?>
<?php if ($individual): ?></details><?php endif; ?>
</article>
<?php endforeach; ?>
</section>
<?php endforeach; ?>
</section>
