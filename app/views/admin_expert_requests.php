<?php if (!$rows): ?><div class="card center"><p><?= e(t('none_yet')) ?></p></div><?php endif; ?>
<?php foreach ($rows as $v):
    $expert = $v['kind']==='expert';
    $shop = $v['kind']==='shop';
    $profile = null;
    $invalid = false;
    $missing = !$expert && !seller_request_complete($v);
    try { $profile = $shop ? seller_application_read($v) : expert_application_read($v); }
    catch (DomainException $e) { $invalid=true; }
    $requested = $expert ? ($profile['requested_level'] ?? pref((int)$v['user_id'],'requested_level')) : '';
    $kind = $expert
        ? ($v['expert_level']!=='' ? L('تعديل ملف خبير','Expert profile update') : L('طلب خبير','Expert application'))
        : ($shop ? L('طلب بائع','Seller application') : L('بائع مبيدات','Pesticide seller'));
?>
<article class="xa-review card">
<header class="head"><h2><bdi><?= e($v['name']) ?></bdi></h2><span class="badge sand"><?= e($kind) ?></span></header>
<div class="small muted"><bdi><?= e($v['email']) ?></bdi>
<?php if ($v['wilayat']): ?> · <?= e(wilayat_name($v['wilayat'])) ?><?php endif; ?>
 · <?= e(fmt_date((int)$v['created_at'])) ?></div>
<?php if (isset(expert_levels()[$requested])): ?>
<p><?= e(L('المستوى المطلوب','Requested level')) ?> · <strong><?= e(expert_level_name($requested)) ?></strong></p>
<?php elseif (in_array($requested,['member','experienced'],true)): ?>
<p><?= e(L('المستوى المختار عند التسجيل','Level chosen at signup').' · '.membership_options()[$requested]) ?></p>
<?php endif; ?>
<?php if ($invalid): ?>
<p class="notice"><?= e(L('تعذّرت قراءة الملف. ارفض الطلب ليتمكن العضو من إعادة التقديم.', 'Unreadable profile. Decline this request to let the member resubmit.')) ?></p>
<?php elseif ($shop): ?>
<p><?= e(t('adm_shop_name')) ?> · <strong><bdi><?= e($profile['shop_name']) ?></bdi></strong></p>
<div class="xa-private"><strong><?= e(L('ملاحظة خاصة للإدارة','Private note for the review team')) ?></strong><p dir="auto"><?= e($profile['note']) ?></p></div>
<p class="small muted"><?= e(L('تتيح الموافقة للعضو نشر إعلانات باسم المحل. يتطلب بيع المنتجات المقيّدة توثيقاً منفصلاً.', 'Approval lets this member post listings under the shop name. Restricted products require separate verification.')) ?></p>
<?php elseif ($profile): ?>
<?php if ($profile['expert_title']!==''): ?><strong dir="auto"><?= e($profile['expert_title']) ?></strong><?php endif; ?>
<p dir="auto"><?= e($profile['expert_bio']) ?></p>
<div class="tags"><?php foreach (explode(', ',$profile['expert_specialties']) as $tag): ?><bdi class="badge ok"><?= e($tag) ?></bdi><?php endforeach; ?></div>
<?php if ($profile['note']!==''): ?>
<div class="xa-private"><strong><?= e(L('ملاحظة خاصة للإدارة','Private note for the review team')) ?></strong><p dir="auto"><?= e($profile['note']) ?></p></div>
<?php endif; ?>
<?php else: ?>
<?= nl2p((string)$v['note']) ?>
<?php if ($expert && !empty($v['doc_path'])): ?><p><a href="<?= e(url('/uploads/'.$v['doc_path'])) ?>" target="_blank" rel="noopener"><?= e(L('المستند','Document')) ?></a></p><?php endif; ?>
<?php endif; ?>
<?php if ($missing): ?>
<p class="notice"><?= e(L('لا يمكن قبول الطلب قبل إرفاق رقم السجل التجاري وشهادته.', 'This application needs a CR number and certificate before approval.')) ?></p>
<?php elseif (!$expert): ?>
<div class="card stack">
    <strong><?= e(L('رقم السجل التجاري','Commercial registration number')) ?> · <bdi dir="ltr"><?= e($v['cr_number']) ?></bdi></strong>
    <p><?= e(L('طابق الشهادة مع السجل الرسمي قبل الموافقة.', 'Check the certificate against the official register before approving.')) ?></p>
    <div class="cta">
        <a class="link" href="<?= e(url('/admin/seller-document?id='.(int)$v['id'].'&purpose=cr')) ?>"><?= icon('note') ?> <?= e(L('تنزيل الشهادة','Download certificate')) ?></a>
        <?php if (!empty($v['has_licence'])): ?>
        <a class="link" href="<?= e(url('/admin/seller-document?id='.(int)$v['id'].'&purpose=licence')) ?>"><?= icon('note') ?> <?= e(L('تنزيل مستند الترخيص','Download licence document')) ?></a>
        <?php endif; ?>
        <a class="link" href="<?= e(SELLER_REGISTER_URL) ?>" target="_blank" rel="noopener noreferrer"><?= icon('world') ?> <?= e(L('البحث في السجل التجاري العُماني','Check the Oman Business Register')) ?></a>
    </div>
</div>
<?php endif; ?>
<?php if ($v['banned']): ?>
<p class="notice"><?= e(L('لا يمكن قبول طلب حساب معلّق.', 'Suspended accounts cannot be approved.')) ?></p>
<?php endif; ?>
<form method="post" class="xa-choice"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
<?php if (!$invalid && !$v['banned'] && !$missing): ?>
<?php if ($expert): ?>
<div class="form"><?= view('admin_expert_level',['account'=>(int)$v['user_id'],'level'=>$v['expert_level'],'application'=>true]) ?></div>
<?php else: ?>
<label><?= e(L('اسم البائع كما ورد في السجل التجاري','Seller name as shown on the CR')) ?>
<input name="registered_name" maxlength="200" required dir="auto" autocomplete="off"
    value="<?= e(($v['seller_cr_number']??'')===$v['cr_number'] ? $v['registered_name'] : '') ?>">
<span class="hint"><?= e(L('تظهر هذه البيانات في جميع إعلانات هذا البائع.', 'These details appear on all listings for this seller.')) ?></span></label>
<label class="check"><input type="checkbox" name="cr_checked" value="1" required>
<span><?= e(L('تحققت من أن السجل التجاري ساري المفعول ويطابق منشأة مقدّم الطلب.', 'I checked that the registration is active and matches the applicant’s business.')) ?></span></label>
<?php endif; ?>
<button class="btn small" name="act" value="verif_ok"><?= e(t('adm_approve')) ?></button>
<?php endif; ?>
<button class="btn ghost small danger" name="act" value="verif_no" formnovalidate data-confirm="<?= e(L('رفض هذا الطلب؟','Decline this request?')) ?>"><?= e(L('رفض','Decline')) ?></button>
</form>
</article>
<?php endforeach; ?>
