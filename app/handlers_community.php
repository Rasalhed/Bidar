<?php
declare(strict_types=1);
require_once __DIR__.'/expert_lessons.php';

/* Groups, events, experienced growers, quotes and reviews, verification requests, Bidar Orders, shops. */

function gname(array $g): string { return pick($g, 'name'); }
function is_member(int $gid, int $uid): bool { return (bool)val('SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?', [$gid, $uid]); }

function h_groups(): void
{
    $u = current_user(); $crop = qs('crop');
    $rows = all('SELECT g.*, (SELECT COUNT(*) FROM group_members m WHERE m.group_id = g.id) AS n, (SELECT COUNT(*) FROM questions q WHERE q.group_id = g.id AND q.status = \'visible\' AND q.created_at > ?) AS fresh' . ($u ? ', (SELECT COUNT(*) FROM group_members m2 WHERE m2.group_id = g.id AND m2.user_id = ' . (int)$u['id'] . ') AS mine' : ', 0 AS mine') . ' FROM groups_ g WHERE g.status = \'active\'' . (isset(crops()[$crop]) ? ' AND g.crop = ?' : '') . ' ORDER BY mine DESC, n DESC, g.id', isset(crops()[$crop]) ? [now() - 7 * 86400, $crop] : [now() - 7 * 86400]);
    ob_start(); ?>
<div class="stack solo">
<?= community_top('groups') ?>
<?php if ($crop !== ''): ?><p><?= e(crop_name($crop)) ?> · <a href="<?= e(url('/groups')) ?>"><?= e(L('كل المجموعات', 'All groups')) ?></a></p><?php endif; ?>
<?php if ($rows): ?><div class="lc"><?php foreach ($rows as $g): ?><a href="<?= e(url('/groups/' . $g['slug'])) ?>"><span class="ico"><?= botanical($g['crop'] ?: 'people') ?: icon('community') ?></span><span class="grow"><b><?= post_text('group.name',(int)$g['id'],gname($g)) ?></b><span class="sub"><?= e(implode(' · ', array_filter([$g['mine'] ? L('أنت عضو', 'You are a member') : '', $g['wilayat'] ? wilayat_name($g['wilayat']) : '', members_text((int)$g['n']), (int)$g['fresh'] > 0 ? plural((int)$g['fresh'], ['منشور جديد', 'منشوران جديدان', '%d منشورات جديدة', '%d منشوراً جديداً'], ['%d new post', '%d new posts']) : '']))) ?></span></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div>
<?php else: ?><?= empty_state(L('لا مجموعات بعد. اقترح مجموعة لمحصولك أو ولايتك.', 'No groups yet. Suggest one for your crop or wilayat.')) ?><?php endif; ?>
<div class="cta"><a class="link" href="<?= e(url('/groups/new')) ?>"><?= e(L('اقترح مجموعة', 'Suggest a group')) ?></a><a class="link" href="<?= e(url('/events')) ?>"><?= e(L('الفعاليات والورش', 'Events & workshops')) ?></a></div>
</div>
<?php page(L('المجموعات', 'Groups'), ob_get_clean());
}

function h_group(string $slug): void
{
    $g = one("SELECT * FROM groups_ WHERE slug = ? AND status = 'active'", [$slug]);
    if (!$g) { not_found(); return; }
    $u = current_user(); $gid = (int)$g['id'];
    $mem = $u && is_member($gid, (int)$u['id']);
    if (is_post()) {
        $u = require_login(); csrf_check();
        if (post('act') === 'join') q('INSERT INTO group_members (group_id,user_id,role,created_at) VALUES (?,?,?,?)', [$gid, $u['id'], 'member', now()]);
        if (post('act') === 'leave') q('DELETE FROM group_members WHERE group_id = ? AND user_id = ? AND role = \'member\'', [$gid, $u['id']]);
        redirect('/groups/' . $slug);
    }
    $qs = all("SELECT * FROM questions WHERE group_id = ? AND status = 'visible' ORDER BY last_activity DESC LIMIT 30", [$gid]);
    $n = (int)val('SELECT COUNT(*) FROM group_members WHERE group_id = ?', [$gid]);
    $ev = all('SELECT * FROM events WHERE group_id = ? AND starts_at >= ? ORDER BY starts_at LIMIT 5', [$gid, now() - 86400]);
    ob_start(); ?>
<div class="stack solo">
<div class="pagehead"><h1><?= post_text('group.name',(int)$g['id'],gname($g)) ?></h1><p><?= e(members_text($n)) ?></p></div>
<?php if (trim((string)pick($g, 'about')) !== ''): ?><div class="prose"><?= post_text('group.about',$gid,pick($g,'about'),true) ?></div><?php endif; ?>
<div class="cta"><?php if ($mem): ?><a class="btn" href="<?= e(url('/ask?group=' . $slug)) ?>"><?= icon('plus') ?><?= e(L('اكتب منشوراً', 'New post')) ?></a>
<form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="leave"><button class="link" type="submit"><?= e(L('غادر المجموعة', 'Leave group')) ?></button></form>
<?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="join"><button class="btn" type="submit"><?= e(L('انضم إلى المجموعة', 'Join this group')) ?></button></form><?php endif; ?></div>
<?php if ($ev): ?><section><h2><?= e(L('فعاليات المجموعة', 'Group events')) ?></h2><ul class="rows"><?php foreach ($ev as $x): ?><li><span><?= post_text('event.title',(int)$x['id'],pick($x,'title')) ?></span><span class="muted"><?= e(fmt_date((int)$x['starts_at'])) ?></span></li><?php endforeach; ?></ul></section><?php endif; ?>
<section><h2><?= e(L('المنشورات', 'Posts')) ?></h2><?php if (!$qs): ?><p class="muted"><?= e(L('لا منشورات بعد. كن أول من يكتب.', 'No posts yet. Be the first.')) ?></p><?php endif; ?><div><?php foreach ($qs as $r) echo forum_row($r); ?></div></section>
</div>
<?php page(gname($g), ob_get_clean());
}

