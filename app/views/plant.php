<?php /** One plant: next work, three actions, details and history. */ $id = (int)$p['id']; $back = '/garden/plant/' . $id; $care = isset(page_crops()[$p['crop']]); ?>
<div class="split lead-aside">
<aside class="deskonly"><div class="list"><?= plant_cards($plants, $id) ?><a class="btn ghost" href="<?= e(url('/garden/plants?add=1')) ?>"><?= icon('plus') ?><?= e(L('أضف نبتة', 'Add a plant')) ?></a></div></aside>
<div class="stack garden-page">
<?= garden_switcher((int)$p['user_id']) ?>
<div class="planthead"><span class="disc"><?= plant_art($p) ?></span><div><h1 dir="auto"><?= e(plant_name($p)) ?></h1><p class="muted"><?= e(implode(' · ', array_filter([$p['plant_ref'] !== plant_name($p) ? $p['plant_ref'] : '', $p['crop'] !== '' && plant_name($p) !== crop_name($p['crop']) ? crop_name($p['crop']) : '', plants_text((int)$p['qty']), $p['place']]))) ?></p></div></div>
<?= variety_tip($p) ?>
<nav class="three" aria-label="<?= e(L('إجراءات', 'Actions')) ?>"><a href="<?= e(url('/heal?plant=' . $id)) ?>"><?= icon('cam') ?><?= e(L('افحص مشكلة', 'Check a problem')) ?></a><a href="#record"><?= icon('note') ?><?= e(L('سجّل عملاً', 'Record something')) ?></a><a href="<?= e(url('/ask?plant=' . $id)) ?>"><?= icon('chat') ?><?= e(L('اسأل سؤالاً', 'Ask a question')) ?></a></nav>
<?= garden_local_card((int)$p['user_id'],'compact',$conditions) ?>
<?php $check=weather_watering_note($conditions,$p['irrigation'] ?? ''); ?>
<section><h2><?= e($work['due'] ? L('ما تحتاجه الآن', 'What it needs now') : L('لا مهام مستحقة لها الآن', 'Nothing due for it now')) ?></h2>
<div class="tasks"><?php foreach ($work['due'] as $t) echo task_html($t, $back); ?></div>
<?php if ($check): ?><p><?= e($check) ?></p><?php elseif ($rhythm): ?><p><strong><?= e(L('الري هذا الشهر:', 'Watering this month:')) ?></strong> <?= e(L($rhythm[0], $rhythm[1])) ?></p><?php endif; ?>
<?php if ($work['later'] || $work['done']): ?><details class="more"><summary><?= e(L('القادمة والمنجزة', 'Coming up and done')) ?></summary><div class="tasks"><?php foreach ($work['later'] as $t) echo task_html($t, $back); foreach ($work['done'] as $t) echo task_html($t, $back, true); ?></div></details><?php endif; ?>
<?php if ($care): ?><div class="cta"><a class="link" href="<?= e(url('/crops/' . $p['crop'] . (plant_variety($p)?'?variety='.rawurlencode($p['variety']):''))) ?>"><?= e(sprintf(L('دليل %s', '%s guide'), crop_name($p['crop']))) ?></a><a class="link" href="<?= e(url('/library?crop=' . $p['crop'])) ?>"><?= e(L('آفاتها وأمراضها', 'Its pests and diseases')) ?></a><a class="link" href="<?= e(url('/market?s=' . rawurlencode(crop_name($p['crop'])))) ?>"><?= e(L('في السوق', 'In the market')) ?></a></div><?php endif; ?></section>
<?php if (plant_display_crop($p)!=='bee'): ?>
<a class="link" href="<?= e(url('/garden/harvest?plant='.$id)) ?>"><?= icon('palm') ?><?= e(harvest_title()) ?></a>
<?php endif; ?>
<section class="card" id="record"><h2><?= e(L('سجّل عملاً أو ملاحظة', 'Record work or a note')) ?></h2>
<form class="form" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="log">
<fieldset class="chips"><legend class="sr"><?= e(L('ماذا فعلت؟', 'What did you do?')) ?></legend><?php foreach (log_kinds() as $k => $n): ?><label class="chipopt"><input type="radio" name="kind" value="<?= $k ?>" required><span><?= e($n) ?></span></label><?php endforeach; ?></fieldset>
<div class="row2"><label><?= e(L('اليوم', 'Day')) ?><input type="date" name="day" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></label><label><span><?= e(L('ملاحظة', 'Note')) ?> <span class="optional"><?= e(L('(اختياري)', '(optional)')) ?></span></span><input name="note" maxlength="1000"></label></div>
<button class="btn" type="submit"><?= e(t('save')) ?></button></form></section>
<section><div class="sh"><h2><?= e(L('التفاصيل', 'Details')) ?></h2><a href="<?= e(url('/garden/plants?edit=' . $id)) ?>"><?= e(L('تعديل', 'Edit')) ?></a></div>
<dl class="facts"><?php foreach (plant_facts($p) as $k => $v): ?><div><dt><?= e($k) ?></dt><dd dir="auto"><?= e($v) ?></dd></div><?php endforeach; ?></dl>
<?php if ((string)$p['notes'] !== ''): ?><p dir="auto"><?= nl2br(e($p['notes'])) ?></p><?php endif; ?>
<?php if ($lab): ?><p class="small"><a href="<?= e(url('/garden/lab')) ?>"><?= e(L('آخر تحليل للتربة أو الماء', 'Latest soil or water test')) ?></a> · <?= e(fmt_date((int)strtotime($lab['measured']))) ?></p><?php endif; ?></section>
<section><h2><?= e(L('ما حدث', 'History')) ?></h2><ol class="timeline"><?php foreach ($history as [$ts, $kind, $text, $href, $log]): ?><li><time datetime="<?= date('Y-m-d', $ts) ?>"><?= e(fmt_date($ts)) ?></time><b><?= e($kind) ?></b><?php if ($text !== ''): ?> · <?= $href !== '' ? '<a href="' . e(url($href)) . '" dir="auto">' . (preg_match('~^/questions/([0-9]+)$~D',$href,$match) ? post_text('q.title',(int)$match[1],$text) : e($text)) . '</a>' : '<span dir="auto">' . e($text) . '</span>' ?><?php endif; ?>
<?php if ($log): ?><form method="post" data-confirm="<?= e(t('confirm_delete')) ?>"><?= csrf_field() ?><input type="hidden" name="act" value="unlog"><input type="hidden" name="id" value="<?= $log ?>"><button class="link danger" type="submit"><?= e(t('delete')) ?></button></form><?php endif; ?></li><?php endforeach; ?></ol></section>
</div></div>
