<section id="lesson" class="card" aria-labelledby="lesson-title">
<h2 id="lesson-title"><?= e(expert_lesson_label($lesson['status']??'',$isx)) ?></h2>
<?php if ($eligible): ?>
<p><?= e(L('يمكن للجميع الاطّلاع على السؤال والإجابة في بيدار بعد موافقتكما. يمكن لأي منكما سحب المشاركة في أي وقت.',
    'Everyone can see the question and answer on Bidar after you both agree. Either person can withdraw at any time.')) ?></p>
<?php else: ?>
<p class="notice"><?= e(L('هذه الإجابة غير متاحة للمشاركة حالياً.','This answer is currently unavailable for sharing.')) ?></p>
<?php endif; ?>
<?php if (!$lesson && $eligible && $isx): ?>
<form method="post" class="form" autocomplete="off"><?= csrf_field() ?>
<p class="hint"><?= e(L('اكتب سؤالاً وإجابة جديدين دون أسماء أو وسائل تواصل أو مواقع أو تفاصيل الحجز.',
    'Write a new question and answer. Leave out names, contact details, locations and booking details.')) ?></p>
<label><?= e(t('f_crop')) ?><select name="crop" required><option value=""></option><?= opts(crops()) ?></select></label>
<label><?= e(L('السؤال','Question')) ?><input name="lesson_question" required minlength="8" maxlength="200" dir="auto"></label>
<label><?= e(L('الإجابة','Answer')) ?><textarea name="lesson_answer" rows="4" required minlength="20" maxlength="900" dir="auto"></textarea></label>
<p class="hint"><?= e(t('no_doses_note')) ?></p>
<label class="check"><input type="checkbox" name="lesson_consent" value="1" required><span><?= e(L(
    'أوافق على نشر هذا النص بعد موافقة العميل.','I agree to share this text publicly if the client approves.')) ?></span></label>
<button class="btn" name="act" value="lesson_propose"><?= e(L('أرسل لموافقة العميل','Submit for client approval')) ?></button>
</form>
<?php elseif ($lesson): ?>
<p class="badge"><?= e(crop_name($lesson['crop'])) ?></p>
<h3 dir="auto"><?= e($lesson['question']) ?></h3>
<div class="prose" dir="auto"><?= nl2p($lesson['answer']) ?></div>
<form method="post" class="actions"><?= csrf_field() ?>
<input type="hidden" name="revision" value="<?= e($lesson['revision']) ?>">
<?php if ($eligible && !$isx && $lesson['status']==='pending'): ?>
<button class="btn" name="act" value="lesson_approve"><?= e(L('أوافق على نشر هذا النص','Approve sharing this text')) ?></button>
<?php endif; ?>
<button class="btn ghost" name="act" value="lesson_remove"><?= e(!$isx && $lesson['status']==='pending'
    ? L('أرفض المشاركة','Decline sharing') : L('اسحب المشاركة','Withdraw consent')) ?></button>
</form>
<?php endif; ?>
</section>
