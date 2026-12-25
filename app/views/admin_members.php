<?php if (isset($member)): ?>
<section class="stack solo">
<h1><?= e(L('حذف حساب عضو','Delete a member account')) ?></h1>
<div class="card">
<h2><bdi><?= e($member['name']) ?></bdi></h2>
<p><bdi><?= e($member['email']) ?></bdi> · #<?= (int)$member['id'] ?></p>
<p><?= e(L('يحذف هذا الحساب نهائياً مع حديقته ومحادثاته وفحوصه وصوره وطلبات التوثيق. تُحذف أيضاً أسئلته وردودها وإجاباته وإعلاناته والطلبات وعروض الأسعار والمراجعات المرتبطة بالحساب.',
    'This permanently removes the account, garden, chat history, diagnoses, photos and verification requests. It also removes question threads and their replies, answers, listings and the account’s orders, quotes and reviews.')) ?></p>
<p><?= e(L('لإيقاف الدخول مؤقتاً مع حفظ البيانات اختر تعليق الحساب.', 'To block access temporarily and keep the records, suspend the account.')) ?></p>
<form method="post" class="form" action="<?= e(url($back)) ?>">
<?= csrf_field() ?><input type="hidden" name="act" value="delete_member"><input type="hidden" name="id" value="<?= (int)$member['id'] ?>">
<input type="hidden" name="token" value="<?= e($token) ?>">
<label><?= e(t('type_delete')) ?><input name="confirm" required dir="ltr" pattern="DELETE" autocomplete="off"></label>
<label><?= e(L('كلمة مرور حساب المسؤول الخاص بك','Your administrator password')) ?><input name="password" type="password" required autocomplete="current-password" dir="ltr"></label>
<div class="cta"><a href="<?= e(url($back)) ?>" class="btn ghost"><?= e(L('إلغاء','Cancel')) ?></a>
<button type="submit" class="btn danger"><?= e(L('حذف نهائي','Delete permanently')) ?></button></div>
</form></div>
</section>
<?php return; endif; ?>
<section class="stack">
<h2><?= e(t('adm_users')) ?> · <?= (int)$total ?></h2>
<div class="card"><a class="link" href="<?= e(url('/admin?tab=users&status=founding')) ?>"><?= e($states['founding']) ?> · <?= active_founding_experts() ?></a>
<p class="small muted"><?= e(L('الهدف عند الإطلاق من 30 إلى 50 خبيراً مؤسساً.', 'Launch target of 30–50 founding experts.')) ?></p></div>
<form class="filters" method="get" action="<?= e(url('/admin')) ?>">
<input type="hidden" name="tab" value="users">
<?php $hint=L('الاسم أو البريد أو الهاتف','Name, email or phone'); ?>
<input name="s" type="search" maxlength="190" dir="auto" value="<?= e($search) ?>" placeholder="<?= e($hint) ?>" aria-label="<?= e($hint) ?>">
<select name="status" aria-label="<?= e(L('حالة الحساب','Account status')) ?>"><?= opts2($states,$status) ?></select>
<button class="btn small"><?= e(t('filter')) ?></button>
</form>
<?php if (!$rows): ?><p><?= e(L('لم نجد حساباً مطابقاً.','No accounts match your search.')) ?></p><?php endif; ?>
<?php foreach ($rows as $r):
    $id = (int)$r['id'];
    $suspended = (bool)$r['banned']; ?>
