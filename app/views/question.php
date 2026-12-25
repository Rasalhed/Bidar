<?php /** Question page: the most reliable answer first. */ $id = (int)$r['id']; $published = $r['status']==='visible'; $asker = $me && (int)$me['id'] === (int)$r['user_id']; ?>
<div class="split"><div class="stack">
<article class="question">
<div class="who"><span class="av sm"><?= e(initial((string)$r['uname'])) ?></span><div><b><?= e($r['uname']) ?></b> <?= community_badge($r,isset($growers[$r['user_id']])) ?><small><?= e(implode(' · ', array_filter([$r['crop'] ? crop_name($r['crop']) : '', $r['wilayat'] ? wilayat_name($r['wilayat']) : '', ago((int)$r['created_at'])]))) ?></small></div></div>
<h1 dir="auto"><?= $published ? post_text('q.title',$id,$r['title']) : e($r['title']) ?></h1>
<div class="prose" dir="auto"><?= $published ? post_text('q.body',$id,$r['body'],true) : nl2p($r['body']) ?></div><?= gallery('q', $id) ?>
<?php if (trim((string)($r['plant_note'] ?? '')) !== ''): ?><p class="muted small" dir="auto"><?= icon('leaf') ?> <?= $published ? post_text('q.plant_note',$id,$r['plant_note']) : e($r['plant_note']) ?></p><?php endif; ?>
<form method="post" class="cta"><?= csrf_field() ?><?php if ($me): ?><button class="pillb" name="act" value="follow" aria-pressed="<?= $following ? 'true' : 'false' ?>"><?= icon('bell') ?><?= e($following ? L('تتابع هذا السؤال', 'Following') : L('نبّهني بالردود', 'Notify me of replies')) ?></button><?php endif; ?>
<?php if ($me && ai_enabled() && $r['ai_status'] === ''): ?><?php if (!empty($quick)): ?><input type="hidden" name="fresh" value="1"><?php endif; ?>
<button class="pillb" name="act" value="ai"><?= icon('spark') ?><?= e(!empty($quick) ? L('اطلب رداً جديداً من الذكاء الاصطناعي','Ask AI for a new reply') : L('اسأل المساعد الذكي', 'Ask the AI helper')) ?></button><?php endif; ?>
<?= $asker ? forum_delete_link($r) : report_link('q', $id) ?></form>
</article>
<?php if (!empty($quick)) echo view('quick_answer',compact('quick')); ?>
<section><h2><?= e(answers_text(count($ans))) ?></h2>
<?php foreach ($ans as $i => $a): $best = (int)$r['best_answer'] === (int)$a['id']; $isx = is_expert($a); ?>
<article class="ans<?= $i === 0 && ($best || $isx) ? ' lead' : '' ?>" id="a<?= (int)$a['id'] ?>">
<div class="who"><span class="av sm<?= $isx ? ' g' : '' ?>"><?= e(initial((string)$a['uname'])) ?></span><div class="grow"><b><?= $isx ? '<a href="' . e(url('/expert/' . $a['uid'])) . '">' . e($a['uname']) . '</a>' : e($a['uname']) ?></b><small><?= e(ago((int)$a['created_at'])) ?></small></div>
<?= community_badge($a,isset($growers[$a['uid']])) ?></div>
<?php if ($best): ?><span class="badge ok"><?= icon('check') ?><?= e(L('أفضل إجابة باختيار السائل', 'Best answer, chosen by the asker')) ?></span><?php endif; ?>
<div class="prose" dir="auto"><?= $published ? post_text('a.body',(int)$a['id'],$a['body'],true) : nl2p($a['body']) ?></div><?= gallery('a', (int)$a['id']) ?>
<?php if ($a['expert_level'] !== 'certified' && mentions_chem($a['body'])): ?><div class="notice"><?= e(L('تنبيه أمان. لم يُتحقّق من هذه النصيحة. اقرأ ملصق المنتج واستشر محلاً مرخصاً أو خبيراً موثّقاً قبل استخدام أي مبيد أو تحديد جرعته.', 'Safety note. This advice is unverified. Read the product label and consult a licensed shop or verified expert before using a pesticide or choosing a dose.')) ?></div><?php endif; ?>
<div class="acts"><?php if ($me && (int)$me['id']!==(int)$a['uid'] && !$a['is_ai']): ?><form method="post" class="cta"><?= csrf_field() ?><input type="hidden" name="aid" value="<?= (int)$a['id'] ?>"><button class="pillb" name="act" value="helpful"><?= e(L('أفادتني', 'Helpful')) ?> (<?= (int)$a['helpful_n'] ?>)</button><?php if ($asker && !$best): ?><button class="pillb" name="act" value="best"><?= icon('check') ?><?= e(L('هذه أفضل إجابة', 'This is the best answer')) ?></button><?php endif; ?></form><?php else: ?><span class="muted small"><?= e(L('أفادت', 'Helped') . ' ' . (int)$a['helpful_n']) ?></span><?php endif; ?><?= $me && (int)$me['id']===(int)$a['user_id'] ? forum_delete_link($r,(int)$a['id']) : report_link('a',(int)$a['id']) ?></div>
</article><?php endforeach; ?>
<?php if ($r['ai_status'] !== ''): ?><section class="aibox"><?= trust(match($r['ai_status']) {'verified'=>'expert','confirmed'=>'editorial',default=>'ai'}) ?><p class="small"><?= e($r['ai_status'] === 'verified' ? L('اقتراح من الذكاء الاصطناعي · أكّده خبير', 'AI suggestion · confirmed by an expert') : L('لم يراجعه خبير بعد', 'not yet reviewed by an expert')) ?></p><div class="prose" dir="auto"><?= $published ? post_text('q.ai_text',$id,(string)$r['ai_text'],true) : nl2p((string)$r['ai_text']) ?></div><?php if ($me && is_expert($me) && $r['ai_status'] === 'ai'): ?><form method="post"><?= csrf_field() ?><button class="btn small" name="act" value="aiconfirm"><?= e(L('أؤكد هذه الإجابة', 'I confirm this answer')) ?></button></form><?php endif; ?></section><?php endif; ?>
<?php if (!$ans): ?><p class="muted"><?= e(L('كن أول من يساعد.', 'Be the first to help.')) ?></p><?php endif; ?></section>
<section class="card" id="reply"><h2><?= e(L('أضف إجابتك', 'Add your answer')) ?></h2><?= errs($err) ?>
<?php if ($me): ?><form method="post" enctype="multipart/form-data" class="form" action="<?= e(url('/questions/' . $id)) ?>" data-send data-draft="answer-<?= $id ?>"><?= csrf_field() ?><input type="hidden" name="act" value="answer">
<label><span class="sr"><?= e(t('your_answer')) ?></span><textarea name="body" rows="4" required minlength="2" maxlength="5000" placeholder="<?= e(L('ما الذي جرّبته ونجح معك؟', 'What have you tried that worked?')) ?>"><?= e($body) ?></textarea></label>
<details class="more"<?= draft_photos('answer') ? ' open' : '' ?>><summary><?= e(L('أضف صورة', 'Add a photo')) ?></summary><?= photo_picker('answer', 2) ?></details>
<p class="hint"><?= e(L('قد تظهر الردود العامة كإجابات سريعة مجانية لأسئلة مشابهة.','Public replies may be shown as free quick answers to similar questions.')) ?></p>
<?= post_translation_notice() ?>
<button class="btn" type="submit"><?= icon('send') ?><?= e(t('post_answer')) ?></button><p class="muted small"><?= e(t('no_doses_note')) ?></p></form>
<?php else: ?><a class="btn block" href="<?= e(url('/login?next=' . rawurlencode('/questions/' . $id))) ?>"><?= e(t('login_to_answer')) ?></a><?php endif; ?></section>
</div>
<aside class="stack"><?php if ($more): ?><section><h2><?= e(L('أسئلة مشابهة', 'Similar questions')) ?></h2><div><?php foreach ($more as $q) echo q_row($q); ?></div></section><?php endif; ?><?php if (isset(page_crops()[$r['crop']])): ?><div class="lc"><a href="<?= e(url('/crops/' . $r['crop'])) ?>"><span class="ico"><?= crop_art($r['crop']) ?></span><span class="grow"><b><?= e(sprintf(L('دليل %s', '%s guide'), crop_name($r['crop']))) ?></b></span><span class="end"><?= icon('chev') ?></span></a></div><?php endif; ?></aside>
</div>
