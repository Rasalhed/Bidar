<form method="post" class="card form farm-upload" action="<?= e(url('/garden/import')) ?>" enctype="multipart/form-data">
<?php garden_hidden('preview'); ?>
<h2><?= e(L('ملفات الحديقة', 'Garden files')) ?></h2>
<p><?= e(L('ارفع صفحة المخطط الميداني بصيغة PDF وحدها أو ملف بيدار الكامل أو ملف JSON. راجع النباتات ومصادر المياه ومخارج الري والمناسيب المبيّنة في الرسم قبل الحفظ.',
    'Upload the physical layout PDF on its own, a full Bidar plan or a JSON inventory. Preview the plants, water sources, outlets and levels marked on the drawing before saving.')) ?></p>
<details class="more">
<summary><?= e(L('إضافة مواقع ومعالم في ملف JSON','Include positions and features in JSON')) ?></summary>
<p><?= e(L('أدخل إحداثيات النباتات باستخدام x وy. تبدأ الخريطة من أعلى اليسار وتمتد إلى 1200 أفقياً و900 رأسياً. للمعالم نقطة واحدة، وللممرات والجدران نقطتان أو أكثر، وللأحواض ثلاث نقاط أو أكثر.',
'Use x and y for plants. The map runs from the top left to 1200 across and 900 down. Use one point for a landmark, two or more for a path or wall, and three or more for a bed.')) ?></p>
<pre dir="ltr" class="small farm-example"><code>[
  {"kind":"plant","ref":"T1","name_en":"Fig","x":250,"y":400},
  {"kind":"feature","feature_type":"path","ref":"P1","name":"Path",
   "points":[[100,50],[100,600],[900,600]],"width":30},
  {"kind":"feature","feature_type":"bed","ref":"B1","name":"Herbs",
   "points":[[300,100],[800,100],[800,250],[300,250]]}
]</code></pre>
<p class="muted small"><?= e(L('العرض على الرسم بوحدات المخطط. أضف العرض المقاس بالمتر في width_m. يمكن تعديل المعالم بعد الاستيراد.',
'Width sets the line weight on the map. Use width_m for a measured width in metres. You can edit the features after importing.')) ?></p>
</details>
<label><?= e(L('اختر ملفاً أو أكثر','Choose one or more files')) ?>
<input type="file" name="files[]" accept=".json,.pdf,.zip,application/json,application/pdf,application/zip" multiple required>
<span class="hint"><?= e(L('حتى 12 ملفاً و5 ميغابايت إجمالاً. ملف JSON حتى 512 كيلوبايت.', 'Up to 12 files and 5 MB total. JSON up to 512 KB.')) ?></span></label>
<button type="submit" class="btn block"><?= icon('garden') ?><?= e(L('معاينة المخطط','Preview farm plan')) ?></button>
<p class="muted small"><?= e(L('يقرأ بيدار الملفات مباشرة دون إرسالها إلى خدمة ذكاء اصطناعي. تُدمج السجلات المتطابقة مرة واحدة.',
    'Bidar reads these files privately without sending them to an AI service. Matching plants are counted once.')) ?></p>
</form>