<article class="card stack">
<div>
<span class="badge <?= $suspended?'sand':'ok' ?>"><?= e($states[$r['is_admin']?'admin':($suspended?'suspended':'active')]) ?></span>
<strong><bdi><?= e($r['name']) ?></bdi></strong> <?= user_badge($r) ?>
<p><bdi><?= e($r['email']) ?></bdi><?php if ($r['phone']!==''): ?> · <bdi dir="ltr">+<?= e($r['phone']) ?></bdi><?php endif; ?></p>
<small class="muted">#<?= $id ?> · <?= e(L('تاريخ الانضمام','Joined').' '.fmt_date((int)$r['created_at'])) ?></small>
</div>
<?php if (!$r['is_admin']): ?>
<?php if ($r['expert_level']!=='' && pref($id,'expert_approved_level')!==$r['expert_level']): ?>
<p class="notice"><?= e(L('أكّد مراجعة اللجنة لنشر هذا الملف.', 'Confirm a panel review to publish this profile.')) ?></p>
<?php endif; ?>
<details class="more"><summary><?= e(L('صلاحيات الخبير والبائع','Expert and seller permissions')) ?></summary>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="user"><input type="hidden" name="id" value="<?= $id ?>">
<?= view('admin_expert_level',['account'=>$id,'level'=>$r['expert_level'],'application'=>false]) ?>
<p class="hint"><?= e(L('أدِر الصلاحيات الحالية هنا، وراجع طلبات البائعين الجدد في قائمة الطلبات.', 'Manage existing seller access here. Approve new applications in the review queue.')) ?>
<a class="link" href="<?= e(url('/admin?tab=verify')) ?>"><?= e(L('طلبات الخبراء والباعة', 'Expert & seller requests')) ?></a></p>
<?php if ($r['shop_name']!=='' || $r['seller_verified']): ?>
<label><?= e(t('adm_shop_name')) ?><input name="shop_name" maxlength="120" value="<?= e($r['shop_name']) ?>"></label>
<?php endif; ?>
<?php if ($r['seller_verified']): ?>
<input type="hidden" name="licence_controls" value="1">
<label class="check"><input type="checkbox" name="seller_verified" value="1" checked> <span><?= e(t('adm_seller_verified')) ?></span></label>
<?php endif; ?>
<button class="btn small"><?= e(t('save')) ?></button></form></details>
<?php if (seller_can_list($r)): ?>
<details class="more"><summary><?= e(L('البائع المسجّل','Registered seller')) ?>
<?php if ($r['seller_cr_number']!==''): ?> · <bdi><?= e($r['registered_name']) ?></bdi> · <bdi dir="ltr"><?= e($r['seller_cr_number']) ?></bdi><?php endif; ?></summary>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="seller_identity"><input type="hidden" name="id" value="<?= $id ?>">
<p class="hint"><?= e(L('تظهر هذه البيانات في جميع إعلانات هذا البائع.', 'These details appear on all listings for this seller.')) ?></p>
<label><?= e(L('اسم البائع كما ورد في السجل التجاري','Seller name as shown on the CR')) ?>
<input name="registered_name" maxlength="200" required dir="auto" autocomplete="off" value="<?= e($r['registered_name']) ?>"></label>
<label><?= e(L('رقم السجل التجاري','Commercial registration number')) ?>
<input name="seller_cr_number" type="text" inputmode="numeric" dir="ltr" autocomplete="off" required minlength="4" maxlength="10"
    pattern="[0-9٠-٩۰-۹০-৯०-९]{4,10}" value="<?= e($r['seller_cr_number']) ?>"></label>
<a class="link" href="<?= e(SELLER_REGISTER_URL) ?>" target="_blank" rel="noopener noreferrer"><?= icon('world') ?> <?= e(L('البحث في السجل التجاري العُماني','Check the Oman Business Register')) ?></a>
<label class="check"><input type="checkbox" name="cr_checked" value="1" required>
<span><?= e(L('طابقت اسم البائع ورقمه مع السجل التجاري.', 'I checked the seller name and number against the commercial registration.')) ?></span></label>
<button class="btn small"><?= e(t('save')) ?></button></form></details>
<?php endif; ?>
<div class="cta">
<form method="post" class="inline"<?= $suspended?'':' data-confirm="'.e(sprintf(L('تعليق حساب %s؟ ستنتهي الجلسات وتُفصل الأجهزة وتُلغى عمليات الري المعتمدة المعلّقة.', 'Suspend %s? This ends sessions, unpairs devices and cancels pending approved watering runs.'),$r['name'])).'"' ?>>
<?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
<button class="btn small <?= $suspended?'':'ghost' ?>" name="act" value="<?= $suspended?'unban':'ban' ?>"><?= e($suspended?L('إعادة التفعيل','Reactivate'):L('تعليق الحساب','Suspend')) ?></button>
</form>
<a class="link danger" href="<?= e(url($back.'&remove='.$id)) ?>"><?= e(t('delete_account')) ?></a>
</div>
<?php endif; ?>
</article>
<?php endforeach; ?>
<?= $pager ?>
</section>
