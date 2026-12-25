<?php /** Ask: a photo and one sentence first; the rest is optional. */ ?>
<div class="solo stack">
<div class="pagehead"><h1><?= e($v['group'] !== '' ? L('منشور جديد', 'New post') : L('اسأل سؤالاً', 'Ask a question')) ?></h1></div>
<?= errs($err) ?>
<form method="post" enctype="multipart/form-data" class="form" action="<?= e(url('/ask')) ?>" data-send data-draft="ask-<?= (int)$garden ?>-<?= (int)($plant['id'] ?? 0) ?>"><?= csrf_field() ?>
<?php if ($v['group'] !== ''): ?><input type="hidden" name="group" value="<?= e($v['group']) ?>"><?php endif; ?><input type="hidden" name="plant" value="<?= (int)($plant['id'] ?? 0) ?>">
<div class="field"><span><?= e(L('صورة تساعد من يجيبك', 'A photo helps people answer')) ?></span><?= photo_picker('ask', 4) ?></div>
<label><?= e(L('سؤالك في جملة واحدة', 'Your question in one sentence')) ?><input name="title"<?= fattr('title', $err) ?> value="<?= e($v['title']) ?>" required minlength="5" maxlength="160" data-similar="<?= e(url('/ask/similar')) ?>" placeholder="<?= e(L('مثال: لماذا تصفرّ أوراق الليمون؟', 'For example: why are my lime leaves turning yellow?')) ?>"><?= ferr('title', $err) ?></label>
<div class="similar" id="similar" role="status" hidden></div>
<label><?= e(L('ماذا لاحظت؟ منذ متى؟ وماذا جرّبت؟', 'What did you notice? Since when? What have you tried?')) ?><textarea name="body"<?= fattr('body', $err) ?> rows="4" required minlength="10" maxlength="5000"><?= e($v['body']) ?></textarea><?= ferr('body', $err) ?></label>
<?php if ($plant): ?><input type="hidden" name="crop" value="<?= e($plant['crop'] ?: 'other') ?>">
<div class="card"><p><strong dir="auto"><?= e(plant_name($plant)) ?></strong></p><label class="check"><input type="checkbox" name="share_plant" value="1" checked><span><?= e(L('أظهر هذه التفاصيل مع السؤال:', 'Show these details with the question:')) ?> <?= e(implode(' · ', array_map(fn($k, $x) => $k . ': ' . $x, array_keys($facts), $facts))) ?></span></label></div>
<?php else: ?><div<?= fattr('crop', $err) ?>><?= crop_picker('crop', array_keys(crops()), [$v['crop']], t('f_crop'), 'radio', true) ?><?= ferr('crop', $err) ?></div><?php endif; ?>
<details class="card"<?= $v['tag'] !== '' ? ' open' : '' ?>><summary><?= e(L('الموضوع والولاية وتقرير المختبر (اختياري)', 'Topic, wilayat and lab report (optional)')) ?></summary><div class="form"><div class="row2">
<label><?= e(L('الموضوع', 'Topic')) ?><select name="tag"><option value=""><?= e(L('غير محدد', 'Not set')) ?></option><?= opts2(q_tags(), $v['tag']) ?></select></label>
<label><?= e(t('f_wilayat')) ?><select name="wilayat"><option value=""><?= e(L('لا تُظهر ولايتي', 'Do not show my wilayat')) ?></option><?= opts(wilayats(), $v['wilayat']) ?></select></label></div>
<label><?= e(L('تقرير مختبر (صورة أو PDF)', 'Lab report (photo or PDF)')) ?><input type="file" name="lab" accept="image/jpeg,image/png,application/pdf"><span class="hint"><?= e(L('سيظهر التقرير للجميع. احذف الاسم ورقم الهاتف منه أولاً.', 'The report will be public. Remove your name and phone number first.')) ?></span></label></div></details>
<?= post_translation_notice() ?>
<button class="btn block" type="submit"><?= e($v['group'] !== '' ? L('انشر في المجموعة', 'Post to the group') : t('post_question')) ?></button>
<p class="muted small"><?= e(t('no_doses_note')) ?></p>
</form></div>
