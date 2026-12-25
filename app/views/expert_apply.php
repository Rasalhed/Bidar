<?php
$approved = is_expert($u);
$intent = pref((int)$u['id'],'requested_level');
$requested = $profile['requested_level'] ?? ($approved && !$pending ? $u['expert_level'] : $intent);
$requestedTitle = L('المستوى المطلوب','Requested level');
$choices = [
    L('الري','Irrigation'), L('أمراض النباتات','Plant diseases'), L('التربة','Soil'),
    L('النخيل','Date palms'), L('أشجار الفاكهة','Fruit trees'), L('التقليم','Pruning'),
    L('الخضروات','Vegetables'), L('تنسيق الحدائق','Landscaping')
];
?>
<div class="solo stack xa-apply">
<header class="pagehead"><h1><?= e($title) ?></h1>
<?php if ($approved): ?>
<a class="link" href="<?= e(url('/expert/'.$u['id'])) ?>"><?= e(L('عرض ملفي العام','View public profile')) ?> <?= icon('forward') ?></a>
<?php endif; ?></header>
<?php if ($u['is_admin']): ?>
<p class="notice"><?= e(L('للتقديم، استخدم حساب عضو عادي.', 'Use a member account to apply.')) ?></p>
<?php elseif ($pending): ?>
<section class="card xa-state">
<h2><?= icon('clock') ?> <?= e(L('قيد المراجعة','Under review')) ?></h2>
<p><?= e($approved ? L('سيظلّ ملفك الحالي منشوراً حتى نراجع تعديلاتك.', 'Your existing profile stays public while we review your changes.')
    : L('وصلنا طلبك. سيظهر ملفك للحجز بعد موافقة الإدارة.', 'We received your application. Your profile will be available for bookings once an administrator approves it.')) ?></p>
<?php if (isset(expert_levels()[$requested])): ?><p><?= e($requestedTitle.' · '.expert_level_name($requested)) ?></p><?php endif; ?>
<small><?= e(L('تاريخ التقديم','Submitted').' · '.fmt_date((int)$pending['created_at'])) ?></small>
</section>
<?php if ($pending['level']===EXPERT_APPLICATION_FORMAT): ?>
<section class="card xa-preview"><h2><bdi><?= e($u['name']) ?></bdi></h2>
<?php if ($profile['expert_title']): ?><p dir="auto" class="muted"><?= e($profile['expert_title']) ?></p><?php endif; ?>
<p dir="auto"><?= e($profile['expert_bio']) ?></p><div class="tags">
<?php foreach (explode(', ',$profile['expert_specialties']) as $tag): ?><bdi class="badge ok"><?= e($tag) ?></bdi><?php endforeach; ?>
</div></section>
<?php endif; ?>
<?php else: ?>
<?php if (($latest['status']??'')==='rejected'): ?>
<p class="notice"><?= e(L('لم تُقبل آخر نسخة. يمكنك تعديل بياناتك وإعادة تقديم الطلب.', 'Your most recent submission was declined. You can revise it and apply again.')) ?></p>
<?php elseif ($approved): ?>
<p><?= e(L('تراجع الإدارة التعديلات قبل نشرها. يبقى ملفك الحالي ظاهراً حتى الموافقة.', 'An administrator reviews each change. Your current profile stays visible until the update is approved.')) ?></p>
<?php else: ?>
<p><?= e(L('تضمّ لجنة بيدار عضواً من الفريق المؤسس واثنين أو ثلاثة من المختصين الزراعيين المتطوعين. تراجع اللجنة طلبك ثم يقرّر المسؤول الموافقة على نشر ملفك وإتاحة الحجز.',
    'A Bidar founding team member and two or three volunteer agronomists review your application. An administrator must approve your profile before it appears in the directory or accepts bookings.')) ?></p>
