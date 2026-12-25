<div class="stack">
<?= community_top('questions') ?>
<div class="head"><span class="muted small"><?= e(L('هل تحتاج إلى استشارة خاصة؟', 'Need one-to-one advice?')) ?></span>
<a class="btn ghost small" href="<?= e(url('/experts')) ?>"><?= icon('calendar') ?><?= e(L('احجز مع خبير', 'Book an expert')) ?></a></div>
<div class="split"><div class="stack">
<form class="sbox" method="get"><?= icon('search') ?><input type="search" name="s" value="<?= e($s) ?>" placeholder="<?= e(L('ابحث في الأسئلة', 'Search questions')) ?>" aria-label="<?= e(L('ابحث في الأسئلة', 'Search questions')) ?>"><?php foreach (['crop' => $crop, 'tag' => $tag, 'w' => $w] as $k => $vv) if ($vv !== '') echo '<input type="hidden" name="' . $k . '" value="' . e($vv) . '">'; ?><button type="submit"><?= e(t('search')) ?></button></form>
<nav class="pills" aria-label="<?= e(t('f_crop')) ?>"><a href="<?= e(url('/questions')) ?>" class="<?= !$filtered ? 'on' : '' ?>"><?= e(t('all')) ?></a><a href="<?= e(url('/questions?waiting=1')) ?>" class="<?= $waiting ? 'on' : '' ?>"><?= e(L('بلا إجابة', 'Unanswered')) ?></a><?php foreach ($quick as $c): ?><a href="<?= e(url('/questions?crop=' . $c)) ?>" class="<?= $crop === $c ? 'on' : '' ?>"><?= e(crop_name($c)) ?></a><?php endforeach; ?></nav>
<details class="more"<?= ($tag || $w) ? ' open' : '' ?>><summary><?= e(L('تصفية أدق', 'More filters')) ?></summary><form method="get" class="form"><input type="hidden" name="s" value="<?= e($s) ?>"><div class="row2">
<label><?= e(t('f_crop')) ?><select name="crop"><option value=""><?= e(t('all_crops')) ?></option><?= opts(crops(), $crop) ?></select></label>
<label><?= e(L('الموضوع', 'Topic')) ?><select name="tag"><option value=""><?= e(L('كل المواضيع', 'All topics')) ?></option><?= opts2(q_tags(), $tag) ?></select></label>
<label><?= e(t('f_wilayat')) ?><select name="w"><option value=""><?= e(t('all_wilayats')) ?></option><?= opts(wilayats(), $w) ?></select></label></div>
<label class="filter-check"><input type="checkbox" name="waiting" value="1" <?= $waiting ? 'checked' : '' ?>><?= e(L('بلا إجابة فقط', 'Unanswered only')) ?></label><button class="btn small" type="submit"><?= e(t('filter')) ?></button></form></details>
<?php if (!$rows): ?><?= $filtered ? empty_state(L('لا أسئلة تطابق بحثك.', 'No questions match your search.'), '/questions', L('أظهر كل الأسئلة', 'Show all questions')) : empty_state(t('no_questions'), '/ask', t('ask_new'), 'people') ?>
<?php else: ?><div><?php foreach ($rows as $r) echo forum_row($r); ?></div><?php endif; ?>
<?= $pager ?>
</div>
<aside class="stack deskonly"><?php if ($wait): ?><section><h2><?= e(L('تنتظر من يساعد', 'Waiting for help')) ?></h2><div><?php foreach ($wait as $r) echo q_row($r); ?></div></section><?php endif; ?><?php if ($experts): ?><section><?= sh(L('الخبراء', 'Experts'), '/experts') ?><div class="lc"><?php foreach ($experts as $x) echo expert_row($x); ?></div></section><?php endif; ?></aside>
</div></div>
