<section class="stack research-library">
<?php if ($admin): ?>
<a class="link" href="<?= e(url('/admin?tab=knowledge')) ?>"><?= e(L('العودة إلى المكتبة والبروتوكولات','Back to Knowledge & protocols')) ?></a>
<?php else: ?>
<a class="eyebrow" href="<?= e(url('/crops')) ?>"><?= e(L('دليلك','Daleeluk')) ?></a>
<?php endif; ?>
<div class="pagehead">
<<?= $admin?'h2':'h1' ?>><?= e($palms?L('النخيل والتمور','Date palms & dates'):L('مكتبة الأبحاث','Research library')) ?></<?= $admin?'h2':'h1' ?>>
<?php if ($palms && !$isIndex): ?>
<p><?= e(L('قارن نتائج بساتين دول الخليج والعراق حسب الصنف والمرحلة. تحقّق من ظروف الدراسة قبل تطبيقها في مزرعتك.', 'Compare findings from the GCC and Iraq by cultivar and fruit stage. Check each study’s conditions against your orchard.')) ?></p>
<?php else: ?>
<p><?= e($isIndex ? L('يبيّن الفهرس انتماء الباحثين المؤسسي. تحقّق من موقع الدراسة في الأصل. قد يتطلب النص الكامل اشتراكاً.',
    'Browse by author affiliation. Check the paper for the study location and conditions. Publishers may restrict full text.') :
    L('اقرأ النتائج في سياقها، ثم راجع الدراسة الأصلية قبل تطبيقها في حديقتك.',
    'Explore findings in Arabic and English. Check the original study and its conditions before applying it to your garden.')) ?></p>
