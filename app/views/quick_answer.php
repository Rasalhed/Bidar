<?php
$source = $quick['kind']==='lesson'
    ? L('مشاركة من خبير معتمد','Shared by a certified expert')
    : ($quick['expert']!=='' ? expert_level_name($quick['expert']) : L('رد من المجتمع','Community reply'));
?>
<article class="quick-answer" data-quick-answer <?= empty($chat)?'id="quick-answer"':'' ?>>
<div class="quick-heading">
<strong><?= icon('book') ?><?= e(L('إجابة سريعة مجانية','Free quick answer')) ?></strong>
<span class="small"><?= e($source) ?></span>
</div>
<div class="quick-topic">
<?php if ($quick['crop']!=='' && crop_name($quick['crop'])!==''): ?><span class="badge"><?= e(crop_name($quick['crop'])) ?></span><?php endif; ?>
<bdi><?= e($quick['question']) ?></bdi>
</div>
<p dir="auto" data-answer><?= e($quick['answer']) ?></p>
<p class="small muted"><?= e(L('تأكد من أن المحصول وظروف الزراعة مماثلة لما لديك.','Check that the crop and growing conditions match yours.')) ?></p>
<div class="quick-actions">
<?php if ($quick['kind']==='forum'): ?>
<a class="link small" href="<?= e(url('/questions/'.$quick['question_id'].'#a'.$quick['id'])) ?>" target="_blank" rel="noopener"><?= e(L('اطّلع على الرد الأصلي','View original reply')) ?><?= icon('forward') ?></a>
<?php endif; ?>
<?php if (!empty($chat)): ?>
<button type="button" class="link small" data-copy hidden><?= e(L('نسخ الرد','Copy reply')) ?></button>
<?php if (!empty($canRetry)): ?><button type="button" class="link small" data-use-ai hidden><?= e(L('اطلب رداً جديداً من الذكاء الاصطناعي','Ask AI for a new reply')) ?></button><?php endif; ?>
<?php endif; ?>
</div>
</article>
