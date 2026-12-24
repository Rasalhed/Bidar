<form method="post" class="card form farm-upload" action="<?= e(url('/garden/import')) ?>" enctype="multipart/form-data">
<?php garden_hidden('preview'); ?>
<h2><?= e(L('ملفات الحديقة', 'Garden files')) ?></h2>
<p><?= e(L('اختر ملف JSON أو ملف بيدار الرئيسي بصيغة PDF مع الرسم الميداني لاستيراد الصفوف والممرات والمعالم. ملفات الشبكة المنفردة أو المضغوطة تستورد النباتات وخاناتها فقط.',
    'Choose the JSON inventory or a Bidar master PDF with its physical drawing for rows, paths and landmarks. Individual map sheets and ZIPs of those sheets cover plants and grid cells only.')) ?></p>
<label><?= e(L('اختر ملفاً أو أكثر','Choose one or more files')) ?>
<input type="file" name="files[]" accept=".json,.pdf,.zip,application/json,application/pdf,application/zip" multiple required>
<span class="hint"><?= e(L('حتى 12 ملفاً و5 ميغابايت إجمالاً. ملف JSON حتى 512 كيلوبايت.', 'Up to 12 files and 5 MB total. JSON up to 512 KB.')) ?></span></label>
<button type="submit" class="btn block"><?= icon('garden') ?><?= e(L('معاينة المخطط','Preview farm plan')) ?></button>
<p class="muted small"><?= e(L('يقرأ بيدار الملفات مباشرة دون إرسالها إلى خدمة ذكاء اصطناعي. تُدمج السجلات المتطابقة مرة واحدة.',
    'Bidar reads these files privately without sending them to an AI service. Matching plants are counted once.')) ?></p>
</form>
