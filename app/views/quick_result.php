<section class="solo stack quick-result">
<h1 dir="auto"><?= e($question) ?></h1>
<?= view('quick_answer',compact('quick')) ?>
<a class="link" href="<?= e(url('/expert-advice#ai-advice')) ?>"><?= icon('back') ?><?= e(L('اطرح سؤالاً آخر','Ask another question')) ?></a>
<?php if (heal_ai_available() && (!current_user() || ai_chat_status(current_user())['remaining'])): ?>
<form method="post" action="<?= e(url('/garden/chat')) ?>" class="stack">
<?= csrf_field() ?>
<input type="hidden" name="act" value="prepare">
<input type="hidden" name="fresh" value="1">
<input type="hidden" name="question" value="<?= e($question) ?>">
<button type="submit" class="btn"><?= icon('spark') ?><?= e(L('اطلب رداً جديداً من الذكاء الاصطناعي','Ask AI for a new reply')) ?></button>
<p class="muted small"><?= e(L('يُحتسب الرد الجديد ضمن حصتك اليومية للذكاء الاصطناعي.','A new AI reply counts toward your daily allowance.')) ?></p>
</form>
<?php endif; ?>
</section>
