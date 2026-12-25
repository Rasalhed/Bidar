<?php
// Keep the named select as the submitted control, including without JavaScript.
$name = $name ?? 'wilayat';
$label = $label ?? t('f_wilayat');
$value = $value ?? '';
?>
<div class="field wilayat-field">
<label for="f-<?= e($name) ?>"<?= !empty($compact)?' class="sr"':'' ?>><?= e($label) ?></label>
<div class="wilayat-control">
<select name="<?= e($name) ?>"<?= fattr($name,$err??[]) ?><?= !empty($optional)?' data-optional':'' ?><?= !empty($required)?' required':'' ?><?= !empty($autosubmit)?' data-autosubmit':'' ?>>
<option value=""><?= e($prompt ?? t('all_wilayats')) ?></option>
<?php foreach (wilayat_groups() as $en=>$places): $ar=reset($places)['gov_ar']; ?>
<optgroup label="<?= e(L($ar,$en)) ?>" data-search="<?= e($ar.' '.$en) ?>">
<?php foreach ($places as $slug=>$place): ?>
<option value="<?= e($slug) ?>"<?= $slug===$value?' selected':'' ?> data-search="<?= e($place['ar'].' '.$place['en']) ?>"><?= e(L($place['ar'],$place['en'])) ?></option>
<?php endforeach; ?>
</optgroup>
<?php endforeach; ?>
<?php if (!empty($filter) || $value==='other'): ?>
<option value="other"<?= $value==='other'?' selected':'' ?>><?= e(wilayat_name('other')) ?></option>
<?php endif; ?>
</select>
<button type="button" hidden aria-haspopup="dialog" aria-controls="wilayat-search" aria-label="<?= e(L('ابحث باسم الولاية أو المحافظة','Search by wilayat or governorate')) ?>"><?= icon('search') ?></button>
</div>
</div>
