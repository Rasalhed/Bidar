<?php
$types = knowledge_types()+['papers'=>L('الأوراق البحثية','Research papers')];
$kindLabels = ['disease'=>kind_label('disease'),'pest'=>kind_label('pest'),'disorder'=>kind_label('disorder')];
$editing = $edit!=='' || $adding;
$isCrop = $type==='crop';
$problem = $type==='problem';
?>
<section class="stack knowledge">
<div class="kb-title">
<h2><?= e(L('المكتبة والبروتوكولات','Knowledge & protocols')) ?></h2>
<a class="btn small <?= $editing?'ghost':'' ?>" href="<?= e(url($url.($editing?'':'&new=1'))) ?>"><?= $editing?e(L('العودة إلى القائمة','Back to list')):icon('plus').e(L('إضافة سجل','Add entry')) ?></a>
</div>
<nav class="pills"><?php foreach ($types as $key=>$label): ?><a class="<?= $key===$type?'on':'' ?>" href="<?= e(url('/admin?tab=knowledge&type='.$key)) ?>"><?= e($label) ?></a><?php endforeach; ?></nav>
<?php if (!$editing): ?>
<p class="small"><a class="link" href="<?= e(url('/admin?tab=knowledge&type=papers&crop=date')) ?>"><?= e(L('أبحاث النخيل والتمور','Date palm papers')) ?></a> · <a class="link" href="<?= e(url('/admin?tab=knowledge&type=papers')) ?>"><?= e(sprintf(L('تصفح فهرس الأبحاث · %d ورقة','Browse the research index · %d papers'),count(paper_index()))) ?></a></p>
<?php endif; ?>
<?php if ($editing): ?>
<?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($edit && !$error): ?>
<?= knowledge_source($row) ?>
<?php if (in_array($type,['protocol','research'],true) && $row['state']==='published' && !$row['reviewer'] && $row['source_url']): ?>
<details class="card"><summary><?= e(L('تسجيل مراجعة مختص لهذا الإصدار','Record a specialist review for this edition')) ?></summary>
<form method="post" class="form">
<?= csrf_field() ?><input type="hidden" name="revision" value="<?= (int)$row['revision'] ?>">
<label><?= e(L('اسم المختص كما سيظهر للقراء','Specialist’s public credit')) ?><input name="reviewer" required minlength="2" maxlength="140"></label>
<label class="check"><input type="checkbox" name="confirmed" value="1" required><span><?= e(L('راجع المختص النسخة المنشورة باللغتين والمصدر ووافق على ذكر اسمه. أي تعديل يتطلب مراجعة جديدة.','The specialist checked this published edition in both languages and its source, and agreed to be credited. Edits require a new review.')) ?></span></label>
<button class="btn small" name="record_review" value="1"><?= e(L('تسجيل المراجعة','Record review')) ?></button>
</form></details>
<?php endif; endif; ?>
<form method="post" class="form card">
<?= csrf_field() ?><input type="hidden" name="revision" value="<?= (int)($row['revision']??0) ?>">
<?php if (!$isCrop || !$edit): ?>
<div class="row2">
<label><?= e(L('النبات','Species')) ?><select name="crop"><option value=""><?= e($isCrop?L('نوع جديد','New species'):L('كل الأنواع','All species')) ?></option><?= opts($isCrop?page_crops():crops(),$row['crop']??'') ?></select></label>
<?php if ($isCrop): ?><label><?= e(L('القسم','Section')) ?><select name="section"><?= opts2(sec_names(),$row['section']??'profile') ?></select></label><?php endif; ?>
<?php if ($problem): ?><label><?= e(L('النوع','Category')) ?><select name="kind"><?= opts2($kindLabels,$row['kind']??'') ?></select></label><?php endif; ?>
</div>
<?php endif; ?>
<?php if (!$edit): ?>
<label><?= e(L('الرمز الإنجليزي','English code')) ?><input name="slug" value="<?= e($row['slug']??'') ?>" dir="ltr" maxlength="<?= $isCrop?30:80 ?>" placeholder="<?= $isCrop?'blueberry':'orchard-check' ?>">
<small><?= e($isCrop ? L('لنوع جديد فقط، اختر نبذة عن النبات وأدخل رمزاً بحروف إنجليزية.','For a new species choose Species profile and enter a code using letters only. Leave blank for an existing species.') : L('اتركه فارغاً لاستخدام العنوان الإنجليزي.','Leave blank to use the English title.')) ?></small></label>
<?php else: ?><p class="eyebrow"><bdi><?= e($edit) ?></bdi> · <?= e($isCrop ? sec_names()[$row['section']] : $types[$type]) ?></p><?php endif; ?>
<?php $fields = knowledge_fields($type);
if (!$isCrop || !$edit || $row['section']==='profile') $fields = ['title'=>$isCrop?L('اسم النوع للنبذة فقط','Species name for profiles only'):L('العنوان','Title')] + $fields;
foreach ($fields as $key=>$label): ?>
<div class="row2">
<?php foreach (['en'=>'English','ar'=>'العربية'] as $l=>$langName): $field=$key.'_'.$l; ?>
<label><?= e($label) ?> · <?= $langName ?>
<?php if ($key==='title'): ?><input dir="<?= $l==='en'?'ltr':'rtl' ?>" name="<?= $field ?>" lang="<?= $l ?>" maxlength="160" value="<?= e($row[$field]??'') ?>">
<?php else: ?><textarea name="<?= $field ?>" lang="<?= $l ?>" dir="<?= $l==='en'?'ltr':'rtl' ?>" rows="<?= $problem?4:7 ?>" maxlength="6000"><?= e($row[$field]??'') ?></textarea><?php endif; ?>
</label>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
<label><?= e(L('رابط المصدر','Source URL')) ?><input type="url" name="source_url" dir="ltr" maxlength="2048" placeholder="https://" value="<?= e($row['source_url']??'') ?>"></label>
<label class="check"><input type="checkbox" name="ai_ok" value="1" <?= !empty($row['ai_ok'])?'checked':'' ?>><span><?= e(L('راجعت المصدر وأوافق على استخدامه في المساعد عند النشر.','I’ve checked the source and approve this entry for the assistant when published.')) ?></span></label>
<p class="muted small"><?= e(L('المسودات والمواد المؤرشفة مخفية عن القراء والمساعد. حفظ مسودة لصفحة منشورة يخفيها فوراً.','Draft and archived entries are hidden from readers and the assistant. Saving a published entry as a draft removes it from view immediately.')) ?></p>
<div class="cta"><button class="btn" name="state" value="published"><?= e(L('حفظ ونشر','Save & publish')) ?></button>
<button class="btn ghost" name="state" value="draft"><?= e(L('حفظ كمسودة','Save draft')) ?></button>
<?php if ($edit): ?><button class="link danger" name="state" value="archived" data-confirm="<?= e(L('إخفاء السجل من المكتبة والمساعد؟','Remove this entry from the library and assistant?')) ?>"><?= e(L('أرشفة','Archive')) ?></button><?php endif; ?></div>
</form>
<?php else: ?>
<form class="filters" method="get">
<input type="hidden" name="tab" value="knowledge"><input type="hidden" name="type" value="<?= e($type) ?>">
<input type="search" name="s" value="<?= e($q) ?>" placeholder="<?= e(L('ابحث بالعنوان أو النبات أو المصدر','Search text, species or source')) ?>" aria-label="<?= e(t('search')) ?>">
<?php if ($collections): ?><select name="scope" aria-label="<?= e(L('المصدر','Source')) ?>"><?= opts2([''=>L('كل المصادر','All sources')]+$collections,$scope) ?></select><?php endif; ?>
<select name="state" aria-label="<?= e(L('حالة النشر','Visibility')) ?>"><?= opts2([''=>L('جميع السجلات','All entries'),'ai'=>L('يستخدمها المساعد','Available to AI'),'pending'=>L('بانتظار مراجعة مختص','Awaiting specialist review'),'reviewed'=>L('مراجعة مختص','Specialist reviewed')]+$states,$filter) ?></select>
<button class="btn ghost small"><?= e(t('filter')) ?></button>
</form>
<p class="muted small"><?= e(sprintf(L('%d سجل · %d متاح للمساعد','%d entries · %d available to AI'),count($matches),array_sum(array_column(array_filter($matches,'knowledge_visible'),'ai_ok')))) ?></p>
<div class="lc">
<?php foreach ($matches as $ref=>$r): ?>
<a href="<?= e(url($url.'&edit='.rawurlencode((string)$ref))) ?>">
<span class="grow"><b dir="auto"><?= e(pick($r,'title') ?: $ref) ?></b>
<span class="sub"><?= e($isCrop ? sec_names()[$r['section']] : ($problem ? kind_label($r['kind']).' · ' : '').(crop_name($r['crop']) ?: L('جميع الأنواع','All species'))) ?><?php if ($r['source_url']): ?> · <bdi><?= e(parse_url($r['source_url'],PHP_URL_HOST)) ?></bdi><?php endif; ?></span></span>
<?php if (!empty($r['reviewer']) || !empty($r['reviewed_by'])): ?><span class="badge ok"><?= e(L('مراجعة مختص','Specialist reviewed')) ?></span><?php endif; ?>
<?php if (knowledge_visible($r) && $r['ai_ok']): ?><span class="badge ok"><?= e(L('المساعد','AI')) ?></span><?php endif; ?>
<span class="badge"><?= e($states[$r['state']]) ?></span><?= icon('chev') ?></a>
<?php endforeach; ?>
</div>
<?php endif; ?>
</section>
