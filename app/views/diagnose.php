<?php /** Diagnose: photo, then plant. Works as one page without JavaScript. */ ?>
<div class="solo stack">
<ol class="stepline" aria-label="<?= e(L('الخطوات', 'Steps')) ?>"><li class="on"><?= e(L('1. الصورة', '1. Photo')) ?></li><li><?= e(L('2. النبتة', '2. Plant')) ?></li><li><?= e(L('3. النتيجة', '3. Result')) ?></li></ol>
<?= errs($err) ?>
<form method="post" enctype="multipart/form-data" class="form" action="<?= e(url('/heal')) ?>" data-steps="<?= $kept ? 1 : 0 ?>" data-send data-wait="<?= e($u ? ($canAssess ? L('نفحص الصورة…', 'Checking the photo…') : L('نرسلها إلى الخبراء…', 'Sending to the experts…')) : L('نحفظ صورتك…', 'Keeping your photo…')) ?>" data-wait-note="<?= e($u && $canAssess ? L('يستغرق هذا عادة أقل من دقيقة. أبقِ الصفحة مفتوحة.', 'This usually takes under a minute. Keep this page open.') : '') ?>"><?= csrf_field() ?>
<section class="group" data-step>
<h1><?= e(L('صوّر الجزء المصاب', 'Photograph the affected part')) ?></h1>
<div class="lens"><?= icon('cam') ?><?= photo_picker('heal', 4, false) ?></div>
<ul class="tips"><li><?= e(L('اقترب من الورقة أو الثمرة المصابة، وفي ضوء النهار.', 'Get close to the affected leaf or fruit, in daylight.')) ?></li><li><?= e(L('صورة واحدة واضحة تكفي. أضف صورة للنبتة كاملة إن أمكن.', 'One sharp photo is enough. Add one of the whole plant if you can.')) ?></li></ul>
<button class="btn block" type="button" data-next hidden><?= e(L('التالي: اختر النبتة', 'Next: choose the plant')) ?></button>
</section>
<section class="group" data-step>
<h2><?= e(L('ما النبتة؟', 'Which plant is it?')) ?></h2>
<?php if ($plants): ?><fieldset class="croppick"><legend><?= e(L('من نباتاتي', 'From My plants')) ?></legend><?php foreach ($plants as $p): ?><label><input type="radio" name="what" value="p<?= (int)$p['id'] ?>"<?= $what === 'p' . $p['id'] ? ' checked' : '' ?> required data-crop="<?= e($p['crop']) ?>" data-variety="<?= e($p['variety']??'') ?>"><span class="tile" dir="auto"><?= plant_art($p) ?><?= e(plant_name($p)) ?><?php if ($p['plant_ref'] !== plant_name($p)): ?><bdi><?= e($p['plant_ref']) ?></bdi><?php endif; ?></span></label><?php endforeach; ?><?= crop_more() ?></fieldset><?php endif; ?>
<fieldset class="croppick"><legend><?= e($plants ? L('أو نبتة أخرى', 'Or another plant') : L('اختر المحصول', 'Choose the crop')) ?></legend><?php foreach (array_diff(array_keys(crops()), ['bee']) as $k): ?><label><input type="radio" name="what" value="<?= e($k) ?>"<?= $what === $k ? ' checked' : '' ?> required><span class="tile"><?= crop_art($k) ?><?= e(crop_name($k)) ?></span></label><?php endforeach; ?><?= crop_more() ?></fieldset>
<?= variety_picker($crop, $chosenVariety) ?>
<label><span><?= e(L('ماذا لاحظت، ومنذ متى؟', 'What did you notice, and since when?')) ?> <span class="optional"><?= e(L('(اختياري)', '(optional)')) ?></span></span><textarea name="note" rows="3" maxlength="1000"><?= e($note) ?></textarea></label>
<?php if ($canAssess): ?>
<fieldset class="group">
<legend><?= e(L('كيف تريد فحص الصورة؟', 'How would you like to check the photo?')) ?></legend>
<label class="check"><input type="radio" name="consent" value="1" required><span><?= e(L('شارك الصور والمحصول وملاحظتي مع شركائنا في معالجة البيانات بالذكاء الاصطناعي للحصول على اقتراح أولي.', 'Share the photos, crop and my note with our AI processing partners for an initial suggestion.')) ?> <?= e(L('يشمل الصنف المختار إن كان معروفاً.','Includes the selected variety, if known.')) ?></span></label>
<label class="check"><input type="radio" name="consent" value="0" required><span><?= e(L('أرسل الصور إلى خبراء بيدار للمراجعة فقط.', 'Send the photos to Bidar experts only.')) ?></span></label>
</fieldset>
<?php elseif ($u): ?><input type="hidden" name="consent" value="0"><?php endif; ?>
<button class="btn block" type="submit"><?= icon('cam') ?><?= e(!$u ? L('احفظ الصورة وسجّل الدخول', 'Keep the photo and sign in') : ($canAssess ? L('افحص الصورة', 'Check the photo') : L('أرسلها إلى الخبراء', 'Send to the experts'))) ?></button>
<p class="muted small"><?= e(!$u ? L('الحساب مجاني. ستعود إلى هنا وصورتك محفوظة.', 'An account is free. You will come back here with your photo kept.') : ($canAssess ? L('النتيجة اقتراح من الذكاء الاصطناعي وقد تخطئ. يمكنك طلب تأكيد خبير.', 'The result is an AI suggestion and can be wrong. You can ask an expert to confirm it.') : L('المساعد الذكي غير مفعّل بعد: ستُرسل صورتك إلى خبرائنا للمراجعة.', 'The AI helper is not connected yet: your photo goes to our experts for review.'))) ?></p>
<button class="link" type="button" data-prev hidden><?= e(L('عد إلى الصورة', 'Back to the photo')) ?></button>
</section>
</form>
<section><h2><?= e(L('لا توجد لديك صورة؟', 'No photo?')) ?></h2>
<form class="sbox" action="<?= e(url('/library')) ?>" method="get"><?= icon('search') ?><input name="s" placeholder="<?= e(L('ابحث بالأعراض', 'Search by symptom')) ?>" aria-label="<?= e(L('ما الأعراض التي لاحظتها؟', 'What symptoms do you see?')) ?>"><button type="submit"><?= e(t('search')) ?></button></form>
<div class="cta"><?php if ($u): ?><a class="link" href="<?= e(url('/heal/mine')) ?>"><?= e(L('فحوصي السابقة', 'My past checks')) ?></a><?php endif; ?><a class="link" href="<?= e(url('/heal/treatments')) ?>"><?= e(L('كيف نرتب خيارات العلاج', 'How we order treatments')) ?></a><a class="link" href="<?= e(url('/heal/shops')) ?>"><?= e(L('محلات مرخصة', 'Licensed shops')) ?></a></div></section>
</div>
