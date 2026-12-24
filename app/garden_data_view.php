<?php
declare(strict_types=1);

function gd_summary(array $row): string
{
    $bits=[];
    foreach($row as $k=>$v) if(!in_array($k,['kind','ref','_id'],true)) $bits[]=$k.' = '.$v;
    return implode(' · ',$bits);
}

function garden_positions_view(int $uid): void
{
    $positions=gd_positions(gd_inventory($uid));
    if(!$positions) return;
    ksort($positions,SORT_NATURAL); ?>
<section class="card"><h2><?= e(L('المواقع المشتركة والموسمية','Shared and seasonal positions')) ?></h2>
<p><?= e(L('سجل المواقع المستوردة منفصل عن شبكة الرسم السريع أدناه.','Imported positions are listed separately from the quick sketch below.')) ?> <a href="<?= e(url('/garden/data')) ?>"><?= e(L('السجلات','Records')) ?></a></p>
<?php foreach($positions as $entry): $p=$entry['place']; ?>
<article class="garden-record"><strong dir="auto"><?= e($p['ref'].' '.gd_summary($p)) ?></strong>
<?php foreach(['plant'=>L('النباتات','Plants'),'outlet'=>L('مخارج الري','Outlets'),'occupancy'=>L('الاستخدام الموسمي','Seasonal use')] as $k=>$title): if(!$entry[$k]) continue; ?>
<p><?= e($title) ?> (<?= count($entry[$k]) ?>) <?= e(implode(', ',array_map(fn($r)=>$r['ref'].' '.($k==='plant'?garden_label($r,'name'):gd_summary($r)),$entry[$k]))) ?></p>
<?php endforeach; ?></article><?php endforeach; ?></section>
<?php }