function h_group_new(): void
{
    $u = require_login(); $err = [];
    if (is_post()) {
        csrf_check();
        $name = clip(post('name'), 100); $crop = post('crop'); $w = post('wilayat'); $about = clip(post('about'), 500);
        if (mb_strlen($name) < 4) $err[] = t('err_title_len');
        if (throttle_count('grp:' . $u['id'], 86400) >= 2) $err[] = t('err_toomany');
        if (!$err) {
            throttle_hit('grp:' . $u['id']);
            $slug = 'g' . substr(bin2hex(random_bytes(4)), 0, 8);
            ins("INSERT INTO groups_ (slug,name_ar,name_en,crop,wilayat,admin_id,status,about_ar,about_en,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)", [$slug, $name, $name, isset(crops()[$crop]) ? $crop : '', isset(wilayats()[$w]) ? $w : '', $u['id'], 'pending', $about, $about, now()]);
            flash('ok', L('وصل اقتراحك وسيراجعه فريق بيدار قبل نشر المجموعة.', 'Your suggestion was received; the Bidar team reviews it before the group goes live.'));
            redirect('/groups');
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(L('اقترح مجموعة', 'Suggest a group')) ?></h1><?= errs($err) ?>
<form method="post" class="form"><?= csrf_field() ?><label><?= e(L('اسم المجموعة', 'Group name')) ?><input name="name" required maxlength="100"></label>
<label><?= e(t('f_crop')) ?><select name="crop"><option value=""></option><?= opts(crops(), '') ?></select></label>
<?= view('wilayat_field',['value'=>post('wilayat')]) ?>
<label><?= e(L('عن المجموعة', 'About')) ?><textarea name="about" rows="3" maxlength="500"></textarea></label>
<?= post_translation_notice() ?>
<button class="btn" type="submit"><?= e(t('send')) ?></button></form></div>
<?php page(L('اقترح مجموعة', 'Suggest a group'), ob_get_clean(), ['noindex' => true]);
}

function h_my_groups(): void
{
    $u = require_login();
    $rows = all("SELECT g.* FROM groups_ g JOIN group_members m ON m.group_id = g.id WHERE m.user_id = ? AND g.status = 'active' ORDER BY g.id", [$u['id']]);
    ob_start();
    echo '<h1>' . e(L('مجموعاتي', 'My groups')) . '</h1>';
    if (!$rows) echo empty_state(L('لم تنضم إلى مجموعة بعد.', 'You have not joined a group yet.'), '/groups', L('تصفح المجموعات', 'Browse groups'), 'people');
    echo '<div class="list">';
    foreach ($rows as $g) echo '<a class="qcard" href="' . e(url('/groups/' . $g['slug'])) . '"><div><strong>' . post_text('group.name',(int)$g['id'],gname($g)) . '</strong></div></a>';
    echo '</div>';
    page(L('مجموعاتي', 'My groups'), ob_get_clean(), ['noindex' => true]);
}

function h_events(): void
{
    $rows = all('SELECT * FROM events WHERE starts_at >= ? ORDER BY starts_at LIMIT 50', [now() - 86400]);
    ob_start(); ?>
<h1><?= e(L('الفعاليات والمواسم', 'Events and seasons')) ?></h1>
<p class="muted"><?= e(L('مهرجانات التمور والمعارض الزراعية وورش العمل. يضيفها فريق بيدار.', 'Date festivals, farm shows and workshops. Added by the Bidar team.')) ?></p>
<?php if (!$rows): ?><div class="card center"><p><?= e(L('لا فعاليات قادمة حالياً.', 'No upcoming events right now.')) ?></p></div><?php endif; ?>
<?php foreach ($rows as $x): ?><div class="card"><strong><?= post_text('event.title',(int)$x['id'],pick($x,'title')) ?></strong> <span class="badge sand"><?= e(fmt_date((int)$x['starts_at'])) ?></span><?php if ($x['place'] !== ''): ?><div class="muted small"><?= post_text('event.place',(int)$x['id'],$x['place']) ?></div><?php endif; ?><?= post_text('event.body',(int)$x['id'],pick($x,'body'),true) ?><?php if (preg_match('#^https?://#', (string)$x['link'])): ?><p><a href="<?= e($x['link']) ?>" target="_blank" rel="noopener nofollow"><?= e(L('المزيد', 'More')) ?></a></p><?php endif; ?></div><?php endforeach; ?>
<?php page(L('الفعاليات', 'Events'), ob_get_clean());
}


function h_quote_new(int $eid): void
{
    $u=require_login();
    $uid=(int)$u['id'];
    $x=expert_directory_rows($eid)[0] ?? null;
    if (!$x || $eid===$uid) { not_found(); return; }
    $err=[];
    $formats=['remote'=>L('استشارة عن بُعد','Remote consultation'),'visit'=>L('زيارة ميدانية','Site visit')];
    $area=post('wilayat',(string)$u['wilayat']);
    $method=post('method');
    $time=post('preferred');
    $job=clip(post('job'),1500);
    $contact=clip(post('contact'),120);
    if (is_post()) {
        csrf_check();
        if (mb_strlen($job)<10) $err[]=L('صف سؤالك في ١٠ أحرف على الأقل.','Describe your question in at least 10 characters.');
        if ($method!=='' && !isset($formats[$method])) $err[]=L('اختر نوع الاستشارة.','Select a consultation type.');
        if ($area!=='' && !isset(wilayats()[$area])) $err[]=t('err_wilayat');
        if ($time!=='') {
            $when=preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/D',$time)
                ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$time) : false;
            if (!$when || $when->format('Y-m-d\TH:i')!==$time || $when->getTimestamp()<=now())
                $err[]=L('اختر موعداً قادماً بتوقيت عُمان.','Choose a future time in Oman.');
        }
        if (post('risk')!=='1') $err[]=L('يجب الموافقة على إشعار المسؤولية.', 'You must accept the responsibility notice.');
        if (throttle_count('quote:'.$uid,86400)>=5) $err[]=t('err_toomany');
        if (!$err) {
            $details=[];
            if ($method!=='') $details[]=$formats[$method];
            if ($time!=='') $details[]=L('الموعد المطلوب','Preferred time').' · '.str_replace('T',' ',$time).' GST';
            if ($contact!=='') $details[]=L('التواصل','Contact').' · '.$contact;
            $description=$job.($details ? "\n\n".implode("\n",$details) : '');
            $id=expert_booking_request($eid,$uid,$description,$area);
            if (!$id) { not_found(); return; }
            throttle_hit('quote:'.$uid);
            notify($eid,'market',['طلب حجز جديد','New booking request'],'','/quotes/'.$id);
            flash('ok',L('أرسلنا طلبك للخبير لاقتراح السعر والموعد.','Request sent. The expert can now propose a price and time.'));
            redirect('/quotes/'.$id);
        }
    }
    ob_start(); ?>
<div class="stack solo">
<a class="xb-parent" href="<?= e(url('/expert/'.$eid)) ?>"><?= e(L('ملف الخبير','Expert profile')) ?></a>
<section class="xb-card">
<h1><?= e(L('احجز مع خبير','Book an expert')) ?></h1>
<div class="xb-who">
<span class="av g" aria-hidden="true"><?= e(initial($x['name'])) ?></span>
<div><strong dir="auto"><?= e($x['name']) ?></strong> <?= expert_booking_badge($x) ?>
<div class="xb-meta"><?= expert_booking_rating($x) ?> <span dir="auto"><?= post_text('expert.expert_title',$eid,$x['expert_title']) ?></span></div></div>
</div>
<p class="muted small"><?= e(L('يرسل الخبير الموعد والسعر لتوافق عليهما قبل تأكيد الحجز.', 'You’ll get a proposed time and price to accept before your booking is confirmed.')) ?></p>
<?= errs($err) ?>
<form method="post" class="form"><?= csrf_field() ?>
<label><?= e(L('ما الذي تحتاج مساعدة فيه؟','What would you like help with?')) ?>
<textarea name="job" dir="auto" rows="4" required minlength="10" maxlength="1500" placeholder="<?= e(L('اذكر المحصول والمشكلة وما جربته.','Describe the crop, the problem and what you’ve tried.')) ?>"><?= e($job) ?></textarea></label>
<div class="row2">
<label><?= e(L('نوع الاستشارة','Consultation type')) ?><select name="method"><option value=""><?= e(L('أي نوع','No preference')) ?></option>
<?php foreach ($formats as $key=>$label): ?><option value="<?= $key ?>" <?= $key===$method?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
<?= view('wilayat_field',['label'=>L('ولاية الحديقة','Garden wilayat'),'value'=>$area,'prompt'=>L('لم تُحدّد','Unspecified')]) ?>
</div>
<label><?= e(L('الموعد المفضّل بتوقيت عُمان (اختياري)','Preferred time in Oman (optional)')) ?><input type="datetime-local" name="preferred" min="<?= e(date('Y-m-d\TH:i',now()+60)) ?>" value="<?= e($time) ?>"></label>
<label><?= e(L('وسيلة تواصل (اختياري)','Contact details (optional)')) ?><input name="contact" dir="auto" maxlength="120" value="<?= e($contact) ?>">
<span class="hint"><?= e(L('سيرى هذا الخبير وسيلة التواصل التي تكتبها هنا.','This expert will see any contact details you enter here.')) ?></span></label>
<div class="notice"><?= e(L('تتفق مع الخبير مباشرةً على السعر والعمل. لا يحصّل بيدار مبالغ ولا يضمن العمل. لا تستخدم المبيدات دون الرجوع إلى ملصق المنتج وتوصية محل مرخص.', 'You agree on the price and work directly with the expert. Bidar collects no money and does not guarantee the work. Never apply pesticides without the product label and advice from a licensed shop.')) ?></div>
<label class="check"><input type="checkbox" name="risk" value="1" required <?= post('risk')==='1'?'checked':'' ?>><span><?= e(L('أفهم وأوافق','I understand and agree')) ?></span></label>
<button class="btn" type="submit"><?= icon('calendar') ?><?= e(L('أرسل طلب الحجز','Send booking request')) ?></button>
</form>
</section></div>
<?php page(L('احجز مع خبير','Book an expert'),ob_get_clean(),['noindex'=>true,'back'=>'/expert/'.$eid]);
}

function quote_status_label(string $s): string
{
    return ['open'=>L('بانتظار رد الخبير','Awaiting expert reply'),'quoted'=>L('بانتظار موافقة العميل','Awaiting client approval'),
        'agreed'=>L('حجز مؤكد','Confirmed'),'done'=>L('مكتمل','Completed'),'declined'=>L('مرفوض','Declined')][$s] ?? $s;
}

function h_quotes(): void
{
    $uid=(int)require_login()['id'];
    header('Cache-Control: private, no-store');
    $total=(int)val('SELECT COUNT(*) FROM quotes WHERE expert_id=? OR user_id=?',[$uid,$uid]);
    $per=50;
    $pg=min(page_no(),max(1,(int)ceil($total/$per)));
    $offset=($pg-1)*$per;
    $rows=all("SELECT q.*,e.name AS ename,c.name AS cname,r.rating,l.status AS lesson_status
        FROM quotes q JOIN users e ON e.id=q.expert_id JOIN users c ON c.id=q.user_id
        LEFT JOIN reviews r ON r.quote_id=q.id LEFT JOIN expert_lessons l ON l.quote_id=q.id
        WHERE q.expert_id=? OR q.user_id=?
        ORDER BY CASE WHEN q.user_id=? AND l.status='pending' THEN 0 ELSE 1 END,q.id DESC LIMIT $per OFFSET $offset",[$uid,$uid,$uid]);
    ob_start(); ?>
<div class="stack solo">
<div class="head"><h1><?= e(L('حجوزاتي','My bookings')) ?></h1><a class="btn small" href="<?= e(url('/experts')) ?>"><?= icon('calendar') ?><?= e(L('احجز مع خبير','Book an expert')) ?></a></div>
<?php if (!$rows): ?><p class="card center"><?= e(L('لا توجد حجوزات بعد.','No bookings yet.')) ?></p><?php endif; ?>
<div class="list">
<?php foreach ($rows as $r): $isx=(int)$r['expert_id']===$uid; ?>
<a class="qcard" href="<?= e(url('/quotes/'.$r['id'].($r['lesson_status']?'#lesson':''))) ?>"><div class="grow">
<div class="head"><strong dir="auto"><?= e($isx?$r['cname']:$r['ename']) ?></strong>
<span class="badge sand"><?= e(quote_status_label($r['status'])) ?></span></div>
<div class="small" dir="auto"><?= e(clip(explode("\n",$r['job'])[0],100)) ?></div>
<div class="xb-meta"><span><?= e($isx ? L('طلب عميل','Client request') : L('طلبك','Your request')) ?> · <?= e(ago((int)$r['created_at'])) ?></span>
<?php if ($r['rating']): ?><bdi dir="ltr">★ <?= (int)$r['rating'] ?>/5</bdi>
<?php elseif (!$isx && $r['status']==='done'): ?><strong><?= e(L('قيّم الخبير','Rate this expert')) ?></strong><?php endif; ?>
</div>
<?php if ($r['lesson_status']): ?><strong class="link"><?= e(expert_lesson_label($r['lesson_status'],$isx)) ?></strong><?php endif; ?>
</div><?= icon('chev') ?></a>
<?php endforeach; ?>
</div>
<?= pager($total,$pg,$per,url('/quotes')) ?>
</div>
<?php page(L('حجوزاتي','My bookings'),ob_get_clean(),['noindex'=>true,'back'=>'/experts']);
}

function h_quote(int $id): void
{
    $uid=(int)require_login()['id'];
    header('Cache-Control: private, no-store');
    $r=one('SELECT q.*,e.name AS ename,c.name AS cname,CASE WHEN '.expert_lesson_eligible_sql().'
        THEN 1 ELSE 0 END AS lesson_eligible FROM quotes q JOIN users e ON e.id=q.expert_id
        JOIN users c ON c.id=q.user_id WHERE q.id=? AND (q.expert_id=? OR q.user_id=?)',[$id,$uid,$uid]);
    if (!$r) { not_found(); return; }
    $isx=(int)$r['expert_id']===$uid;
    $other=(int)($isx ? $r['user_id'] : $r['expert_id']);
    $active=expert_booking_eligible((int)$r['expert_id'],(int)$r['user_id']);
    $rev=one('SELECT * FROM reviews WHERE quote_id=?',[$id]);
    if (is_post()) {
        csrf_check();
        $act=post('act');
        if (str_starts_with($act,'lesson_')) {
            $ok=match ($act) {
                'lesson_propose'=>post('lesson_consent')==='1' && expert_lesson_propose($id,$uid,post('crop'),post('lesson_question'),post('lesson_answer')),
                'lesson_approve'=>expert_lesson_approve($id,$uid,post('revision')),
                'lesson_remove'=>expert_lesson_remove($id,$uid,post('revision')),
                default=>false,
            };
            if (!$ok) flash('err',$act==='lesson_propose'
                ? L('تعذّر إرسال الإجابة. اكتب نصاً جديداً وآمناً دون تفاصيل خاصة.','Could not submit the answer. Write a new, safe answer without private details.')
                : L('تغيّرت الإجابة أو صلاحية المشاركة. راجع الحجز مجدداً.','The answer or sharing permissions changed. Review the booking again.'));
            elseif ($act==='lesson_remove') flash('ok',L('أُزيلت الإجابة من المشاركة.','The answer has been removed from sharing.'));
            redirect('/quotes/'.$id.($ok && $act!=='lesson_remove'?'#lesson':''));
        }
        if ($act==='review') {
            if (expert_booking_review($id,$uid,post('rating'),post('body')))
                flash('ok',L('شكراً لتقييمك.','Thanks for your rating.'));
            else flash('err',L('اختر تقييماً من نجمة إلى خمس لحجز مكتمل لم يسبق تقييمه.', 'Choose one to five stars for a completed, unrated booking.'));
        } elseif (expert_booking_transition($id,$uid,$act,post('price'),post('date'))) {
            $notice=match ($act) {
                'quote'=>['وصلك موعد وسعر مقترحان','Your expert proposed a time and price'],
                'accept'=>['تأكّد الحجز','Booking confirmed'],
                'done'=>['أكّد الطرف الآخر إتمام الاستشارة','The other party confirmed completion'],
                'decline'=>['رُفض طلب الحجز','Booking declined']
            };
            notify($other,'market',$notice,'','/quotes/'.$id);
        } else flash('err',L('تحقق من البيانات وحالة الحجز وحاول مجدداً.', 'Check the details and current booking status, then try again.'));
        redirect('/quotes/'.$id);
    }
    $lesson=one('SELECT revision,crop,question,answer,status FROM expert_lessons WHERE quote_id=?',[$id]);
    $eligible=(bool)$r['lesson_eligible'];
    ob_start(); ?>
<div class="stack solo">
<a class="xb-parent" href="<?= e(url('/quotes')) ?>"><?= e(L('حجوزاتي','My bookings')) ?></a>
<article class="xb-card">
<div class="head"><h1 dir="auto"><?= e($isx?$r['cname']:$r['ename']) ?></h1><span class="badge sand"><?= e(quote_status_label($r['status'])) ?></span></div>
<p class="muted small"><?= e(implode(' · ',array_filter([wilayat_name($r['wilayat']),fmt_date((int)$r['created_at'])]))) ?></p>
<div class="prose" dir="auto"><?= nl2p($r['job']) ?></div>
<?php if ($r['price_text']!=='' || $r['date_text']!==''): ?>
<div class="xb-offer"><strong><?= e(L('عرض الخبير','Expert proposal')) ?></strong>
<bdi dir="auto"><?= e($r['date_text']) ?></bdi><bdi dir="auto"><?= e($r['price_text']) ?></bdi></div>
<?php endif; ?>
<?php if (!$active): ?><p class="notice"><?= e(L('هذا الخبير غير متاح حالياً.','This expert is currently unavailable.')) ?></p><?php endif; ?>
<?php if (in_array($r['status'],['open','quoted','agreed'],true)): ?>
<form method="post" class="form"><?= csrf_field() ?>
<?php if ($active && $isx && $r['status']==='open'): ?>
<div class="row2"><label><?= e(L('السعر المقترح','Proposed price')) ?><input name="price" required maxlength="80"></label>
<label><?= e(L('التاريخ والوقت بتوقيت عُمان','Date and time in Oman')) ?><input name="date" required maxlength="80"></label></div>
<button class="btn" name="act" value="quote"><?= e(L('أرسل العرض','Send proposal')) ?></button>
<?php elseif ($active && !$isx && $r['status']==='quoted'): ?>
<button class="btn" name="act" value="accept"><?= e(L('اقبل العرض وأكّد الحجز','Accept and confirm booking')) ?></button>
<?php elseif ($active && $r['status']==='agreed'): ?>
<?php if (!($isx ? $r['expert_done'] : $r['client_done'])): ?>
<button class="btn" name="act" value="done"><?= e(L('أؤكد إتمام الاستشارة','Confirm consultation completed')) ?></button>
<?php else: ?><p class="muted"><?= e(L('بانتظار تأكيد الطرف الآخر.','Waiting for the other party to confirm.')) ?></p><?php endif; ?>
<?php endif; ?>
<?php if (in_array($r['status'],['open','quoted'],true)): ?>
<button type="submit" class="btn ghost" name="act" value="decline" formnovalidate><?= e($isx || $r['status']==='quoted' ? L('رفض','Decline') : L('سحب الطلب','Withdraw request')) ?></button>
<?php endif; ?>
</form>
<?php endif; ?>
<?php if ($rev): ?>
<p class="xb-score"><bdi dir="ltr">★ <?= (int)$rev['rating'] ?>/5</bdi> <bdi dir="auto"><?= e($rev['body']) ?></bdi></p>
<?php elseif (!$isx && $active && $r['status']==='done'): ?>
<form method="post" class="form" id="rate"><?= csrf_field() ?><input type="hidden" name="act" value="review">
<h2><?= e(L('قيّم الخبير','Review the expert')) ?></h2>
<fieldset><legend><?= e(L('تقييمك من خمس نجوم','Your rating out of five')) ?></legend>
<div class="xb-stars"><?php for ($i=1;$i<=5;$i++): ?><label><input type="radio" name="rating" value="<?= $i ?>" required><span dir="ltr"><?= $i ?> ★</span></label><?php endfor; ?></div>
</fieldset>
<label><?= e(L('تعليقك للخبير (اختياري)','Comment for the expert (optional)')) ?><textarea name="body" rows="2" maxlength="500" dir="auto"></textarea>
<span class="hint"><?= e(L('يدخل تقييمك في المتوسط العام. يبقى التعليق ضمن الحجز.', 'Your rating contributes to the public average. The comment stays in this booking.')) ?></span></label>
<button class="btn"><?= e(L('أرسل التقييم','Submit rating')) ?></button></form>
<?php endif; ?>
<p class="muted small"><?= e(L('يتفق الطرفان مباشرةً على الدفع. التقييم متاح بعد تأكيد الطرفين إتمام الاستشارة.', 'You arrange payment directly. Ratings open once both parties confirm completion.')) ?></p>
</article>
<?php if ($lesson || ($eligible && $isx)) echo view('expert_lesson',compact('isx','eligible','lesson')); ?>
</div>
<?php page(L('تفاصيل الحجز','Booking details'),ob_get_clean(),['noindex'=>true,'back'=>'/quotes']);
}

/** Request verification as expert or seller (#10, #41). Documents are checked by admin; never public. */
function h_verify(): void
{
    $u = require_login(); $err = [];
    if (is_post()) {
        csrf_check();
        if (post('kind')!=='seller') redirect('/expert/apply');
        $note = clip(post('note'), 800);
        if (mb_strlen($note) < 10) $err[] = t('err_body_len');
        $doc = '';
        if (!$err && !empty($_FILES['doc']['name'])) { $doc = save_document('doc', $err); }
        if (throttle_count('verif:' . $u['id'], 86400) >= 3) $err[] = t('err_toomany');
        if (!$err) {
            throttle_hit('verif:' . $u['id']);
            ins('INSERT INTO verif_requests (user_id,kind,level,note,doc_path,status,created_at) VALUES (?,?,?,?,?,?,?)', [$u['id'], 'seller', '', $note, (string)$doc, 'open', now()]);
            flash('ok', L('وصل طلبك وسيراجعه فريق بيدار.', 'Your request was received and will be reviewed.'));
            redirect('/account');
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(L('طلب توثيق', 'Request verification')) ?></h1><?= errs($err) ?>
<a class="btn ghost" href="<?= e(url('/expert/apply')) ?>"><?= e(L('تقديم طلب خبير','Apply as an expert')) ?> <?= icon('forward') ?></a>
<h2><?= e(L('بائع مبيدات مرخص', 'Licensed pesticide seller')) ?></h2>
<form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?><input type="hidden" name="kind" value="seller">
<label><?= e(L('بيانات الترخيص الحكومي', 'Government licence details')) ?><textarea name="note" rows="4" required maxlength="800"></textarea></label>
<label><?= e(L('مستند داعم (صورة أو PDF، اختياري)', 'Supporting document (photo or PDF, optional)')) ?><input type="file" name="doc" accept="image/jpeg,image/png,application/pdf"></label>
<div class="notice"><?= e(L('المستندات يراها فريق بيدار فقط ولا تُنشر.', 'Documents are seen by the Bidar team only and never published.')) ?></div>
<button class="btn" type="submit"><?= e(t('send')) ?></button></form></div>
<?php page(L('طلب توثيق', 'Request verification'), ob_get_clean(), ['noindex' => true]);
}

/** Verified shops page (#41). */
function h_shops(): void
{
    $u = current_user(); $w = qs('w');
    $rows = all('SELECT id,name,shop_name,phone,wilayat FROM users WHERE seller_verified = 1 AND banned = 0' . (isset(wilayats()[$w]) ? ' AND wilayat = ?' : '') . ' ORDER BY id', isset(wilayats()[$w]) ? [$w] : []);
    ob_start(); ?>
<h1><?= e(L('المحلات الموثقة', 'Verified shops')) ?></h1>
<div class="notice"><?= e(L('محلات تحققنا من ترخيصها. بيدار لا تأخذ عمولة على المبيدات. ملصق المنتج وتوصية المحل هما المرجع في الجرعات.', 'Shops whose licence we checked. Bidar takes no commission on pesticides. The product label and the shop\'s advice are the reference for doses.')) ?></div>
<form class="filters" method="get"><?= view('wilayat_field',['name'=>'w','value'=>$w,'filter'=>true,'compact'=>true]) ?><button class="btn small"><?= e(t('filter')) ?></button></form>
<?php if (!$rows): ?><div class="card center"><p><?= e(L('لا محلات موثقة بعد.', 'No verified shops yet.')) ?></p></div><?php endif; ?>
<?php foreach ($rows as $s): ?><div class="card"><strong><?= e($s['shop_name'] !== '' ? $s['shop_name'] : $s['name']) ?></strong> <span class="muted small"><?= e(wilayat_name((string)$s['wilayat'])) ?></span>
<div class="cta"><?php if ($u && $s['phone'] !== ''): ?><a class="btn small" href="tel:+<?= e($s['phone']) ?>"><?= e(L('اتصل', 'Call')) ?></a><?php endif; ?><a class="btn ghost small" href="<?= e(maps_link($s)) ?>" target="_blank" rel="noopener"><?= e(L('الاتجاهات', 'Directions')) ?></a></div></div><?php endforeach; ?>
<?php page(L('المحلات الموثقة', 'Verified shops'), ob_get_clean());
}

/* ---- Bidar Order (#20): both sides confirm, no payment handled ---- */
function order_status_label(string $s): string
{
    return ['requested' => L('طلب جديد', 'Requested'), 'accepted' => L('قبله البائع', 'Accepted'), 'declined' => L('رفضه البائع', 'Declined'), 'done' => L('مكتمل', 'Completed')][$s] ?? $s;
}

function h_order_new(int $lid): void
{
    $u = require_login(); $l = one("SELECT * FROM listings WHERE id = ? AND status = 'active'", [$lid]);
    if (!$l || (int)$l['user_id'] === (int)$u['id'] || $l['category'] === 'chem') { not_found(); return; }
    if (is_post()) {
        csrf_check();
        if (throttle_count('order:' . $u['id'], 86400) < 10) {
            throttle_hit('order:' . $u['id']);
            $id = ins('INSERT INTO orders (listing_id,buyer_id,seller_id,qty,note,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?)', [$lid, $u['id'], $l['user_id'], clip(post('qty'), 40), clip(post('note'), 300), 'requested', now(), now()]);
            notify((int)$l['user_id'], 'market', ['طلب جديد على إعلانك', 'New order on your listing'], $l['title'], '/orders/' . $id);
            flash('ok', L('أُرسل طلبك إلى البائع.', 'Your order was sent to the seller.'));
            redirect('/orders/' . $id);
        }
        flash('err', t('err_toomany')); redirect('/market/' . $lid);
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(L('اطلب عبر بيدار', 'Order through Bidar')) ?></h1><p><strong><?= listing_title_html((int)$l['id'],$l['title'],$l['status']) ?></strong> · <?= price_text($l) ?></p>
<form method="post" class="form"><?= csrf_field() ?><label><?= e(L('الكمية', 'Quantity')) ?><input name="qty" maxlength="40"></label><label><?= e(L('ملاحظة', 'Note')) ?><input name="note" maxlength="300"></label>
<div class="notice"><?= e(L('الدفع والتسليم يتمان بينك وبين البائع. بيدار لا تتعامل مع الأموال، وتسجّل فقط أن الطرفين أكدا الاتفاق.', 'Payment and delivery are between you and the seller. Bidar handles no money; it only records that both sides confirmed.')) ?></div>
<button class="btn" type="submit"><?= e(L('أرسل الطلب', 'Send order')) ?></button></form></div>
<?php page(L('طلب', 'Order'), ob_get_clean(), ['noindex' => true]);
}

function h_order(int $id): void
{
    $u = require_login();
    $o = one('SELECT o.*, l.title, l.status AS listing_status, b.name AS bname, s.name AS sname FROM orders o JOIN listings l ON l.id = o.listing_id JOIN users b ON b.id = o.buyer_id JOIN users s ON s.id = o.seller_id WHERE o.id = ?', [$id]);
    if (!$o || !in_array((int)$u['id'], [(int)$o['buyer_id'], (int)$o['seller_id']], true)) { not_found(); return; }
    $isb = (int)$o['buyer_id'] === (int)$u['id']; $other = $isb ? (int)$o['seller_id'] : (int)$o['buyer_id'];
    if (is_post()) {
        csrf_check(); $act = post('act');
        if (!$isb && $act === 'accept' && $o['status'] === 'requested') { q("UPDATE orders SET status='accepted', updated_at=? WHERE id=?", [now(), $id]); notify($other, 'market', ['قبل البائع طلبك', 'The seller accepted your order'], $o['title'], '/orders/' . $id); }
        elseif (!$isb && $act === 'decline' && $o['status'] === 'requested') { q("UPDATE orders SET status='declined', updated_at=? WHERE id=?", [now(), $id]); notify($other, 'market', ['رفض البائع طلبك', 'The seller declined your order'], $o['title'], '/orders/' . $id); }
        elseif ($act === 'confirm' && $o['status'] === 'accepted') {
            q('UPDATE orders SET ' . ($isb ? 'buyer_ok' : 'seller_ok') . ' = 1, updated_at = ? WHERE id = ?', [now(), $id]);
            q("UPDATE orders SET status='done' WHERE id = ? AND buyer_ok = 1 AND seller_ok = 1", [$id]);
            if ($u['id'] !== null) notify($other, 'market', ['أكد الطرف الآخر إتمام الطلب', 'The other side confirmed the order'], $o['title'], '/orders/' . $id);
        }
        redirect('/orders/' . $id);
    }
    $o = one('SELECT o.*, l.title, l.status AS listing_status, b.name AS bname, s.name AS sname FROM orders o JOIN listings l ON l.id = o.listing_id JOIN users b ON b.id = o.buyer_id JOIN users s ON s.id = o.seller_id WHERE o.id = ?', [$id]);
    $mine = $isb ? $o['buyer_ok'] : $o['seller_ok'];
    ob_start(); ?>
<article class="card"><div class="head"><h1><?= listing_title_html((int)$o['listing_id'],$o['title'],$o['listing_status']) ?></h1><span class="badge sand"><?= e(order_status_label($o['status'])) ?></span></div>
<p><?= e($isb ? L('البائع: ', 'Seller: ') . $o['sname'] : L('المشتري: ', 'Buyer: ') . $o['bname']) ?></p>
<p><?= e(L('الكمية: ', 'Quantity: ') . $o['qty']) ?> <?= $o['note'] !== '' ? '· ' . e($o['note']) : '' ?></p>
<form method="post" class="form"><?= csrf_field() ?>
<?php if (!$isb && $o['status'] === 'requested'): ?><button class="btn" name="act" value="accept"><?= e(L('أقبل الطلب', 'Accept')) ?></button> <button class="btn ghost" name="act" value="decline"><?= e(L('أرفض', 'Decline')) ?></button><?php endif; ?>
<?php if ($o['status'] === 'accepted'): ?><?php if (!$mine): ?><button class="btn" name="act" value="confirm"><?= e(L('أؤكد إتمام الصفقة', 'I confirm the deal is complete')) ?></button><?php else: ?><p class="muted"><?= e(L('بانتظار تأكيد الطرف الآخر.', 'Waiting for the other side.')) ?></p><?php endif; ?><?php endif; ?></form>
<div class="notice"><?= e(L('الدفع والتسليم بينكما مباشرة. بيدار لا تتعامل بالأموال.', 'Payment and delivery are between you directly. Bidar handles no money.')) ?></div></article>
<?php page(L('طلب', 'Order'), ob_get_clean(), ['noindex' => true]);
}

/** My listings (mark sold, renew, delete) and my orders. */
function h_my_listings(): void
{
    $u = require_login();
    if (qs('areas')!=='') { market_edit_areas((int)qs('areas'),(int)$u['id']); return; }
    if (is_post()) {
        csrf_check(); $l = one('SELECT * FROM listings WHERE id = ? AND user_id = ?', [(int)post('id'), $u['id']]);
        if ($l) {
            $act = post('act');
            if ($act === 'sold') q("UPDATE listings SET status='sold', sold_at=? WHERE id=?", [now(), $l['id']]);
            if ($act === 'renew' && in_array($l['status'], ['expired', 'active'], true)) q("UPDATE listings SET status='active', created_at=? WHERE id=?", [now(), $l['id']]);
            if ($act === 'delete') {
                delete_photos('l', (int)$l['id']);
                garden_tx(function () use ($l) {
                    q('DELETE FROM listings WHERE id=?',[$l['id']]);
                    q('DELETE FROM listing_wilayats WHERE listing_id=?',[$l['id']]);
                    q("DELETE FROM post_translations WHERE kind='listing' AND record_id=?",[$l['id']]);
                });
            }
        }
        redirect('/my-listings');
    }
    $rows = market_with_areas(all('SELECT * FROM listings WHERE user_id = ? ORDER BY id DESC', [$u['id']]));
    $ord = all('SELECT o.*, l.title, l.status AS listing_status FROM orders o JOIN listings l ON l.id = o.listing_id WHERE o.buyer_id = ? OR o.seller_id = ? ORDER BY o.id DESC LIMIT 30', [$u['id'], $u['id']]);
    $sn = ['active' => t('st_active'), 'sold' => t('st_sold'), 'pending' => t('st_pending'), 'expired' => L('منتهٍ', 'Expired'), 'removed' => L('محذوف', 'Removed')];
    ob_start(); ?>
<div class="head"><h1><?= e(L('إعلاناتي', 'My listings')) ?></h1><a class="btn" href="<?= e(url('/sell')) ?>"><?= e(t('add_listing')) ?></a></div>
<?php if (!$rows): ?><div class="card center"><p><?= e(t('none_yet')) ?></p></div><?php endif; ?>
<?php foreach ($rows as $l): ?><div class="card"><a href="<?= e(url('/market/' . $l['id'])) ?>"><strong><?= listing_title_html((int)$l['id'],$l['title'],$l['status']) ?></strong></a> <span class="badge sand"><?= e($sn[$l['status']] ?? $l['status']) ?></span> <span class="muted small"><?= e(plural((int)val('SELECT COUNT(DISTINCT user_id) FROM taps WHERE listing_id = ?', [$l['id']]), ['طلب رقمك عضو واحد', 'طلب رقمك عضوان', 'طلب رقمك %d أعضاء', 'طلب رقمك %d عضواً'], ['%d member asked for your number', '%d members asked for your number'])) ?></span>
<p class="small muted"><?= icon('pin') ?> <?= e(market_area_label($l)) ?></p>
<form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
<a class="btn ghost small" href="<?= e(url('/my-listings?areas='.$l['id'])) ?>"><?= e(L('تعديل الولايات','Edit wilayats')) ?></a>
<?php if ($l['status'] === 'active'): ?><button class="btn small" name="act" value="sold"><?= e(L('تم البيع', 'Mark sold')) ?></button><?php endif; ?>
<?php if (in_array($l['status'], ['active', 'expired'], true)): ?><button class="btn ghost small" name="act" value="renew"><?= e(L('تجديد 30 يوماً', 'Renew 30 days')) ?></button><?php endif; ?>
<button class="btn ghost small" name="act" value="delete" data-confirm="<?= e(t('confirm_delete')) ?>"><?= e(t('delete')) ?></button></form></div><?php endforeach; ?>
<p class="small muted"><?= e(L('تنتهي الإعلانات بعد 30 يوماً وتجدّدها بضغطة.', 'Listings expire after 30 days; renew with one tap.')) ?></p>
<h2><?= e(L('طلباتي', 'My orders')) ?></h2>
<?php if (!$ord): ?><div class="card center"><p><?= e(t('none_yet')) ?></p></div><?php endif; ?>
<div class="list"><?php foreach ($ord as $o): ?><a class="qcard" href="<?= e(url('/orders/' . $o['id'])) ?>"><div><strong><?= listing_title_html((int)$o['listing_id'],$o['title'],$o['listing_status']) ?></strong> <span class="badge sand"><?= e(order_status_label($o['status'])) ?></span><div class="muted small"><?= e((int)$o['buyer_id'] === (int)$u['id'] ? L('أنا المشتري', 'I am the buyer') : L('أنا البائع', 'I am the seller')) ?> · <?= e(ago((int)$o['created_at'])) ?></div></div></a><?php endforeach; ?></div>
<?php page(L('إعلاناتي', 'My listings'), ob_get_clean(), ['noindex' => true]);
}
