<?php
// Pending text stays on this admin page until approval.
$now=now();
$expired=static fn(array $event): bool => (int)$event['ends_at'] < $now;
$when=static function (array $event): string {
    $start=(int)$event['starts_at'];
    $end=(int)$event['ends_at'];
    $label=fmt_date($start);
    if (date('Y-m-d',$end)!==date('Y-m-d',$start)) $label.=' – '.fmt_date($end);
    if ($event['has_time']) $label.=' · '.date('H:i',$start).' GST';
    return $label;
};
$upcoming=$past=[];
foreach ($rows as $event) {
    if ($expired($event)) $past[]=$event;
    else $upcoming[]=$event;
}
usort($upcoming,static fn($a,$b)=>$a['starts_at']<=>$b['starts_at']);
usort($past,static fn($a,$b)=>$b['ends_at']<=>$a['ends_at']);
$featureLabel=L('اعرض الفعالية ضمن الفعاليات المميزة','Feature this event');
?>
<div class="stack event-admin">
<section>
<div class="head"><h2><?= e(L('طلبات إدراج الفعاليات','Event submissions')) ?> · <?= count($pending) ?></h2>
<a class="link" href="<?= e(url('/events')) ?>"><?= e(L('عرض صفحة الفعاليات','View events page')) ?></a></div>
<?php if (!$pending): ?><p class="card muted"><?= e(L('لا توجد فعاليات بانتظار المراجعة.', 'No events awaiting review.')) ?></p><?php endif; ?>
<?php foreach ($pending as $x): $ended=$expired($x); ?>
<article class="card">
<div class="head"><h3 dir="auto"><?= e($x['title']) ?></h3>
<span class="badge <?= $ended?'warn':'sand' ?>"><?= e($when($x)) ?></span></div>
<div class="muted small"><?= e(L('قدّم الطلب','Submitted by')) ?> <bdi><?= e($x['applicant']) ?></bdi> · <?= e(fmt_date((int)$x['created_at'])) ?></div>
<div class="row2">
<div><strong><?= e(L('الجهة المنظمة','Organiser')) ?></strong><div dir="auto"><?= e($x['organiser']) ?></div></div>
<div><strong><?= e(L('المكان','Place')) ?></strong><div dir="auto"><?= e($x['place']) ?></div></div>
</div>
<p dir="auto" class="event-copy"><?= e($x['body']) ?></p>
<?php foreach (['website'=>L('الموقع الإلكتروني','Website'),'registration_url'=>L('رابط التسجيل','Registration link')] as $key=>$label): ?>
<?php if ($x[$key]!==''): ?>
<div class="small"><strong><?= e($label) ?></strong>
<div dir="ltr"><a target="_blank" rel="noopener noreferrer nofollow ugc" href="<?= e($x[$key]) ?>"><?= e($x[$key]) ?></a></div></div>
<?php endif; endforeach; ?>
<?php if ($x['registration_url']===''): ?><p class="small muted"><?= e(L('التسجيل عبر بيدار','Registration on Bidar')) ?></p><?php endif; ?>
<form method="post" class="cta"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
<?php if ($ended): ?><span class="badge warn"><?= e(L('انتهت الفعالية','Event ended')) ?></span>
<?php else: ?>
<label class="check"><input type="checkbox" name="featured" value="1"><span><?= e($featureLabel) ?></span></label>
<button class="btn small" name="act" value="event_approve"><?= e(L('اعتماد ونشر','Approve and publish')) ?></button>
<?php endif; ?>
<button class="btn ghost small danger" name="act" value="event_reject" data-confirm="<?= e(L('رفض هذا الطلب؟','Decline this request?')) ?>"><?= e(t('adm_reject')) ?></button>
</form>
</article>
<?php endforeach; ?>
</section>
<details class="card">
<summary><?= e(L('فعالية جديدة','New event')) ?></summary>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="event_new">
<p class="hint"><?= e(L('أدخل عنواناً بالعربية أو الإنجليزية أو باللغتين. ستُنشر الفعالية مباشرةً.', 'Enter a title in Arabic, English or both. This event will be published immediately.')) ?></p>
<div class="row2">
<label><?= e(L('العنوان بالعربية','Title (Arabic)')) ?><input name="title_ar" maxlength="200" lang="ar" dir="rtl"></label>
<label><?= e(L('العنوان بالإنجليزية','Title (English)')) ?><input name="title_en" maxlength="200" lang="en" dir="ltr"></label>
</div>
<div class="row2">
<label><?= e(L('التفاصيل بالعربية','Details (Arabic)')) ?><textarea name="body_ar" rows="3" maxlength="1500" lang="ar" dir="rtl"></textarea></label>
<label><?= e(L('التفاصيل بالإنجليزية','Details (English)')) ?><textarea name="body_en" rows="3" maxlength="1500" lang="en" dir="ltr"></textarea></label>
</div>
<div class="row2">
<label><?= e(L('التاريخ','Date')) ?><input type="date" name="date" required></label>
<label><?= e(L('وقت البدء بتوقيت عُمان','Start time (Oman time)')) ?><input type="time" name="time"></label>
<label><?= e(L('تاريخ الانتهاء','End date')) ?><input type="date" name="end_date"></label>
</div>
<div class="row2">
<label><?= e(L('المكان','Place')) ?><input name="place" dir="auto" maxlength="160"></label>
<label><?= e(L('الجهة المنظمة','Organiser')) ?><input name="organiser" dir="auto" maxlength="120"></label>
</div>
<div class="row2">
<label><?= e(L('الموقع الإلكتروني','Website')) ?><input type="url" name="website" dir="ltr" maxlength="1000" placeholder="https://"></label>
<label><?= e(L('رابط التسجيل','Registration link')) ?><input type="url" name="link" dir="ltr" maxlength="1000" placeholder="https://">
<span class="hint"><?= e(L('اترك الحقل فارغاً للتسجيل عبر بيدار.', 'Leave blank for registration on Bidar.')) ?></span></label>
</div>
<div class="cta">
<label class="check"><input type="checkbox" name="featured" value="1"><span><?= e($featureLabel) ?></span></label>
<button class="btn"><?= e(L('نشر الفعالية','Publish event')) ?></button>
</div>
</form>
</details>
<?php foreach ([$upcoming,$past] as $archived=>$events): ?>
<section>
<h2><?= e($archived?L('الفعاليات السابقة','Past events'):L('الفعاليات القادمة','Upcoming events')) ?> · <?= count($events) ?></h2>
<?php if (!$events): ?><p class="muted"><?= e(t('none_yet')) ?></p><?php endif; ?>
<?php foreach ($events as $x): $id=(int)$x['id']; ?>
<article class="card">
<div class="head"><h3 dir="auto"><?= e(pick($x,'title')) ?></h3>
<?php if (!$archived && $x['featured']): ?><span class="badge ok"><?= e(L('مميزة','Featured')) ?></span><?php endif; ?></div>
<p class="small muted"><?= e($when($x)) ?><?php if ($x['place']!==''): ?> · <bdi><?= e($x['place']) ?></bdi><?php endif; ?></p>
<div class="cta">
<?php if (!empty($x['edition'])):
    [$actionUrl,$actionLabel]=calendar_action($x,(bool)$archived); ?>
<a class="link" target="_blank" rel="noopener noreferrer" href="<?= e($actionUrl ?: $x['website']) ?>"><?= e($actionLabel ?: L('الموقع الإلكتروني','Website')) ?></a>
<?php elseif ($x['registration_url']===''): ?>
<a class="link" href="<?= e(url('/events/attendees?id='.$id)) ?>"><?= e(L('المسجّلون','Attendees')) ?> (<?= (int)$x['attendee_count'] ?>)</a>
<?php else: ?>
<a class="link" target="_blank" rel="noopener noreferrer nofollow ugc" href="<?= e($x['registration_url']) ?>"><?= e(L('رابط التسجيل','Registration link')) ?></a>
<?php endif; ?>
<?php if (!$archived): ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
<input type="hidden" name="featured" value="<?= $x['featured']?'0':'1' ?>">
<button class="btn ghost small" name="act" value="event_feature"><?= e($x['featured']?L('إزالة التمييز','Stop featuring'):$featureLabel) ?></button>
</form>
<?php endif; ?>
<?= $del('event_del',$id) ?>
</div>
</article>
<?php endforeach; ?>
</section>
<?php endforeach; ?>
</div>
