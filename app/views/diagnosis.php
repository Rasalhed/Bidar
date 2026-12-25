<?php /** Result of a photo check: possible cause, how sure, what to do, who can confirm. */
if ($lib && !empty($r['source'])) {
    $referenceIndex = knowledge_reference_index(knowledge_records());
    if (!isset($referenceIndex[$r['source']])) $lib = null;
}
$id = (int)$d['id']; $name = ($r['diagnosis'] ?? '') !== '' ? $r['diagnosis'] : ''; $done = in_array($d['status'], ['confirmed', 'corrected'], true); $low = $d['confidence'] === 'low' || !$lib; $level = ['low' => 1, 'medium' => 2, 'high' => 3][$d['confidence']] ?? 0;
$ask = function (bool $strong) use ($own, $d) { if (!$own || $d['status'] !== 'ai') return; ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="request"><button class="btn block<?= $strong ? '' : ' ghost' ?>" type="submit"><?= icon('shield') ?><?= e(L('اطلب تأكيد خبير', 'Ask an expert to confirm')) ?></button></form><?php }; ?>
<div class="solo stack">
<ol class="stepline deskonly" aria-label="<?= e(L('الخطوات', 'Steps')) ?>"><li class="was"><?= e(L('1. الصورة', '1. Photo')) ?></li><li class="was"><?= e(L('2. النبتة', '2. Plant')) ?></li><li class="on" aria-current="step"><?= e(L('3. النتيجة', '3. Result')) ?></li></ol>
<article class="finding">
<?php if ($ph): ?><a href="<?= e(photo_url($ph[0]['path'])) ?>" target="_blank" rel="noopener"><img class="shotimg" src="<?= e(photo_url($ph[0]['path'])) ?>" alt="<?= e(L('الصورة التي أُرسلت', 'The photo that was sent')) ?>"></a><?php endif; ?>
<div class="group">
<?= $done ? diag_status_badge($d) : ($r ? trust('ai') : '<span class="badge warn">' . icon('clock') . e(L('بانتظار خبير', 'Waiting for an expert')) . '</span>') ?>
<p class="muted small"><?= e(implode(' · ', array_filter([$plant ? plant_name($plant) : crop_name($d['crop']), wilayat_name((string)$d['wilayat']), ago((int)$d['created_at']), $own ? '' : $d['oname']]))) ?></p>
<?php if ($name !== ''): ?><p class="eyebrow"><?= e($done ? L('السبب', 'Cause') : L('السبب المحتمل', 'Possible cause')) ?></p><h1 dir="auto"><?= e($name) ?></h1>
<?php if (!$done && $level): ?><p class="sure"><i class="f"></i><i class="<?= $level > 1 ? 'f' : '' ?>"></i><i class="<?= $level > 2 ? 'f' : '' ?>"></i><strong><?= e(conf_label((string)$d['confidence'])) ?></strong></p><?php endif; ?>
<?php if ($d['second_guess'] !== '' && !$done): ?><p><?= e(L('وقد يكون أيضاً:', 'It could also be:')) ?> <span dir="auto"><?= e($d['second_guess']) ?></span></p><?php endif; ?>
<?php elseif ($r && !$done): ?><h1><?= e(match ($r['outcome'] ?? '') {
    'retake' => L('نحتاج إلى صورة أوضح', 'Please take a clearer photo'),
    'no_visible_issue' => L('لا تظهر مشكلة واضحة في الصورة', 'No clear issue is visible in the photo'),
    default => L('لا يمكن تحديد السبب من الصورة وحدها', 'The cause is unclear from this photo'),
}) ?></h1>
<?php else: ?><h1><?= e(L('صورتك عند الخبراء', 'Your photo is with the experts')) ?></h1><p><?= e(L('سنرسل لك تنبيهاً عندما يراجعها خبير. وحتى ذلك الحين، لا ترش أي مبيد.', 'We will notify you when an expert has reviewed it. Until then, do not spray anything.')) ?></p><?php endif; ?>
</div></article>
<?php if ($done): ?><section class="card"><h2><?= e(!diagnosis_verified($d) ? L('راجعه فريق بيدار','Reviewed by Bidar') : ($d['status'] === 'corrected' ? L('صحّح الخبير النتيجة', 'The expert corrected this result') : L('أكّد الخبير النتيجة', 'The expert confirmed this result'))) ?></h2><p dir="auto"><?= e((string)$d['confirm_note']) ?></p></section><?php endif; ?>
<?php if ($d['status'] === 'review' && $r): ?><p class="notice info"><?= e(L('طلبت رأي خبير. سنرسل لك تنبيهاً عند وصول رده.', 'You asked for an expert’s opinion. We will notify you when they reply.')) ?></p><?php endif; ?>
<?php if (($r['explanation'] ?? '') !== '' || $lib): ?><section><h2><?= e(L('قارن بنبتتك', 'Compare with your plant')) ?></h2>
<?php if (($r['explanation'] ?? '') !== ''): ?><div class="prose" dir="auto"><?= nl2p($r['explanation']) ?></div><?php endif; ?>
<?php if ($lib): ?><p><strong><?= e(L('العلامات المعتادة:', 'Usual signs:')) ?></strong> <?= e(pick($lib, 'symptoms')) ?></p><a class="link" href="<?= e(url('/library/' . $lib['slug'])) ?>"><?= e(sprintf(L('كل ما يخص %s', 'Everything about %s'), L($lib['name_ar'], $lib['name_en']))) ?></a><?php endif; ?></section><?php endif; ?>
<?php if ($lib && !empty($r['source']) && $referenceIndex[$r['source']]['url']!=='/library/'.$lib['slug']) {
    echo knowledge_links([$r['source']],$referenceIndex,L('مرجع للمقارنة','Reference for comparison'));
} ?>
<?php if ($low) $ask(true); ?>
<section class="advice" aria-label="<?= e(L('الخطوة التالية', 'Next step')) ?>">
<div><h2><?= icon('check') ?><?= e(L('افعل الآن', 'Do now')) ?></h2><?php if ($lib && pick($lib,'treatment')!==''): ?><p><?= e(pick($lib, 'treatment')) ?></p>
<?php if (pick($lib,'prevention')!==''): ?><p class="small"><strong><?= e(L('ولمنع انتشارها:', 'To stop it spreading:')) ?></strong> <?= e(pick($lib, 'prevention')) ?></p><?php endif; ?>
<?= trust((int)$lib['reviewed_by'] > 0 ? 'editorial' : 'draft') ?>
<?php elseif (!$done && !empty($r['next_step'])): ?><p dir="auto"><?= e($r['next_step']) ?></p>
<?php else: ?><p><?= e(L('ليس لدينا دليل لهذه المشكلة، لذلك لن نخمّن. اعرض الصورة على خبير، وراقب إن كانت العلامات تنتشر.', 'We have no guide for this problem, so we will not guess. Show the photo to an expert, and watch whether the signs spread.')) ?></p><?php endif; ?></div>
<div class="avoid"><h2><?= icon('warn') ?><?= e(L('تجنّب', 'Avoid')) ?></h2><ul><li><?= e(L('رش أي مبيد قبل تأكد السبب.', 'Spraying anything before the cause is confirmed.')) ?></li><li><?= e(L('نقل نباتات أو فسائل أو أدوات غير نظيفة إلى مكان آخر.', 'Moving plants, offshoots or uncleaned tools elsewhere.')) ?></li><li><?= e(L('أي جرعة لا يذكرها ملصق المنتج. بيدار لا يعطي جرعات.', 'Any dose that is not on the product label. Bidar gives no doses.')) ?></li></ul></div>
</section>
<?php if (!$low) $ask(true); ?>
<div class="cta"><a class="btn ghost" href="<?= e(url('/ask?' . http_build_query(array_filter(['crop' => $d['crop'], 'plant' => $plant['id'] ?? null])))) ?>"><?= icon('chat') ?><?= e(L('اسأل المجتمع', 'Ask the community')) ?></a><a class="btn ghost" href="<?= e(url('/heal' . ($plant ? '?plant=' . $plant['id'] : '?crop=' . $d['crop']))) ?>"><?= icon('cam') ?><?= e(L('افحص صورة أخرى', 'Check another photo')) ?></a></div>
<details class="card"<?= $chem ? ' open' : '' ?>><summary><?= e(L('إن احتجت إلى منتج: محل مرخّص', 'If you need a product: a licensed shop')) ?></summary>
<p class="small"><?= e(L('المحل المرخّص ينصحك بالمنتج المسجّل المناسب. محلات ولايتك أولاً.', 'A licensed shop advises on the right registered product. Shops in your wilayat come first.')) ?></p>
<?php if (!$shops): ?><p class="muted"><?= e(L('لا محلات موثّقة بعد.', 'No verified shops yet.')) ?></p><?php endif; ?>
<ul class="rows"><?php foreach ($shops as $sp): ?><li><span class="grow"><b><?= e($sp['shop_name'] !== '' ? $sp['shop_name'] : $sp['name']) ?></b><span class="sub"><?= e(wilayat_name((string)$sp['wilayat'])) ?> · <?= e(L('ترخيص موثّق', 'Licence checked')) ?></span></span><span class="cta"><?php if ($sp['phone'] !== ''): ?><?php if ($own): ?><a class="btn small" href="<?= e(url('/heal/shops?d=' . $id)) ?>"><?= e(L('شارك النتيجة', 'Share this result')) ?></a><?php endif; ?><a class="link" href="tel:+<?= e($sp['phone']) ?>"><?= e(L('اتصل', 'Call')) ?></a><?php endif; ?><a class="link" href="<?= e(maps_link($sp)) ?>" target="_blank" rel="noopener"><?= e(L('الاتجاهات', 'Directions')) ?></a></span></li><?php endforeach; ?></ul>
<?php if ($buy): ?><h3><?= e(L('أدوات ومستلزمات قريبة منك', 'Tools and supplies near you')) ?></h3><div class="lc"><?php foreach ($buy as $b) echo mini_listing($b); ?></div><?php endif; ?></details>
<?php if ($own && (int)$d['helped'] === 0 && (($d['followup_at'] && (int)$d['followup_at'] <= now()) || qs('followup') === '1')): ?><form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="act" value="helped"><h2><?= e(L('هل ساعدك نصح المحل؟', 'Did the shop’s advice help?')) ?></h2><div class="cta"><button class="btn small" name="v" value="1"><?= e(L('نعم', 'Yes')) ?></button><button class="btn ghost small" name="v" value="0"><?= e(L('لا', 'No')) ?></button></div></form><?php endif; ?>
<?php if (count($ph) > 1 || trim((string)$d['note']) !== ''): ?><details class="more"><summary><?= e(L('ما أرسلته', 'What you sent')) ?></summary><?= gallery('DG', $id) ?><p dir="auto"><?= e((string)$d['note']) ?></p></details><?php endif; ?>
<?php if ($expert && !$own && $d['status'] === 'review'): ?><a class="btn block" href="<?= e(url('/heal/expert#d' . $id)) ?>"><?= e(L('أضف رأيك', 'Add your opinion')) ?></a><?php endif; ?>
</div>
