<?php $filtered=$query!=='' || $tag!=='' || $wilayat!==''; ?>
<div class="stack xb-directory">
<header class="xb-top">
  <div><a class="xb-parent" href="<?= e(url('/expert-advice')) ?>"><?= e(L('استشارة الخبراء','Expert Advice')) ?></a>
  <h1><?= e(L('احجز مع خبير','Book an expert')) ?></h1></div>
  <?php if (current_user()): ?><a class="btn ghost small" href="<?= e(url('/quotes')) ?>"><?= icon('calendar') ?><?= e(L('حجوزاتي','My bookings')) ?></a><?php endif; ?>
  <p><?= e(L('اختر خبيراً وأرسل طلبك. يكتمل الحجز عندما تقبل الموعد والسعر المقترحين.', 'Choose an expert and send a request. Your booking is confirmed when you accept the proposed time and price.')) ?></p>
</header>
<?php if ($total): ?>
<form class="xb-filters" method="get" action="<?= e(url('/experts')) ?>">
  <label class="field"><?= e(L('بحث','Search')) ?><input name="s" type="search" dir="auto" value="<?= e($query) ?>" maxlength="80" placeholder="<?= e(L('اسم أو محصول أو موضوع','Name, crop or topic')) ?>"></label>
  <label class="field"><?= e(L('التخصص','Expertise')) ?><select name="tag">
    <option value=""><?= e(L('كل التخصصات','All expertise')) ?></option>
    <?php foreach ($tags as $name): ?><option dir="auto" value="<?= e($name) ?>" <?= plain($tag)===plain($name)?'selected':'' ?>><?= e($name) ?></option><?php endforeach; ?>
  </select></label>
  <label class="field"><?= e(L('ولاية الخبير','Expert’s wilayat')) ?><select name="wilayat">
    <option value=""><?= e(L('جميع الولايات','All wilayats')) ?></option><?= opts(wilayats(),$wilayat) ?>
  </select></label>
  <button class="btn"><?= icon('search') ?><?= e(L('بحث','Search')) ?></button>
</form>
<?php if ($filtered): ?><div class="head"><strong><?= e(sprintf(L('النتائج (%d)','Results (%d)'),count($rows))) ?></strong><a class="link" href="<?= e(url('/experts')) ?>"><?= e(L('إزالة عوامل التصفية','Clear filters')) ?></a></div><?php endif; ?>
<?php endif; ?>
<?php if ($rows): ?>
<div class="xb-grid"><?php foreach ($rows as $x) echo expert_card($x); ?></div>
<p class="small muted"><?= e(L('تتحقق اللجنة من نتائج الخبراء الميدانيين ومؤهلات الخبراء المعتمدين. تقتصر التقييمات على أصحاب الحجوزات المكتملة.', 'The panel checks field masters’ results and certified experts’ credentials. Only clients with completed bookings can leave ratings.')) ?></p>
<?php else: ?>
<section class="card xb-empty">
  <h2><?= e($total ? L('لم نجد خبيراً مطابقاً','No experts match these filters') : L('لا يوجد خبراء متاحون للحجز حالياً','No experts are available to book yet')) ?></h2>
  <p><?= e($total ? L('جرّب ولاية أخرى أو ابحث باسم المحصول.', 'Try a different wilayat or search by crop name.') : L('تظهر هنا الملفات بعد موافقة فريق بيدار. يمكنك طرح سؤالك في المجتمع مجاناً.', 'Profiles appear here after admin approval. You can ask the community for free in the meantime.')) ?></p>
  <div class="cta"><a class="btn" href="<?= e(url('/ask')) ?>"><?= icon('chat') ?><?= e(L('اسأل المجتمع','Ask the community')) ?></a>
  <a class="link" href="<?= e(url('/expert-advice')) ?>"><?= e(L('تصفّح الأدلة','Explore guides')) ?></a></div>
</section>
<?php endif; ?>
<div class="xb-apply"><strong><?= e(L('هل لديك خبرة زراعية؟','Do you have agricultural expertise?')) ?></strong>
<a class="link" href="<?= e(expert_apply_url()) ?>"><?= e(L('سجّل كخبير','Join as an expert')) ?> <?= icon('forward') ?></a></div>
</div>
