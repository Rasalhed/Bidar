<form method="post" class="card form farm-upload" action="<?= e(url('/garden/import')) ?>" enctype="multipart/form-data">
<?php garden_hidden('preview'); ?>
<label><?= e(L('اختر مخطط المزرعة أو قائمة النباتات','Choose your farm plan or plant list')) ?>
<input type="file" name="files[]" accept=".json,.pdf,.zip,application/json,application/pdf,application/zip" multiple required>
<span class="hint"><?= e(L('ملفات PDF أو ZIP أو ملف JSON واحد حتى 512 كيلوبايت. الحد الأقصى 12 ملفاً بمجموع 5 ميغابايت.',
    'Up to 12 files, 5 MB total. PDF, ZIP or one JSON file (512 KB max).')) ?></span></label>
<button type="submit" class="btn block"><?= icon('garden') ?><?= e(L('معاينة المخطط','Preview farm plan')) ?></button>
<p class="muted small"><?= e(L('لا يرسل بيدار ملفاتك إلى خدمات الذكاء الاصطناعي. تُحسب النباتات المتطابقة مرة واحدة.',
    'Bidar doesn’t send your files to AI services. Matching plants count once.')) ?></p>
</form>