<?php endif; ?>
<?= errs($err) ?>
<form class="form xa-form" method="post" action="<?= e(url('/expert/apply')) ?>" data-expert-profile>
<?= csrf_field() ?>
<section class="card form">
<?php if (!$approved && in_array($intent,['member','experienced'],true)): ?>
<p class="small muted"><?= e(L('المستوى المختار عند التسجيل','Level chosen at signup').' · '.membership_options()[$intent]) ?></p>
<?php endif; ?>
<fieldset>
<legend><?= e($requestedTitle) ?></legend>
<?php foreach ([
    'field'=>L('اذكر نتيجة عملية يمكن للجنة التحقّق منها.', 'Describe a practical result the panel can check.'),
    'certified'=>L('اذكر مؤهلاتك المهنية لتتحقّق منها اللجنة.', 'List your professional qualifications for the panel to check.'),
] as $code=>$help): ?>
<label class="check"><input type="radio" name="requested_level" value="<?= e($code) ?>" <?= $requested===$code?'checked':'' ?> required>
<span><strong><?= e(expert_level_name($code)) ?></strong><br><?= e($help) ?></span></label>
<?php endforeach; ?>
</fieldset>
<div class="xa-identity"><span class="av g"><?= e(initial($u['name'])) ?></span>
<div><h2><bdi><?= e($u['name']) ?></bdi></h2>
<p class="muted small"><?= e(implode(' · ',array_filter([wilayat_name($u['wilayat']),L('ملفك العام','Public profile')]))) ?></p></div></div>
<label><?= e(L('المسمّى المهني (اختياري)','Professional title (optional)')) ?>
<input name="expert_title" maxlength="120" dir="auto" value="<?= e($profile['expert_title']) ?>" placeholder="<?= e(L('مثال، مهندس ري','e.g. Irrigation engineer')) ?>"></label>
<label><?= e(L('نبذة قصيرة','Short summary')) ?>
<textarea name="expert_bio" rows="4" dir="auto" required minlength="20" maxlength="360" placeholder="<?= e(L('اذكر المحاصيل التي تعمل عليها وخبرتك ونوع المشكلات التي تعالجها.', 'Describe the crops you work with, your experience and the problems you solve.')) ?>"><?= e($profile['expert_bio']) ?></textarea>
<span class="hint"><?= e(L('من 20 إلى 360 حرفاً. تجنّب كتابة بيانات الاتصال الخاصة.', '20 to 360 characters. Leave out private contact details.')) ?></span></label>
<label><?= e(L('وسوم التخصص','Expertise tags')) ?>
<input name="expert_specialties" dir="auto" required maxlength="255" value="<?= e($profile['expert_specialties']) ?>" placeholder="<?= e(L('التربة، الري، النخيل','Soil, Irrigation, Date palms')) ?>">
<span class="hint"><?= e(L('أضف من تخصّص واحد إلى 8 تخصّصات، وافصل بينها بفواصل. الحد الأقصى 40 حرفاً لكل وسم.', 'Enter 1 to 8 tags separated by commas. Use up to 40 characters per tag.')) ?></span></label>
<div class="xa-choices" hidden role="group" aria-label="<?= e(L('تخصّصات مقترحة','Suggested expertise tags')) ?>">
<?php foreach ($choices as $tag): ?><button class="xa-tag" type="button" aria-pressed="false"><?= e($tag) ?></button><?php endforeach; ?>
</div>
</section>
<section class="card form">
<label><?= e(L('ملاحظات للإدارة (اختياري)','Note for the review team (optional)')) ?>
<textarea name="note" rows="3" dir="auto" maxlength="800"><?= e($profile['note']) ?></textarea>
<span class="hint"><?= e(L('تبقى هذه الملاحظة خاصة باللجنة والإدارة.', 'Only the panel and administrators can see this note.')) ?></span></label>
</section>
<?= post_translation_notice() ?>
<button class="btn" type="submit"><?= e($approved ? L('إرسال التعديلات للمراجعة','Submit changes for review') : L('إرسال الطلب للمراجعة','Submit for review')) ?><?= icon('forward') ?></button>
</form>
<?php endif; ?>
<div class="cta"><?php if ($approved): ?><a class="btn ghost small" href="<?= e(url('/quotes')) ?>"><?= e(L('حجوزاتي','My bookings')) ?></a><?php endif; ?>
<a class="link" href="<?= e(url('/expert-advice')) ?>"><?= e(L('استشارة الخبراء','Expert Advice')) ?></a></div>
</div>