function garden_data_view(int $uid): void
{
    $review=(int)qs('review');
    $pending=all("SELECT id,source_label,origin FROM garden_imports WHERE user_id=? AND state='pending' AND created_at>=? ORDER BY id DESC",[$uid,now()-86400]);
    if($pending): ?>
<section class="card"><h2><?= e(L('بانتظار المراجعة لمدة يوم','Pending review for 24 hours')) ?></h2>
<?php foreach($pending as $job): ?><div class="row"><a href="<?= e(url('/garden/data?review='.$job['id'])) ?>"><?= e($job['source_label'].' ('.$job['origin'].')') ?></a>
<?php garden_action('discard',(int)$job['id'],L('تجاهل','Discard'),true); ?></div><?php endforeach; ?></section>
<?php endif;
    if(in_array($review,array_map('intval',array_column($pending,'id')),true)):
        $job=garden_record($uid,'imports',$review); $list=gd_decode($job['preview']); ?>
<form class="card form" method="post"><?php garden_hidden('apply',['id'=>$review]); ?>
<h2><?= e($job['source_label']) ?> (<?= count($list) ?>)</h2>
<p><?= e(L('حدّد السجلات المطلوبة وتحقق من المصدر والأعداد والوحدات. صحّح القيم دون تغيير النوع أو الرمز. الحقول الغائبة تبقى كما هي.','Select rows to accept. Check the source, counts and units. Correct values without changing kind or ref. Omitted fields keep their old values.')) ?></p>
<?php foreach($list as $i=>$entry): $r=$entry['row']; $before=$entry['before']; ?>
<article class="garden-record">
<label class="check"><input type="checkbox" name="take[]" value="<?= $i ?>"><strong><?= e(($before?L('تحديث','Update'):L('إضافة','Add')).' '.$r['kind'].' / '.$r['ref']) ?></strong></label>
<p class="muted" dir="auto"><?= e(implode(' · ',array_filter([$entry['source'],$entry['confidence'],$entry['missing']]))) ?></p>
<?php if($before): ?><p><?= e(L('الحالي','Current')) ?> <bdi><?= e(gd_summary($before)) ?></bdi></p><?php endif; ?>
<p><?= e(L('المقترح','Proposed')) ?> <bdi><?= e(gd_summary($r)) ?></bdi></p>
<details><summary><?= e(L('مراجعة وتصحيح الحقول','Review and correct fields')) ?></summary>
<?php if(isset($entry['raw'])): ?><p dir="auto"><?= e(garden_json($entry['raw'])) ?></p><?php endif; ?>
<label><?= e($r['ref']) ?><textarea dir="ltr" rows="4" name="edit[<?= $i ?>]"><?= e(garden_json($r)) ?></textarea></label></details>
</article><?php endforeach;
garden_confirm('approve','I checked the selected records and approve these changes.','راجعت السجلات المحددة وأوافق على التغييرات.');
garden_button('Save selected records','حفظ السجلات المحددة'); ?></form>
<?php return; endif; ?>
<?php $type=qs('type'); $fields=gd_fields(); ?>
<details class="card" <?= isset($fields[$type])?'open':'' ?>><summary><?= e(L('إدخال سجل يدوياً','Enter a record manually')) ?></summary>
<form method="get" class="form"><label><?= e(L('نوع السجل','Record type')) ?><select name="type">
<?php foreach($fields as $k=>$unused): ?><option value="<?= e($k) ?>" <?= $type===$k?'selected':'' ?>><?= e($k) ?></option><?php endforeach; ?></select></label>
<?php garden_button('Show fields','عرض الحقول'); ?></form>
<?php if(isset($fields[$type])): ?>
<form class="form" method="post"><?php garden_hidden('single',['fields[kind]'=>$type]); ?>
<label><?= e(L('المصدر','Source')) ?><input name="source_label" required maxlength="160"></label>
<label><?= e(L('الرمز الثابت','Stable reference')) ?><input name="fields[ref]" required maxlength="60"></label>
<div class="garden-fields">
<?php foreach(explode(' ',$fields[$type].' notes evidence') as $field):
$isDate=in_array($field,explode(' ','measured tested planted harvested start end effective published age_as_of calibrated expires follow_up'),true); ?>
<label><?= e(str_replace('_',' ',$field)) ?><input type="<?= $isDate?'date':'text' ?>" name="fields[<?= e($field) ?>]" dir="auto"></label>
<?php endforeach; ?></div>
<label><?= e(L('مصدر المعلومة','Evidence type')) ?><select name="fields[basis_state]"><?php foreach(['reported','measured','assumed','published','calculated'] as $state): ?><option><?= e($state) ?></option><?php endforeach; ?></select></label>
<?php garden_button('Preview record','معاينة السجل'); ?></form><?php endif; ?></details>
<section class="card"><h2><?= e(L('إضافة بيانات أو تحديثها','Add or update garden records')) ?></h2>
<p><?= e(L('استخدم رمزاً ثابتاً لكل سجل. عاين التغييرات قبل الحفظ. لا تتحكم هذه البيانات بالأجهزة.','Use a stable reference for each record. Preview changes before saving. Imported data cannot operate equipment.')) ?></p>
<form class="form" method="post" enctype="multipart/form-data"><?php garden_hidden('preview'); ?>
<label><?= e(L('اسم المصدر أو تاريخ الزيارة','Source name or visit date')) ?><input name="source_label" required maxlength="160"></label>
<label><?= e(L('نوع الإدخال','Input format')) ?><select name="mode"><option value="csv">CSV</option><option value="json">JSON</option><option value="ai"><?= e(L('وصف أو صورة أو PDF عبر OpenAI','Description, image or PDF via OpenAI')) ?></option></select></label>
<label><?= e(L('الصق البيانات أو اختر ملفاً','Paste records or choose a file')) ?><textarea rows="6" name="records" dir="auto" placeholder="ref,name_en,qty&#10;P1,Lime,2"></textarea></label>
<label><?= e(L('ملف اختياري','Optional file')) ?><input type="file" name="file" accept=".csv,.json,.pdf,.jpg,.jpeg,.png,.webp"></label>
<p class="small"><?= e(L('حتى ٢٥٠ سجلاً لكل دفعة CSV أو JSON. للذكاء الاصطناعي استخدم مقاطع قصيرة أو ملفاً حتى ٥ ميغابايت. احذف المعلومات الحساسة أولاً.','Up to 250 CSV or JSON rows per batch (200 KB). For AI use short sections or a file up to 5 MB. Remove sensitive details first.')) ?></p>
<?php garden_ai_status(); garden_confirm('consent','For AI only, share this input and attachment with OpenAI. CSV and JSON stay local to Bidar.','للذكاء الاصطناعي فقط، أوافق على إرسال المدخل والملف إلى OpenAI. تبقى بيانات CSV وJSON في بيدار.',false);
garden_button('Preview changes','معاينة التغييرات'); ?></form></section>
<details class="card"><summary><?= e(L('دليل الحقول وأمثلة','Field guide and examples')) ?></summary>
<p><?= e(L('استخدم عناوين الحقول التالية مع kind وref. التاريخ سنة-شهر-يوم. يربط اسم الحقل برمز السجل من النوع نفسه.','Use kind and ref with the fields below. Dates use YYYY-MM-DD. Link rows by reference, for example a plant’s position refers to a position row.')) ?></p>
<pre dir="ltr" style="white-space:pre-wrap">kind,ref,name_en,position,qty,name
position,B1,,,,Bed
plant,B1A,Lime,B1,1,
plant,B1B,Mint,B1,1,
outlet,T1,,B1,,</pre>
<?php foreach(gd_fields() as $kind=>$fields): ?><p dir="ltr"><b><?= e($kind) ?></b> <?= e($fields) ?></p><?php endforeach; ?>
<p dir="ltr">notes, evidence, basis_state (reported / measured / assumed / published / calculated)</p></details>
<?php $records=gd_inventory($uid); $counts=array_count_values(array_column($records,'kind')); ?>
<section class="card"><h2><?= e(L('السجل الخاص','Private register')) ?> (<?= count($records) ?>)</h2>
<a class="link" href="<?= e(url('/garden/export')) ?>"><?= e(L('تنزيل السجلات بصيغة JSON','Download register as JSON')) ?></a>
<a class="link" href="<?= e(url('/garden/export?format=csv')) ?>"><?= e(L('تنزيل CSV','Download CSV')) ?></a>
<?php foreach($counts as $kind=>$count): ?><details><summary><?= e($kind) ?> (<?= $count ?>)</summary>
<?php foreach($records as $r): if($r['kind']!==$kind) continue; ?><p dir="auto"><strong><?= e($r['ref']) ?></strong> <?= e(gd_summary($r)) ?></p><?php endforeach; ?></details><?php endforeach; ?></section>
<details class="card"><summary><?= e(L('آخر ٥٠ تغييراً معتمداً','Last 50 approved import changes')) ?></summary>
<?php foreach(all('SELECT r.*,i.source_label,i.origin FROM garden_revisions r JOIN garden_imports i ON r.import_id=i.id AND r.user_id=i.user_id WHERE r.user_id=? ORDER BY r.id DESC LIMIT 50',[$uid]) as $r): ?>
<article class="garden-record"><strong><?= e(fmt_date((int)$r['approved_at']).' '.$r['kind'].' / '.$r['ref']) ?></strong><p dir="auto"><?= e($r['source_label'].' ('.$r['origin'].')') ?></p><p dir="auto"><?= e(gd_summary(gd_decode($r['prior_data'])).' → '.gd_summary(gd_decode($r['accepted_data']))) ?></p></article>
<?php endforeach; ?></details>
<?php }
