<?php /** Add or edit a plant. Crop and quantity are enough. */ $id = (int)($r['id'] ?? 0); $v = fn(string $k) => (string)($r[$k] ?? ''); ?>
<form class="form solo" method="post" action="<?= e(url('/garden/plants')) ?>"><?= csrf_field() ?><input type="hidden" name="act" value="plant"><input type="hidden" name="id" value="<?= $id ?>">
<h1><?= e($id ? L('تعديل', 'Edit') . ' · ' . plant_name($r) : L('أضف نبتة', 'Add a plant')) ?></h1>
<?= crop_picker('crop', array_keys(crops()), [$v('crop') !== '' ? $v('crop') : ($id ? 'other' : '')], L('ما النبتة؟', 'Which plant?'), 'radio', true) ?>
<?= variety_picker($v('crop'),$v('variety')) ?>
<label><span><?= e(L('الاسم', 'Name')) ?> <span class="optional"><?= e(L('(يلزم لنبتة «أخرى»)', '(needed for “Other”)')) ?></span></span><input name="<?= plant_name_field() ?>" value="<?= e($v(plant_name_field())) ?>" maxlength="120" placeholder="<?= e(L('مثال: نخيل البوابة', 'For example: gate palms')) ?>"></label>
<label><?= e(L('كم عددها؟', 'How many?')) ?><input type="number" inputmode="numeric" name="qty" value="<?= $id ? (int)$r['qty'] : 1 ?>" min="0" max="100000" required></label>
<details class="card"<?= $id ? ' open' : '' ?>><summary><?= e(L('تفاصيل أكثر (اختياري)', 'More details (optional)')) ?></summary>
<div class="form">
<div class="row2">
<label><?= e(L('العمر', 'Age')) ?><select name="age_band"><option value=""><?= e(L('غير معروف', 'Not known')) ?></option><?= opts2(ages(), $v('age_band')) ?></select></label>
<label><?= e(L('العمر بالضبط أو سنة الزراعة', 'Exact age or planting year')) ?><input name="age" value="<?= e($v('age')) ?>" maxlength="40"></label>
<label><?= e(L('طريقة الري', 'Irrigation')) ?><select name="irrigation"><option value=""><?= e(L('غير محدد', 'Not set')) ?></option><?= opts2(irrigations(), $v('irrigation')) ?></select></label>
<label><?= e(L('مصدر الماء', 'Water source')) ?><select name="water"><option value=""><?= e(L('غير محدد', 'Not set')) ?></option><?= opts2(waters(), $v('water')) ?></select></label>
<label><?= e(L('المكان في الحديقة', 'Place in the garden')) ?><input name="place" value="<?= e($v('place')) ?>" maxlength="120"></label>
<?php $group = farm_group_info($r); ?>
<label><?= e(garden_words('Plant water needs group', 'مجموعة الاحتياج المائي')) ?><input name="irrigation_group" dir="auto" value="<?= e($group['group']) ?>" maxlength="120">
<?php if ($group['source']==='suggested'): ?><span class="hint"><?= e(L('اقتراح حسب النوع. يمكنك تعديله.', 'Suggested from plant type. Edit if needed.')) ?></span><?php endif; ?></label>
</div>
<label><?= e(L('ملاحظات', 'Notes')) ?><textarea name="notes" rows="3" maxlength="2000"><?= e($v('notes')) ?></textarea></label>
<details class="more"><summary><?= e(L('رمز النبتة وأسماء لورقة عامل الحديقة', 'Plant ID and names for the gardener’s sheet')) ?></summary><div class="row2">
<label><?= e(garden_words('Plant ID / position', 'رمز النبات أو موقعه')) ?><input name="plant_ref" value="<?= e($v('plant_ref')) ?>" maxlength="60"></label>
<?php if (plant_name_field() !== 'name_en'): ?><label>Plant name (English)<input name="name_en" dir="ltr" value="<?= e($v('name_en')) ?>" maxlength="120"></label><?php endif; if (plant_name_field() !== 'name_ar'): ?><label>اسم النبات (العربية)<input name="name_ar" dir="rtl" value="<?= e($v('name_ar')) ?>" maxlength="120"></label><?php endif; ?>
<?php if (plant_name_field() !== 'name_bn'): ?><label>গাছের নাম (বাংলা)<input name="name_bn" lang="bn" value="<?= e($v('name_bn')) ?>" maxlength="120"></label><?php endif; ?></div></details>
</div></details>
<button class="btn block" type="submit"><?= e($id ? t('save') : L('أضف إلى نباتاتي', 'Add to My plants')) ?></button>
</form>
<?php if ($id): ?><form class="solo center" method="post" action="<?= e(url('/garden/plants')) ?>" data-confirm="<?= e(L('حذف هذه النبتة وسجلها؟ لا يمكن التراجع.', 'Delete this plant and its history? This cannot be undone.')) ?>"><?= csrf_field() ?><input type="hidden" name="act" value="delete_plant"><input type="hidden" name="id" value="<?= $id ?>"><button class="link danger" type="submit"><?= e(L('احذف هذه النبتة', 'Delete this plant')) ?></button></form><?php endif; ?>
