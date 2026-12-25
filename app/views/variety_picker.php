<?php $v=crop_varieties($crop)[$selected]??null; ?>
<div class="variety-field" data-variety-field data-crop="<?= e($crop) ?>" data-initial="<?= e($v ? $selected : '') ?>">
<label><?= e(L('الصنف (اختياري)','Variety (optional)')) ?>
<select name="variety">
<option value=""><?= e(L('غير متأكد أو غير مدرج','Not sure or not listed')) ?></option>
<?php foreach ($types as $type): if (!isset(page_crops()[$type])) continue; ?>
<optgroup data-crop="<?= e($type) ?>" label="<?= e(crop_name($type)) ?>">
<?php foreach (crop_varieties($type) as $slug=>$entry): ?>
<option value="<?= e($slug) ?>" data-tip="<?= e($entry['advice']) ?>" data-source="<?= e($entry['source']) ?>"<?= $crop===$type && $selected===$slug?' selected':'' ?>><?= e($entry['name']) ?></option>
<?php endforeach; ?>
</optgroup>
<?php endforeach; ?>
</select></label>
<aside class="variety-tip" aria-live="polite"<?= $v?'':' hidden' ?>>
<strong><?= e(L('نصيحة لهذا الصنف','Advice for this variety')) ?></strong>
<p><?= e($v['advice']??'') ?></p>
<a class="link" target="_blank" rel="noopener noreferrer" href="<?= e($v['source']??'') ?>"><?= e(L('المصدر','Source')) ?> ↗</a>
</aside>
</div>
