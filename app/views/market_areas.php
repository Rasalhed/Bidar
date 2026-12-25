<?php
$groups = [];
foreach (oman_wilayats() as $slug => $place) {
    $groups[$place['gov_en']][$slug] = $place;
}
if (in_array('other', $areas, true)) {
    [$ar, $en] = wilayats()['other'];
    $groups['']['other'] = compact('ar','en');
}
?>
<fieldset class="market-areas"<?= fattr('wilayat', $err) ?> tabindex="-1">
<legend><?= e(L('أين تبيع؟', 'Where do you sell?')) ?></legend>
<?= ferr('wilayat', $err) ?>
<label class="ma-all">
<input type="radio" name="all_wilayats" value="1" <?= in_array('all', $areas, true) ? 'checked' : '' ?>>
<span><?= e(t('all_wilayats')) ?><small class="hint"><?= e(L('اعرض منتجك للمشترين في عُمان كلها.', 'Reach buyers across Oman.')) ?></small></span>
<?= icon('world') ?>
</label>
<label class="ma-all ma-pick">
<input type="radio" name="all_wilayats" value="0" <?= !in_array('all',$areas,true) ? 'checked' : '' ?>>
<span class="ma-prompt"><?= e(L('اختر ولاية واحدة أو أكثر', 'Choose one or more wilayats')) ?></span>
<?= icon('pin') ?>
</label>
<div class="ma-details">
<div class="ma-result" aria-live="polite" hidden>
<span class="ma-selected"></span>
<span class="ma-count"><span class="sr"><?= e(L('الولايات المختارة', 'Selected wilayats')) ?> </span><b></b></span>
</div>
<div class="ma-tools" hidden>
<label><span class="sr"><?= e(L('ابحث باسم الولاية أو المحافظة', 'Search by wilayat or governorate')) ?></span>
<input type="search" autocomplete="off" placeholder="<?= e(L('ابحث باسم الولاية أو المحافظة', 'Search by wilayat or governorate')) ?>"></label>
<button type="button" class="link"><?= e(L('مسح الاختيار', 'Clear selection')) ?></button>
</div>
<fieldset class="ma-options">
<?php foreach ($groups as $enGov => $places): $arGov = reset($places)['gov_ar'] ?? ''; ?>
<fieldset class="ma-group" data-search="<?= e($enGov.' '.$arGov) ?>">
<?php if ($enGov !== ''): ?><legend><?= e(L($arGov, $enGov)) ?></legend><?php endif; ?>
<div class="ma-grid">
<?php foreach ($places as $slug => $place): ?>
<label class="ma-choice" data-search="<?= e($place['en'].' '.$place['ar'].' '.$slug) ?>">
<input type="checkbox" name="wilayats[]" value="<?= e($slug) ?>" <?= in_array($slug, $areas, true) ? 'checked' : '' ?>>
<span><?= e(L($place['ar'], $place['en'])) ?></span>
</label>
<?php endforeach; ?>
</div>
</fieldset>
<?php endforeach; ?>
<p class="muted small" role="status" hidden><?= e(L('لا توجد ولايات مطابقة', 'No matching wilayats')) ?></p>
</fieldset>
</div>
</fieldset>
