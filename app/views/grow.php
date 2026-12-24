<?php /** "What do you grow?": the first thing a new member is asked. */ $first = $back === '/'; ?>
<?php if (!$first): ?><div class="stack solo"><?php endif; ?>
<form method="post" action="<?= e(url('/my-crops')) ?>" class="form"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
<div class="group"><<?= $first ? 'h2' : 'h1' ?>><?= e(L('ماذا تزرع؟', 'What do you grow?')) ?></<?= $first ? 'h2' : 'h1' ?>><p class="muted"><?= e(L('اختر نباتاتك لتظهر لك مهامها ونصائحها كل يوم. تضيف العدد والتفاصيل لاحقاً متى شئت.', 'Pick your plants to see their tasks and advice each day. Add quantities and details later, whenever you like.')) ?></p></div>
<?= crop_picker('crops[]', array_values(array_diff(array_keys(crops()), ['other'])), $mine, L('اختر كل ما ينطبق', 'Choose all that apply'), 'checkbox') ?>
<button class="btn block" type="submit"><?= e($first ? L('أظهر مهامي', 'Show my tasks') : t('save')) ?></button>
</form>
<?php if (!$first): ?></div><?php endif; ?>
