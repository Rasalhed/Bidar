<?php if (!$rows): ?><div class="card center"><p><?= e(t('none_yet')) ?></p></div><?php endif; ?>
<?php foreach ($rows as $v):
    $expert = $v['kind']==='expert';
    $shop = $v['kind']==='shop';
    $profile = null;
    $invalid = false;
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
<?php if ($v['doc_path']!==''): ?><p><a href="<?= e(url('/uploads/'.$v['doc_path'])) ?>" target="_blank" rel="noopener"><?= e(L('المستند','Document')) ?></a></p><?php endif; ?>
<?php endif; ?>
<?php if ($v['banned']): ?>
<p class="notice"><?= e(L('لا يمكن قبول طلب حساب معلّق.', 'Suspended accounts cannot be approved.')) ?></p>
<?php endif; ?>
<form method="post" class="xa-choice"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
<?php if (!$invalid && !$v['banned']): ?>
<?php if ($expert): ?>
<div class="form"><?= view('admin_expert_level',['account'=>(int)$v['user_id'],'level'=>$v['expert_level'],'application'=>true]) ?></div>
<?php endif; ?>
<button class="btn small" name="act" value="verif_ok"><?= e(t('adm_approve')) ?></button>
<?php endif; ?>
<button class="btn ghost small danger" name="act" value="verif_no" formnovalidate data-confirm="<?= e(L('رفض هذا الطلب؟','Decline this request?')) ?>"><?= e(L('رفض','Decline')) ?></button>
</form>
</article>
<?php endforeach; ?>
