<div class="stack solo"><h1><?= e(t('search')) ?></h1>
<form class="sbox" method="get" role="search"><?= icon('search') ?><input type="search" name="s" value="<?= e($s) ?>" minlength="2" maxlength="80" required placeholder="<?= e(L('خلاص، سوسة النخيل، ري الليمون…', 'Khalas, red palm weevil, watering lime…')) ?>" aria-label="<?= e(L('ابحث في بيدار', 'Search Bidar')) ?>"<?= $s === '' ? ' autofocus' : '' ?>><button type="submit"><?= e(t('search')) ?></button></form>
<?php if ($s === ''): ?><section><h2><?= e(L('تصفّح حسب المحصول', 'Browse by crop')) ?></h2><nav class="pills crop-filters"><?php foreach (page_crops() as $k => $n): ?><a href="<?= e(url('/crops/' . $k)) ?>"><?= e(crop_name($k)) ?></a><?php endforeach; ?><?= crop_more() ?></nav></section>
<?php elseif (!$total): ?><?= empty_state(L('لا نتائج. جرّب كلمة أبسط أو اسأل المجتمع.', 'No results. Try a simpler word, or ask the community.'), '/ask', t('ask_new')) ?><?php endif; ?>
<?php if (!empty($res['c'])): ?><section><h2><?= e(L('المحاصيل', 'Crops')) ?></h2><div class="lc"><?php foreach ($res['c'] as $k): ?><a href="<?= e(url('/crops/' . $k)) ?>"><span class="ico"><?= crop_art($k) ?></span><span class="grow"><b><?= e(crop_name($k)) ?></b><span class="sub"><?= e(crop_subtitle($k)) ?></span></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div></section><?php endif; ?>
<?php if (!empty($res['b'])): ?><section><h2><?= e(L('مشكلات النبات', 'Plant problems')) ?></h2><div class="lc"><?php foreach ($res['b'] as $r): ?><a href="<?= e(url('/library/' . $r['slug'])) ?>"><span class="grow"><b><?= e(L($r['name_ar'], $r['name_en'])) ?></b><span class="sub"><?= e(clip(pick($r, 'symptoms'), 90)) ?></span></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div></section><?php endif; ?>
<?php if (!empty($res['studies']) || !empty($res['papers']) || !empty($res['protocols'])): ?>
<section><h2><?= e(L('البحوث والبروتوكولات','Research & protocols')) ?></h2>
<div class="lc">
<?php foreach ($res['protocols'] as $r): ?>
<a href="<?= e(url('/protocols?ref='.rawurlencode($r['ref']))) ?>"><span class="grow"><b><?= e(pick($r,'title')) ?></b><span class="sub"><?= e(L('بروتوكول العناية','Care protocol')) ?></span></span><?= icon('chev') ?></a>
<?php endforeach; ?>
<?php foreach ($res['studies'] as $ref=>$r): ?>
<a href="<?= e(url('/research?note='.rawurlencode((string)$ref))) ?>"><span class="grow"><b><?= e(pick($r,'title')) ?></b><span class="sub"><?= e(clip(pick($r,'body'),95)) ?></span></span><?= icon('chev') ?></a>
<?php endforeach; ?>
<?php foreach ($res['papers'] as $id=>[$year,,$title,,$doi]): ?>
<a href="<?= e('https://doi.org/'.$doi) ?>" rel="noreferrer" target="_blank"><span class="grow"><b dir="auto"><?= e($title) ?></b><span class="sub"><?= e(paper_institution($res['papers'][$id])) ?> · <?= $year ?> ↗</span></span></a>
<?php endforeach; ?>
</div><a class="link" href="<?= e(url('/research?view=papers&s='.rawurlencode($s))) ?>"><?= e(L('البحث في فهرس الأبحاث','Search all papers')) ?></a>
</section>
<?php endif; ?>
<?php if (!empty($res['q'])): ?><section><h2><?= e(L('الأسئلة', 'Questions')) ?></h2><div><?php foreach ($res['q'] as $r) echo q_row($r); ?></div></section><?php endif; ?>
<?php if (!empty($res['g'])): ?><section><h2><?= e(L('الأدلة', 'Guides')) ?></h2><div class="lc"><?php foreach ($res['g'] as $r): ?><a href="<?= e(url('/guides/' . $r['slug'])) ?>"><span class="grow"><b><?= guide_title_html($r) ?></b></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div></section><?php endif; ?>
<?php if (!empty($res['l'])): ?><section><h2><?= e(L('السوق', 'Market')) ?></h2><div class="lc"><?php foreach ($res['l'] as $r) echo mini_listing($r); ?></div></section><?php endif; ?>
<?php if (!empty($res['x'])): ?><section><h2><?= e(L('الخبراء', 'Experts')) ?></h2><div class="lc"><?php foreach ($res['x'] as $x) echo expert_row($x); ?></div></section><?php endif; ?>
</div>
