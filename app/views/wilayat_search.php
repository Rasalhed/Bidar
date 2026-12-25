<dialog id="wilayat-search" aria-labelledby="wilayat-heading">
<div class="head">
<h2 id="wilayat-heading"><?= e(L('اختر الولاية','Select wilayat')) ?></h2>
<button type="button" class="iconbtn" aria-label="<?= e(t('cancel')) ?>"><?= icon('close') ?></button>
</div>
<?php $prompt=L('ابحث باسم الولاية أو المحافظة','Search by wilayat or governorate'); ?>
<input type="search" autofocus dir="auto" autocomplete="off" placeholder="<?= e($prompt) ?>" aria-label="<?= e($prompt) ?>">
<div class="wilayat-results"></div>
<p role="status" hidden><?= e(L('لا توجد ولايات مطابقة','No matching wilayats')) ?></p>
</dialog>
