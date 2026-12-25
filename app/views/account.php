<?php $chev = '<span class="end">' . icon('chev') . '</span>'; $link = fn(string $href, string $ic, string $label, int $n = 0) => '<a href="' . e(url($href)) . '">' . icon($ic) . '<span class="grow">' . e($label) . '</span>' . ($n ? '<span class="count">' . $n . '</span>' : '') . $chev . '</a>'; ?>
<div class="stack solo">
<h1 class="sr"><?= e(t('nav_account')) ?></h1>
<details class="card"><summary><span class="who"><span class="av"><?= e(initial((string)$u['name'])) ?></span><span><b><?= e($u['name']) ?></b><small><?= e(implode(' · ', array_filter([wilayat_name($u['wilayat']), kind_name($u['kind']), membership_options()[is_expert($u) ? $u['expert_level'] : (experienced_grower((int)$u['id']) ? 'experienced' : 'member')], $u['seller_verified'] ? t('verified_seller') : '']))) ?></small></span></span></summary>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="profile"><input type="hidden" name="notify" value="<?= $u['notify'] ? 1 : 0 ?>">
<label><?= e(t('f_name')) ?><input name="name" value="<?= e($u['name']) ?>" required maxlength="80" autocomplete="name"></label><label><?= e(t('f_phone')) ?> <span class="optional"><?= e(L('(اختياري)', '(optional)')) ?></span><input name="phone" type="tel" value="<?= e($u['phone']) ?>" autocomplete="tel" dir="ltr"><span class="hint"><?= e(L('أضف رقمك إذا أردت أن يتواصل معك الأعضاء بشأن إعلاناتك.', 'Add a number if you want members to contact you about your listings.')) ?></span></label>
<?= view('location_picker',['place'=>account_place((int)$u['id']) ?? ['wilayat'=>$u['wilayat']]]) ?>
<a class="link small" href="<?= e(url('/garden/forecast')) ?>"><?= e(L('موقع الحديقة والطقس مستقلان عن الحساب','Manage garden location and weather separately')) ?></a>
<button class="btn" type="submit"><?= e(t('save')) ?></button></form></details>
<?php if ($u['is_admin'] || is_expert($u)): ?><section><h2><?= e(L('عملك', 'Your work')) ?></h2><div class="lc"><?php if ($u['is_admin']) echo $link('/admin', 'shield', t('admin'), $todo); if (is_expert($u)) echo $link('/heal/expert', 'cam', L('بانتظار رأيك', 'Waiting for your opinion'), $review); ?></div></section><?php endif; ?>
<nav class="lc" aria-label="<?= e(t('nav_account')) ?>"><?= $link('/garden', 'garden', L('نباتاتي', 'My plants')) . $link('/heal/mine', 'cam', L('فحوصي السابقة', 'My past checks')) . $link('/my-listings', 'market', L('إعلاناتي وطلباتي', 'My listings and orders')) . $link('/growers/help','chat',grower_help_title()) . $link('/quotes', 'chat', L('حجوزاتي', 'My bookings')) . $link('/my-groups', 'community', L('مجموعاتي', 'My groups')) . $link('/saved', 'save', L('المحفوظات', 'Saved pages')) ?></nav>
<section><?= sh(t('my_questions'), '/ask', t('ask_new')) ?>
<?php if (!$myq): ?><p class="muted"><?= e(L('لم تكتب سؤالاً أو منشوراً بعد.', 'You haven’t posted yet.')) ?></p>
<?php else: ?><ul class="rows">
<?php foreach ($myq as $r): ?><li>
<a class="grow" href="<?= e(url('/questions/' . $r['id'])) ?>" dir="auto"><?= $r['status']==='visible' ? post_text('q.title',(int)$r['id'],$r['title']) : e($r['title']) ?><span class="sub"><?= e(answers_text((int)$r['answers_count']) . ' · ' . ago((int)$r['created_at'])) ?></span></a>
<?= forum_delete_link($r,null,true) ?>
</li><?php endforeach; ?></ul><?php endif; ?></section>
<section><h2><?= e(L('الإعدادات', 'Settings')) ?></h2><div class="lc">
<div class="account-language"><?= icon('world') ?><span class="grow"><?= e(L('اللغة', 'Language')) ?></span><?= language_links() ?></div>
<?= $link('/notifications/settings', 'bell', L('التنبيهات والبريد', 'Notifications and email')) ?>
<?= $link('/expert/apply','user', expert_application_pending((int)$u['id']) ? L('طلب الخبير قيد المراجعة','Expert application pending') : (is_expert($u) ? L('إدارة ملف الخبير','Manage expert profile') : L('قدّم طلبك كخبير','Apply as an expert'))) ?>
<?php if (!$u['seller_verified']) echo $link('/verify', 'shield', L('اطلب توثيق البائع', 'Get verified as a seller')); ?></div></section>
<form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit" class="btn ghost block"><?= e(t('logout')) ?></button></form>
<?php if (!$u['is_admin']): ?>
<details class="more"><summary><?= e(t('delete_account')) ?></summary><p class="small"><?= e(L('يحذف هذا حسابك ونباتاتك وفحوصك وأسئلتك وإعلاناتك نهائياً.', 'This permanently deletes your account, plants, photo checks, questions and listings.')) ?></p><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="delete_account"><label><?= e(t('type_delete')) ?><input name="confirm" autocomplete="off" dir="ltr"></label><button class="btn danger" type="submit"><?= e(t('delete_account')) ?></button></form></details>
<?php endif; ?>
</div>
