<?php /** Crop guide: what now, what to look for, then general reading. */ ?>
<div class="stack">
<div class="crophead"><span class="disc"><?= botanical($slug) ?></span><div><h1><?= e($name) ?></h1><p><?= e(crop_subtitle($slug)) ?></p></div></div>
<div class="split"><div class="stack">
<?php if (isset($secs['profile'])): ?><section class="card"><h2><?= e(sec_names()['profile']) ?></h2><?= guidance_html($secs['profile'],'body') ?><?= knowledge_source($secs['profile']['meta']) ?></section><?php endif; ?>
<?php $selected=qs('variety');
    if (!isset(crop_varieties($slug)[$selected])) $selected='';
    if (crop_varieties($slug)):
?>
<form method="get" class="card" data-guide-variety>
<?= variety_picker($slug,$selected,true) ?>
<noscript><button class="btn small" type="submit"><?= e(L('عرض النصيحة','View advice')) ?></button></noscript>
</form>
<?php endif; ?>
<section><?= sh($hasCalendar ? sprintf(L('ما العمل في %s', 'What to do in %s'), month_name((int)date('n'))) : L('في حديقتي','In my garden'), $hasCalendar?'/care?crop=' . $slug:'', L('السنة كاملة', 'Whole year')) ?>
<?php if ($mine): ?><div class="tasks"><?php foreach ($work['due'] as $t) if ($t['crop'] === $slug) echo task_html($t, '/crops/' . $slug); foreach ($work['done'] as $t) if ($t['crop'] === $slug) echo task_html($t, '/crops/' . $slug, true); ?></div>
<?php elseif ($tasks): ?><div class="lc"><?php foreach ($tasks as $t): ?><div><span class="ico"><?= icon(type_icon($t['type'])) ?></span><span class="grow"><?= e($t['text']) ?></span></div><?php endforeach; ?></div>
<?php else: ?><p class="muted"><?= e($hasCalendar?L('لا مهام خاصة هذا الشهر.', 'No special tasks this month.'):L('لم يُنشر بعد تقويم شهري لهذا النوع.','A monthly calendar for this species is not yet available.')) ?></p><?php endif; ?>
<?php if (!$mine): ?><form method="post" action="<?= e(url('/my-crops')) ?>"><?= csrf_field() ?><input type="hidden" name="from_guide" value="1"><input type="hidden" name="variety" data-add-variety value="<?= e($selected??'') ?>"><input type="hidden" name="toggle" value="<?= e($slug) ?>"><input type="hidden" name="back" value="/crops/<?= e($slug) ?>"><button class="btn ghost" type="submit"><?= icon('plus') ?><?= e(L('أضفه إلى نباتاتي ليذكّرني بيدار', 'Add to My plants so Bidar reminds me')) ?></button></form><?php endif; ?></section>
<section><?= sh(L('مشكلات شائعة', 'Common problems'), '/library?crop=' . $slug, L('المكتبة', 'Library')) ?>
<?php $pics = array_filter($lib, fn($r) => first_photo('LB', (int)$r['id']) !== null); $plain = array_diff_key($lib, $pics); ?>
<?php if ($pics): ?><div class="pests"><?php foreach ($pics as $r): ?><a href="<?= e(url('/library/' . $r['slug'])) ?>"><span class="ph"><img src="<?= e(first_photo('LB', (int)$r['id'])) ?>" alt="" loading="lazy"></span><?= e(L($r['name_ar'], $r['name_en'])) ?></a><?php endforeach; ?></div><?php endif; ?>
<?php if ($plain): ?><div class="lc"><?php foreach ($plain as $r): ?><a href="<?= e(url('/library/' . $r['slug'])) ?>"><span class="grow"><b><?= e(L($r['name_ar'], $r['name_en'])) ?></b><span class="sub"><?= e(clip(pick($r, 'symptoms'), 90)) ?></span></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div><?php endif; ?>
<a class="healcard" data-heal-variety href="<?= e(url('/heal?crop=' . $slug . ($selected!==''?'&variety='.rawurlencode($selected):''))) ?>"><?= icon('cam') ?><span><strong><?= e(L('ترى علامة غريبة؟', 'See something unusual?')) ?></strong><small><?= e(L('صوّرها واعرف السبب المحتمل', 'Photograph it to see the likely cause')) ?></small></span></a></section>
<section><h2><?= e(L('دليل العناية', 'Care guide')) ?></h2><?= trust($reviewed ? 'editorial' : 'draft', $reviewed ? implode('، ', array_unique($reviewers)) : L('لم يراجعه خبير بعد', 'not yet reviewed')) ?>
<?php foreach (sec_names() as $k => $title): if ($k==='profile' || empty($secs[$k])) continue; ?><details class="card"><summary><?= e($title) ?></summary><div class="prose"><?= guidance_html($secs[$k], 'body') ?><?= knowledge_source($secs[$k]['meta']) ?></div></details><?php endforeach; ?>
<?php if (!$reviewed): ?><p class="muted small"><?= e(L('اسأل خبيراً قبل أي تسميد أو علاج. بيدار لا يعطي جرعات.', 'Ask an expert before feeding or treating. Bidar gives no doses.')) ?></p><?php endif; ?>
<a class="link" href="<?= e(url('/soil?crop=' . $slug)) ?>"><?= e(L('لديك تحليل تربة أو ماء؟ نشرحه لك', 'Have a soil or water test? We explain it')) ?></a></section>
</div>
<aside class="stack">
<nav class="card stack"><h2><?= e(L('الأبحاث والبروتوكولات','Research & protocols')) ?></h2>
<?php $filter=$slug==='date'?'crop=date':'s='.rawurlencode($name); ?>
<a class="link" href="<?= e(url('/research?'.$filter)) ?>"><?= e(L('ملخصات الدراسات','Study notes')) ?></a>
<a class="link" href="<?= e(url('/research?view=papers&'.$filter)) ?>"><?= e(L('الأوراق البحثية','Research papers')) ?></a>
<a class="link" href="<?= e(url('/protocols?crop='.$slug)) ?>"><?= e(L('بروتوكولات العناية','Care protocols')) ?></a></nav>
<section><?= sh(L('أسئلة عنه', 'Questions about it'), '/questions?crop=' . $slug) ?><div><?php foreach ($qs as $r) echo q_row($r); ?></div><a class="btn ghost" href="<?= e(url('/ask?crop=' . $slug)) ?>"><?= icon('chat') ?><?= e(L('اسأل سؤالاً', 'Ask a question')) ?></a></section>
<?php if ($ex): ?><section><h2><?= e(L('خبراء يمكنهم المساعدة', 'Experts who can help')) ?></h2><div class="lc"><?php foreach ($ex as $x) echo expert_row($x); ?></div></section><?php endif; ?>
<?php if ($ls): ?><section><?= sh(L('في السوق', 'In the market'), '/market?s=' . rawurlencode($name)) ?><div class="lc"><?php foreach ($ls as $r) echo mini_listing($r); ?></div></section><?php endif; ?>
<?php if ($grp): ?><section><h2><?= e(L('مزارعون يزرعونه', 'People who grow it')) ?></h2><div class="lc"><a href="<?= e(url('/groups/' . $grp['slug'])) ?>"><span class="ico"><?= icon('community') ?></span><span class="grow"><b><?= post_text('group.name',(int)$grp['id'],gname($grp)) ?></b><span class="sub"><?= e(L('مجموعة المزارعين', 'Growers’ group')) ?></span></span><span class="end"><?= icon('chev') ?></span></a></div></section><?php endif; ?>
</aside></div></div>
