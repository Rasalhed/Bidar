<div class="stack">
<?= community_top('growers') ?>
<section class="grower-intro">
<div><h2><?= e(grower_title()) ?></h2><p><strong><?= e(L('تقدير المجتمع','Community recognition')) ?></strong> · <?= e(grower_rule()) ?></p></div>
<?php if ($uid): ?><a class="btn ghost small" href="<?= e(url('/growers/help')) ?>"><?= icon('chat') ?><?= e(grower_help_title()) ?></a><?php endif; ?>
</section>
<details class="card grower-levels">
<summary><?= e(L('كيف يميّز بيدار بين مستويات الأعضاء؟','How do Bidar’s four member levels work?')) ?></summary>
<dl>
<dt><?= e(L('عضو','Member')) ?></dt><dd><?= e(L('يمكن للأعضاء طرح الأسئلة والإجابة عنها والانضمام إلى المجموعات. ويمكنهم نشر الإعلانات بعد موافقة الإدارة عليهم كبائعين.',
    'Members can ask and answer questions and join groups. They can post listings once an admin approves them as sellers.')) ?></dd>
<dt><?= e(grower_label()) ?></dt><dd><?= e(grower_help_notice()) ?></dd>
<dt><?= e(expert_level_name('field')) ?></dt><dd><?= e(expert_evidence('field')) ?></dd>
<dt><?= e(expert_level_name('certified')) ?></dt><dd><?= e(expert_evidence('certified')) ?></dd>
</dl>
<p class="muted small"><?= e(L('تضم لجنة المراجعة عضواً من الفريق المؤسس واثنين أو ثلاثة من المختصين الزراعيين المتطوعين. بعد التحقق، تعتمد الإدارة صفة الخبير.',
    'One founding team member and two or three volunteer agronomists review the evidence. An administrator then approves the expert level.')) ?></p>
<?php if ($uid && !current_user()['is_admin']): ?>
<a class="link" href="<?= e(url('/account#applications')) ?>"><?= e(L('قدّم طلب خبير أو بائع','Apply for an expert or seller role')) ?> <?= icon('forward') ?></a>
<?php endif; ?>
</details>
<?php if (!$people): ?>
<section class="card center"><h2><?= e(L('لم يبلغ أحد هذا المستوى بعد','No one has earned this level yet')) ?></h2>
<p><?= e(L('إذا أفادتك إجابة، اختر «أفادتني» لمساعدة الآخرين في العثور على أصحاب الخبرة.',
    'When an answer helps you, select Helpful so others can find growers with practical experience.')) ?></p>
<a class="link" href="<?= e(url('/questions')) ?>"><?= e(L('تصفّح الأسئلة','Browse questions')) ?> <?= icon('forward') ?></a></section>
<?php else: ?>
<div class="grower-grid">
<?php foreach ($people as $id=>$grower): ?>
<article class="card grower-card" id="grower-<?= (int)$id ?>">
<div class="who"><span class="av" aria-hidden="true"><?= e(initial($grower['name'])) ?></span>
<div><h3><bdi><?= e($grower['name']) ?></bdi></h3><small><?= e(wilayat_name($grower['wilayat'])) ?></small></div></div>
<div><?= community_badge($grower,true) ?></div>
<p class="small"><?= e(sprintf(L('تقدير من %d من الأعضاء على %d من الإجابات','Recognised by %d members for %d answers'),$grower['supporters'],$grower['appreciated'])) ?></p>
<?php if ($id !== $uid): ?>
<p class="grower-risk" id="risk-<?= (int)$id ?>"><?= icon('warn') ?><?= e(grower_help_notice()) ?></p>
<a class="btn block" aria-describedby="risk-<?= (int)$id ?>" href="<?= e(url('/growers/'.$id.'/help')) ?>"><?= icon('chat') ?><?= e(L('اطلب مساعدة فردية','Request one-to-one help')) ?></a>
<?php else: ?><a class="btn ghost" href="<?= e(url('/growers/help')) ?>"><?= e(grower_help_title()) ?></a><?php endif; ?>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<div class="cta"><a class="link" href="<?= e(url('/experts')) ?>"><?= e(L('احجز مع خبير','Book an expert')) ?> <?= icon('forward') ?></a></div>
</div>
