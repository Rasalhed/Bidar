<section class="stack research-library">
<?php if ($admin): ?>
<a class="link" href="<?= e(url('/admin?tab=knowledge')) ?>"><?= e(L('العودة إلى المكتبة والبروتوكولات','Back to Knowledge & protocols')) ?></a>
<?php else: ?>
<a class="eyebrow" href="<?= e(url('/crops')) ?>"><?= e(L('دليلك','Daleeluk')) ?></a>
<?php endif; ?>
<div class="pagehead">
<<?= $admin?'h2':'h1' ?>><?= e(L('مكتبة الأبحاث','Research library')) ?></<?= $admin?'h2':'h1' ?>>
<p><?= e($isIndex ? L('أوراق بمشاركة باحثين من جامعة السلطان قابوس. تشمل دراسات أُجريت خارج عُمان، وقد يتطلب النص الكامل اشتراكاً.',
    'Papers with a Sultan Qaboos University affiliation. Some studies took place outside Oman. Publishers may restrict full text.') :
    L('اقرأ النتائج في سياقها، ثم راجع الدراسة الأصلية قبل تطبيقها في حديقتك.',
    'Explore findings in Arabic and English. Check the original study and its conditions before applying it to your garden.')) ?></p>
</div>
<nav class="pills">
<?php if ($admin): ?>
<a href="<?= e($link(['hidden'=>''])) ?>" class="<?= !$onlyHidden?'on':'' ?>"><?= e(L('الأوراق الظاهرة','Listed papers')) ?> · <?= $paperCount ?></a>
<a href="<?= e($link(['hidden'=>'1'])) ?>" class="<?= $onlyHidden?'on':'' ?>"><?= e(L('الأوراق المخفية','Hidden papers')) ?></a>
<?php else: ?>
<a class="<?= !$isIndex?'on':'' ?>" href="<?= e($link(['view'=>'','topic'=>''])) ?>"><?= e(L('ملخصات الدراسات','Study notes')) ?> · <?= $noteCount ?></a>
<a class="<?= $isIndex?'on':'' ?>" href="<?= e($link(['view'=>'papers'])) ?>"><?= e(L('أوراق جامعة السلطان قابوس','SQU papers')) ?> · <?= $paperCount ?></a>
<?php endif; ?>
</nav>
<form class="filters" method="get">
<?php if ($admin): ?><input type="hidden" name="tab" value="knowledge"><input type="hidden" name="type" value="papers">
<?php if ($onlyHidden): ?><input type="hidden" name="hidden" value="1"><?php endif; ?>
<?php elseif ($isIndex): ?><input type="hidden" name="view" value="papers"><?php endif; ?>
<input name="s" type="search" aria-label="<?= e(t('search')) ?>" maxlength="100" value="<?= e($s) ?>" placeholder="<?= e($isIndex?L('المحصول أو البحث أو السنة أو DOI','Crop, title, year or DOI'):L('ابحث عن الري أو الرمان أو الملوحة','Try irrigation, pomegranate or salinity')) ?>">
<?php if ($isIndex): ?><select name="topic" aria-label="<?= e(L('الموضوع','Topic')) ?>"><?= opts2([''=>L('كل المواضيع','All topics')]+paper_topics(),$topic) ?></select><?php endif; ?>
<button class="btn small"><?= icon('search').e(t('search')) ?></button>
</form>
<p class="muted small"><?= e(sprintf(L('%d نتيجة','%d results'),$total)) ?><?php if ($s!=='' || $topic || qs('note')!==''): ?> · <a class="link" href="<?= e($link(['s'=>'','topic'=>''])) ?>"><?= e(L('مسح عوامل التصفية','Clear filters')) ?></a><?php endif; ?></p>
<?php if ($admin): ?><p class="notice"><?= e(L('يتحكم الإخفاء في فهرس الأوراق فقط. تُدار الملخصات واستخدام المساعد بشكل منفصل.','Hiding removes a listing from the index. Manage any published note and its AI access separately.')) ?></p><?php endif; ?>
<?php if (!$rows): ?><p><?= e(L('جرّب اسم محصول آخر أو كلمة أقصر.','Try a different crop name or a shorter search.')) ?></p><?php endif; ?>
<?php if ($isIndex): ?>
<div class="paper-list">
<?php foreach ($rows as $ref=>[$year,$subject,$title,$journal,$doi]): $source='https://doi.org/'.$doi; ?>
<article>
<p class="eyebrow"><?= $year ?> · <?= e(paper_topics()[$subject]) ?></p>
<h3 lang="en" dir="ltr"><a href="<?= e($source) ?>" target="_blank" rel="noopener noreferrer"><?= e($title) ?> ↗</a></h3>
<p class="muted small" dir="ltr"><i><?= e($journal) ?></i> · DOI <?= e($doi) ?></p>
<?php if (!$admin && isset($editLinks[$source])): ?>
<a class="link" href="<?= e(url('/research?note='.rawurlencode($editLinks[$source]))) ?>"><?= e(L('اقرأ ملخّص بيدار','Read the Bidar summary')) ?></a>
<?php endif; ?>
<?php if ($admin): ?>
<form method="post" class="cta">
<?= csrf_field() ?><input type="hidden" name="ref" value="<?= e($ref) ?>">
<a class="link" href="<?= e(url('/admin?tab=knowledge&type=research&'.(isset($editLinks[$source])?'edit='.rawurlencode($editLinks[$source]):'new=1&paper='.$ref))) ?>"><?= e(isset($editLinks[$source])?L('تعديل الملخص','Edit note'):L('كتابة ملخص','Write a note')) ?></a>
<button class="link" name="act" value="<?= $onlyHidden?'show':'hide' ?>"><?= e($onlyHidden?L('إظهار','Restore listing'):L('إخفاء','Hide listing')) ?></button>
</form>
<?php endif; ?>
</article>
<?php endforeach; ?>
</div>
<p class="muted small"><?= e(L('بيانات الفهرس من','Bibliographic metadata from')) ?> <a class="link" href="https://openalex.org/I47818738" rel="noreferrer" target="_blank">OpenAlex</a> · <?= e(L('التصنيف حسب العنوان. لا يستخدم المساعد عناوين الأوراق وحدها لتقديم نصائح.','Topics are assigned from titles. The assistant uses approved summaries for advice.')) ?></p>
<?php else: ?>
<div class="research-notes">
<?php foreach ($rows as $r): ?>
<article class="card">
<p class="eyebrow"><?= e($r['crop']?crop_name($r['crop']):L('دراسات زراعية','Agricultural research')) ?></p>
<h2><?= e(pick($r,'title')) ?></h2>
<div class="prose"><?= nl2p(pick($r,'body')) ?></div>
<?php if ($r['entry_type']==='problem'): ?><a class="link" href="<?= e(url('/library/'.$r['ref'])) ?>"><?= e(L('دليل العلامات والفحص','See field signs and checks')) ?></a><?php endif; ?>
<?= knowledge_source($r) ?>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?= pager($total,$p,$per,$link()) ?>
</section>
