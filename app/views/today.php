<?php /** Today: urgent alert, work due, replies and diagnoses, then one tip. */
$greet = (int)date('G') < 12 ? L('صباح الخير، %s', 'Good morning, %s') : L('مساء الخير، %s', 'Good evening, %s'); ?>
<div class="stack solo">
<div class="pagehead"><h1><?= e(sprintf($greet, first_name((string)$u['name']))) ?></h1><p><?= e(fmt_date(now())) ?></p></div>
<?= garden_switcher($garden) ?>
<?php foreach (array_slice($alerts, 0, 2) as $a): ?>
<a class="alertcard" href="<?= e(url('/alerts')) ?>"><span class="k"><?= icon($a['kind'] === 'weather' ? 'warn' : 'megaphone') ?><?= e(($a['kind'] === 'weather' ? L('تنبيه طقس', 'Weather alert') : L('تنبيه رسمي', 'Official alert')) . ($a['wilayat'] !== '' ? ' · ' . wilayat_name($a['wilayat']) : '')) ?></span><strong><?= post_text('alert.title',(int)$a['id'],pick($a,'title')) ?></strong><?php if (pick($a, 'body') !== ''): ?><span><?= post_text('alert.body',(int)$a['id'],pick($a,'body'),false,160) ?></span><?php endif; ?></a>
<?php endforeach; ?>
<?= garden_local_card($garden) ?>
<?= view('chat_link') ?>
<?php if (!$plants): ?>
<?= view('grow', ['mine' => [], 'back' => '/']) ?>
<?php else: ?>
<section aria-labelledby="due">
<h2 id="due"><?= e($work['due'] ? L('ما عليك فعله', 'What needs doing') : L('لا شيء مستحق اليوم', 'Nothing is due today')) ?></h2>
<?php if (!$work['due']): ?><p class="muted"><?= e(L('نباتاتك على ما يرام في القائمة. جولة قصيرة بينها تكشف المشكلات مبكراً.', 'Your list is clear. A short walk among your plants still catches problems early.')) ?></p>
<?php if ($read): ?><div class="lc"><a href="<?= e(url('/library/' . $read['slug'])) ?>"><span class="ico"><?= crop_art($read['crop']) ?></span><span class="grow"><b><?= e(L($read['name_ar'], $read['name_en'])) ?></b><span class="sub"><?= e(L('تعرّف على علاماتها', 'Learn the signs')) ?></span></span><span class="end"><?= icon('chev') ?></span></a></div><?php endif; ?><?php endif; ?>
<div class="tasks"><?php foreach (array_slice($work['due'], 0, 4) as $t) echo task_html($t, '/'); ?></div>
<?php if (count($work['due']) > 4): ?><details class="more"><summary><?= e(sprintf(L('أظهر %d أخرى', 'Show %d more'), count($work['due']) - 4)) ?></summary><div class="tasks"><?php foreach (array_slice($work['due'], 4) as $t) echo task_html($t, '/'); ?></div></details><?php endif; ?>
<?php if ($work['later']): ?><details class="more"><summary><?= e(L('الأيام القادمة', 'Coming up') . ' (' . count($work['later']) . ')') ?></summary><div class="tasks"><?php foreach ($work['later'] as $t) echo task_html($t, '/'); ?></div></details><?php endif; ?>
<?php if ($work['done']): ?><details class="more"><summary><?= e(L('أُنجزت', 'Done') . ' (' . count($work['done']) . ')') ?></summary><div class="tasks"><?php foreach ($work['done'] as $t) echo task_html($t, '/', true); ?></div></details><?php endif; ?>
</section>
<?php endif; ?>
<?php if ($news): ?><section><?= sh(L('ردود ومستجدات', 'Replies and updates'), '/notifications') ?>
<div class="lc"><?php foreach (notification_posts($news,true) as $n): ?><a href="<?= e(url($n['link'] !== '' ? $n['link'] : '/notifications')) ?>"><span class="ico"><?= icon(['heal' => 'cam', 'market' => 'store', 'care' => 'palm'][$n['type']] ?? 'chat') ?></span><span class="grow"><b dir="auto"><?= $n['title_html'] ?></b><span class="sub"><?= e(ago((int)$n['created_at'])) ?></span></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div></section><?php endif; ?>
<?php if ($checks): ?><section><?= sh(L('فحوص بانتظار خبير', 'Photo checks with an expert'), '/heal/mine') ?>
<div class="lc"><?php foreach ($checks as $d): ?><a href="<?= e(url('/heal/' . $d['id'])) ?>"><span class="ico"><?= crop_art($d['crop']) ?></span><span class="grow"><b><?= e(crop_name($d['crop'])) ?></b><span class="sub"><?= e(L('أُرسل', 'Sent') . ' ' . ago((int)$d['created_at'])) ?></span></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div></section><?php endif; ?>
<a class="healcard" href="<?= e(url('/heal')) ?>"><?= icon('cam') ?><span><strong><?= e(L('نبتة تبدو مريضة؟', 'A plant looks unwell?')) ?></strong><small><?= e(L('صوّرها واعرف السبب المحتمل وما تفعله الآن', 'Photograph it to see the likely cause and what to do now')) ?></small></span></a>
<?php if ($plants): ?><section><?= sh(L('نباتاتي', 'My plants'), '/garden') ?>
<div class="mycrops"><?php foreach (array_slice(plants_by_type($plants), 0, 10) as $p): ?><a href="<?= e(url('/garden/plant/' . $p['id'])) ?>"><span><?= plant_art($p) ?></span><span dir="auto"><?= e(plant_name($p)) ?></span><?php if ($p['plant_ref'] !== plant_name($p)): ?><bdi><?= e($p['plant_ref']) ?></bdi><?php endif; ?></a><?php endforeach; ?><a class="add" href="<?= e(url('/garden/plants?add=1')) ?>"><span><?= icon('plus') ?></span><?= e(L('أضف نبتة', 'Add a plant')) ?></a></div></section><?php endif; ?>
<?php if ($tip !== ''): ?><section class="tip"><h2><?= e(L('نصيحة الموسم', 'Seasonal tip')) ?></h2><p><?= e($tip) ?></p></section><?php endif; ?>
<?php if ($answers): ?><section><?= sh($mine ? L('إجابات عن محاصيلك', 'Answers about your crops') : L('أحدث الإجابات', 'Latest answers'), '/questions') ?><div><?php foreach ($answers as $r) echo q_row($r); ?></div></section><?php endif; ?>
</div>