<?php endif; ?>
<a class="link small" href="<?= e($link(['crop'=>$palms?'':'date','topic'=>'','s'=>'','scope'=>''])) ?>"><?= e($palms?L('جميع المحاصيل','All crops'):L('تصفح النخيل والتمور','Browse date palms')) ?></a>
</div>
<nav class="pills">
<?php if ($admin): ?>
<a href="<?= e($link(['hidden'=>''])) ?>" class="<?= !$onlyHidden?'on':'' ?>"><?= e(L('الأوراق الظاهرة','Listed papers')) ?> · <?= $paperCount ?></a>
<a href="<?= e($link(['hidden'=>'1'])) ?>" class="<?= $onlyHidden?'on':'' ?>"><?= e(L('الأوراق المخفية','Hidden papers')) ?></a>
<?php else: ?>
<a class="<?= !$isIndex?'on':'' ?>" href="<?= e($link(['view'=>'','topic'=>''])) ?>"><?= e(L('ملخصات وأدلة','Study notes & guides')) ?> · <?= $noteCount ?></a>
<a class="<?= $isIndex?'on':'' ?>" href="<?= e($link(['view'=>'papers'])) ?>"><?= e(L('الأوراق البحثية','Research papers')) ?> · <?= $paperCount ?></a>
<?php endif; ?>
</nav>
<?php if ($palms): ?>
<nav class="pills palm-sources" aria-label="<?= e(L('البلد أو المصدر','Country or source')) ?>">
<a class="<?= $scope===''?'on':'' ?>" href="<?= e($link(['scope'=>''])) ?>"><?= e(L('الكل','All')) ?></a>
<?php foreach ([...array_values(PALM_COLLECTIONS),'squ','fao'] as $key): ?>
<a class="<?= $scope===$key?'on':'' ?>" <?= $scope===$key?'aria-current="page"':'' ?> href="<?= e($link(['scope'=>$key])) ?>"><?= e(research_collections()[$key]) ?></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
<form class="filters" method="get">
<?php if ($palms): ?><input type="hidden" name="crop" value="date"><?php endif; ?>
<?php if ($admin): ?><input type="hidden" name="tab" value="knowledge"><input type="hidden" name="type" value="papers">
<?php if ($onlyHidden): ?><input type="hidden" name="hidden" value="1"><?php endif; ?>
<?php elseif ($isIndex): ?><input type="hidden" name="view" value="papers"><?php endif; ?>
<?php if ($palms): ?><input type="hidden" name="scope" value="<?= e($scope) ?>"><?php else: ?>
<select name="scope" aria-label="<?= e(L('المصدر','Source')) ?>"><?= opts2([''=>L('كل المصادر','All sources')]+research_collections(),$scope) ?></select>
<?php endif; ?>
<input name="s" type="search" aria-label="<?= e(t('search')) ?>" maxlength="100" value="<?= e($s) ?>" placeholder="<?= e($palms?L('مثلاً برحي أو تلقيح أو ملوحة','Try Barhi, pollination or salinity'):($isIndex?L('المحصول أو البحث أو السنة أو DOI','Crop, title, year or DOI'):L('ابحث عن الري أو الرمان أو الملوحة','Try irrigation, pomegranate or salinity'))) ?>">
<?php if ($isIndex && !$palms): ?><select name="topic" aria-label="<?= e(L('الموضوع','Topic')) ?>"><?= opts2([''=>L('كل المواضيع','All topics')]+paper_topics(),$topic) ?></select><?php endif; ?>
<button class="btn small"><?= icon('search').e(t('search')) ?></button>
</form>
<p class="muted small"><?= e(sprintf(L('%d نتيجة','%d results'),$total)) ?><?php if ($s!=='' || $topic || $scope || qs('note')!==''): ?> · <a class="link" href="<?= e($link(['s'=>'','topic'=>'','scope'=>''])) ?>"><?= e(L('مسح عوامل التصفية','Clear filters')) ?></a><?php endif; ?></p>
<?php if ($admin): ?><p class="notice"><?= e(L('يتحكم الإخفاء في فهرس الأوراق فقط. تُدار الملخصات واستخدام المساعد بشكل منفصل.','Hiding removes a listing from the index. Manage any published note and its AI access separately.')) ?></p><?php endif; ?>
<?php if ($palms && !$admin): ?><p class="small"><a class="link" href="<?= e(url('/crops/date')) ?>"><?= e(L('دليل النخيل','Date palm care')) ?></a> · <a class="link" href="<?= e(url('/protocols?crop=date'.($scope?'&scope='.$scope:''))) ?>"><?= e(L('البروتوكولات العملية','Field protocols')) ?></a></p><?php endif; ?>
<?php if (!$rows): ?><p><?= e(L('جرّب اسم محصول آخر أو كلمة أقصر.','Try a different crop name or a shorter search.')) ?></p><?php endif; ?>
<?php if ($isIndex): ?>
<div class="paper-list">
<?php foreach ($rows as $ref=>[$year,$subject,$title,$journal,$doi]): $source='https://doi.org/'.$doi; ?>
<article>
<p class="eyebrow"><?= $year ?> · <?= e(paper_institution($rows[$ref])) ?> · <?= e(paper_topics()[$subject]) ?></p>
<h3 dir="auto"><a href="<?= e($source) ?>" target="_blank" rel="noopener noreferrer"><?= e($title) ?> ↗</a></h3>
<p class="muted small" dir="ltr"><i dir="auto"><?= e($journal) ?></i> · DOI <?= e($doi) ?></p>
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
<p class="muted small"><?= e(L('بيانات الفهرس من','Bibliographic metadata from')) ?> <a class="link" href="https://openalex.org/" rel="noreferrer" target="_blank">OpenAlex</a> · <?= e(L('التصنيف حسب العنوان. لا يستخدم المساعد عناوين الأوراق وحدها لتقديم نصائح.','Topics are assigned from titles. The assistant uses approved summaries for advice.')) ?></p>
<?php else: ?>
<?php if ($scope && !$palms): ?><a class="link" href="<?= e(url('/protocols?scope='.$scope)) ?>"><?= e(L('عرض الإرشادات العملية لهذا المصدر','Browse field guides from this collection')) ?></a><?php endif; ?>
<div class="research-notes">
<?php foreach ($rows as $r): ?>
<article class="card">
<p class="eyebrow"><?= e($r['crop']?crop_name($r['crop']):L('دراسات زراعية','Agricultural research')) ?><?php if ($palms && ($collection=source_collection($r['source_url']))): ?> · <?= e(research_collections()[$collection]) ?><?php endif; ?></p>
<h2><?= e(pick($r,'title')) ?></h2>
<div class="prose"><?= guidance_html($r,'body') ?></div>
<?php if ($r['entry_type']==='protocol'): ?><a class="link" href="<?= e(url('/protocols?ref='.rawurlencode($r['ref']))) ?>"><?= e(L('فتح البروتوكول','Open field protocol')) ?></a><?php endif; ?>
<?php if ($r['entry_type']==='problem'): ?><a class="link" href="<?= e(url('/library/'.$r['ref'])) ?>"><?= e(L('دليل العلامات والفحص','See field signs and checks')) ?></a><?php endif; ?>
<?= knowledge_source($r) ?>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?= pager($total,$p,$per,$link()) ?>
</section>
