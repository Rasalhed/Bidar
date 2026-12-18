<?php
declare(strict_types=1);

/* Groups, events, experienced growers, quotes and reviews, verification requests, Bidar Orders, shops. */

function gname(array $g): string { return pick($g, 'name'); }
function is_member(int $gid, int $uid): bool { return (bool)val('SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?', [$gid, $uid]); }

function h_groups(): void
{
    $u = current_user(); $crop = qs('crop');
    $rows = all('SELECT g.*, (SELECT COUNT(*) FROM group_members m WHERE m.group_id = g.id) AS n, (SELECT COUNT(*) FROM questions q WHERE q.group_id = g.id AND q.status = \'visible\' AND q.created_at > ?) AS fresh' . ($u ? ', (SELECT COUNT(*) FROM group_members m2 WHERE m2.group_id = g.id AND m2.user_id = ' . (int)$u['id'] . ') AS mine' : ', 0 AS mine') . ' FROM groups_ g WHERE g.status = \'active\'' . (isset(crops()[$crop]) ? ' AND g.crop = ?' : '') . ' ORDER BY mine DESC, n DESC, g.id', isset(crops()[$crop]) ? [now() - 7 * 86400, $crop] : [now() - 7 * 86400]);
    $tints = ['', 'y', 't', 'b', 'p'];
    ob_start(); ?>
<div class="stack">
<?= community_top('groups') ?>
<?php if ($crop !== ''): ?><p class="small"><?= e(crop_name($crop)) ?> · <a href="<?= e(url('/groups')) ?>"><?= e(L('كل المجموعات', 'All groups')) ?></a></p><?php endif; ?>
<?php if ($rows): ?><div class="lc">
<?php foreach ($rows as $i => $g): ?><a href="<?= e(url('/groups/' . $g['slug'])) ?>"><span class="ico <?= $tints[$i % 5] ?>"><?= botanical($g['crop'] ?: 'people') ?: icon('community') ?></span><span class="grow"><b><?= e(gname($g)) ?></b><span class="sub"><?= $g['wilayat'] ? e(wilayat_name($g['wilayat'])) . ' · ' : '' ?><?= e(sprintf(L('%d عضو', '%d members'), (int)$g['n'])) ?><?= $g['mine'] ? ' · ' . e(L('مجموعتي', 'My group')) : '' ?></span></span><?php if ((int)$g['fresh'] > 0): ?><span class="count" title="<?= e(L('منشورات هذا الأسبوع', 'Posts this week')) ?>"><?= (int)$g['fresh'] ?></span><?php endif; ?></a>
<?php endforeach; ?></div>
<?php else: ?><div class="card center"><p><?= e(L('لا مجموعات بعد. اقترح مجموعة لمحصولك أو ولايتك.', 'No groups yet. Suggest one for your crop or wilayat.')) ?></p></div><?php endif; ?>
<p class="muted small"><?= e(L('انضم إلى مجموعة محصولك أو ولايتك لتتبادل الخبرة. لا سياسة ولا جرعات مبيدات.', 'Join a group for your crop or wilayat to share experience. No politics and no pesticide doses.')) ?></p>
<a class="center-link" href="<?= e(url('/groups/new')) ?>"><?= e(L('أنشئ مجموعتك · لمشرفي المجموعات', 'Create your group (group admins)')) ?></a>
</div>
<?= fab_ask() ?>
<?php page(L('المجموعات', 'Groups'), ob_get_clean(), ['head' => community_head()]);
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
<p><a href="<?= e(url('/groups')) ?>">‹ <?= e(L('كل المجموعات', 'All groups')) ?></a></p>
<article class="card"><h1><?= e(gname($g)) ?></h1><p class="muted small"><?= e(sprintf(L('%d عضو', '%d members'), $n)) ?></p>
<?php if (trim((string)pick($g, 'about')) !== ''): ?><?= nl2p(pick($g, 'about')) ?><?php endif; ?>
<div class="cta"><?php if ($mem): ?><a class="btn" href="<?= e(url('/ask?group=' . $slug)) ?>"><?= e(L('اكتب منشوراً', 'New post')) ?></a>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="leave"><button class="btn ghost" type="submit"><?= e(L('غادر المجموعة', 'Leave group')) ?></button></form>
<?php else: ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="join"><button class="btn" type="submit"><?= e(L('انضم', 'Join')) ?></button></form><?php endif; ?></div></article>
<?php if ($ev): ?><div class="card"><h2><?= e(L('فعاليات المجموعة', 'Group events')) ?></h2><ul class="rows"><?php foreach ($ev as $x): ?><li><?= e(fmt_date((int)$x['starts_at'])) ?> · <?= e(pick($x, 'title')) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<h2><?= e(L('المنشورات', 'Posts')) ?></h2>
<?php if (!$qs): ?><div class="card center"><p><?= e(L('لا منشورات بعد. كن أول من يكتب.', 'No posts yet. Be the first.')) ?></p></div><?php endif; ?>
<div class="list"><?php foreach ($qs as $r) echo question_card($r); ?></div>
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
<label><?= e(t('f_wilayat')) ?><select name="wilayat"><option value=""></option><?= opts(wilayats(), '') ?></select></label>
<label><?= e(L('عن المجموعة', 'About')) ?><textarea name="about" rows="3" maxlength="500"></textarea></label>
<button class="btn" type="submit"><?= e(t('send')) ?></button></form></div>
<?php page(L('اقترح مجموعة', 'Suggest a group'), ob_get_clean(), ['noindex' => true]);
}

function h_my_groups(): void
{
    $u = require_login();
    $rows = all("SELECT g.* FROM groups_ g JOIN group_members m ON m.group_id = g.id WHERE m.user_id = ? AND g.status = 'active' ORDER BY g.id", [$u['id']]);
    ob_start();
    echo '<h1>' . e(L('مجموعاتي', 'My groups')) . '</h1>';
    if (!$rows) echo '<div class="card center"><p>' . e(L('لم تنضم إلى مجموعة بعد.', 'You have not joined a group yet.')) . '</p><a class="btn" href="' . e(url('/groups')) . '">' . e(L('تصفح المجموعات', 'Browse groups')) . '</a></div>';
    echo '<div class="list">';
    foreach ($rows as $g) echo '<a class="qcard" href="' . e(url('/groups/' . $g['slug'])) . '"><div><strong>' . e(gname($g)) . '</strong></div></a>';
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
<?php foreach ($rows as $x): ?><div class="card"><strong><?= e(pick($x, 'title')) ?></strong> <span class="badge sand"><?= e(fmt_date((int)$x['starts_at'])) ?></span><?php if ($x['place'] !== ''): ?><div class="muted small"><?= e($x['place']) ?></div><?php endif; ?><?= nl2p(pick($x, 'body')) ?><?php if (preg_match('#^https?://#', (string)$x['link'])): ?><p><a href="<?= e($x['link']) ?>" target="_blank" rel="noopener nofollow"><?= e(L('المزيد', 'More')) ?></a></p><?php endif; ?></div><?php endforeach; ?>
<?php page(L('الفعاليات', 'Events'), ob_get_clean());
}

/** Experienced growers (#35): the verified expert ladder, with the one-to-one help request behind a risk notice. */
function h_growers(): void
{
    $crop = qs('crop');
    $rows = all("SELECT u.id,u.name,u.expert_level,u.expert_title,u.expert_specialties,u.wilayat, (SELECT AVG(rating) FROM reviews r WHERE r.expert_id = u.id) AS rating, (SELECT COUNT(*) FROM reviews r WHERE r.expert_id = u.id) AS nrev FROM users u WHERE u.expert_level <> '' AND u.banned = 0 ORDER BY (u.expert_level = 'certified') DESC, u.id");
    ob_start(); ?>
<h1><?= e(L('مزارعون ذوو خبرة', 'Experienced growers')) ?></h1>
<div class="notice"><?= e(L('الاستشارة المجانية في الأسئلة والإجابات متاحة دائماً. يمكنك أيضاً طلب مساعدة فردية أو زيارة ميدانية بسعر يتفق عليه الطرفان خارج بيدار. لا تحصّل بيدار مبالغ ولا تتحمل مسؤولية العمل المتفق عليه.', 'Free Q&A advice is always available. You can also request one-to-one help or a site visit at a price you agree between you outside Bidar. Bidar collects no money and is not responsible for the agreed work.')) ?></div>
<?php if (!$rows): ?><div class="card center"><p><?= e(t('experts_soon')) ?></p></div><?php endif; ?>
<div class="list"><?php foreach ($rows as $x): ?><a class="qcard" href="<?= e(url('/expert/' . $x['id'])) ?>"><div><strong><?= e($x['name']) ?></strong> <span class="badge ok"><?= e(expert_level_name($x['expert_level'])) ?></span>
<?php if ((int)$x['nrev'] > 0): ?><span class="small">★ <?= e(number_format((float)$x['rating'], 1)) ?> (<?= (int)$x['nrev'] ?>)</span><?php endif; ?>
<div class="muted small"><?= e($x['expert_title']) ?><?= $x['wilayat'] ? ' · ' . e(wilayat_name($x['wilayat'])) : '' ?></div><div class="small"><?= e($x['expert_specialties']) ?></div></div></a><?php endforeach; ?></div>
<p><a href="<?= e(url('/verify')) ?>"><?= e(L('هل أنت خبير؟ اطلب التوثيق', 'Are you an expert? Request verification')) ?></a></p>
<?php page(L('مزارعون ذوو خبرة', 'Experienced growers'), ob_get_clean());
}

function h_quote_new(int $eid): void
{
    $u = require_login(); $x = one("SELECT id,name FROM users WHERE id = ? AND expert_level <> '' AND banned = 0", [$eid]);
    if (!$x || $eid === (int)$u['id']) { not_found(); return; }
    $err = [];
    if (is_post()) {
        csrf_check();
        $job = clip(post('job'), 1500);
        if (mb_strlen($job) < 10) $err[] = t('err_body_len');
        if (post('risk') !== '1') $err[] = L('يجب الموافقة على إشعار المسؤولية.', 'You must accept the responsibility notice.');
        if (throttle_count('quote:' . $u['id'], 86400) >= 5) $err[] = t('err_toomany');
        if (!$err) {
            throttle_hit('quote:' . $u['id']);
            $id = ins('INSERT INTO quotes (expert_id,user_id,job,wilayat,status,created_at) VALUES (?,?,?,?,?,?)', [$eid, $u['id'], $job, (string)$u['wilayat'], 'open', now()]);
            notify($eid, 'market', L('طلب مساعدة جديد', 'New request for help'), $job, '/quotes/' . $id);
            flash('ok', L('أُرسل طلبك. سيرد عليك الخبير بسعر وموعد.', 'Request sent. The expert will reply with a price and date.'));
            redirect('/quotes/' . $id);
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(L('طلب مساعدة فردية من ', 'Request one-to-one help from ') . $x['name']) ?></h1><?= errs($err) ?>
<form method="post" class="form"><?= csrf_field() ?><label><?= e(L('ما المطلوب؟ المحصول والولاية والمشكلة', 'What do you need? Crop, wilayat and the problem')) ?><textarea name="job" rows="5" required maxlength="1500"></textarea></label>
<div class="notice"><?= e(L('الاتفاق على السعر والعمل يتم بينك وبين الخبير. بيدار لا تحصّل المبالغ ولا تضمن العمل. لا تُنفّذ أي علاج بمبيدات دون ملصق المنتج وتوصية محل مرخص.', 'Price and work are agreed between you and the expert. Bidar collects no money and does not guarantee the work. Never apply pesticides without the product label and a licensed shop\'s advice.')) ?></div>
<label class="check"><input type="checkbox" name="risk" value="1"> <span><?= e(L('أفهم وأوافق', 'I understand and agree')) ?></span></label>
<button class="btn" type="submit"><?= e(t('send')) ?></button></form></div>
<?php page(L('طلب مساعدة', 'Request help'), ob_get_clean(), ['noindex' => true]);
}

function quote_status_label(string $s): string
{
    return ['open' => L('بانتظار رد الخبير', 'Waiting for the expert'), 'quoted' => L('بانتظار موافقتك', 'Waiting for client'), 'agreed' => L('متفق عليه', 'Agreed'), 'done' => L('منجز', 'Completed'), 'declined' => L('مرفوض', 'Declined')][$s] ?? $s;
}

function h_quotes(): void
{
    $u = require_login();
    $rows = all('SELECT q.*, e.name AS ename, c.name AS cname FROM quotes q JOIN users e ON e.id = q.expert_id JOIN users c ON c.id = q.user_id WHERE q.expert_id = ? OR q.user_id = ? ORDER BY q.id DESC LIMIT 50', [$u['id'], $u['id']]);
    ob_start();
    echo '<h1>' . e(L('طلبات المساعدة والعروض', 'Help requests and quotes')) . '</h1>';
    if (!$rows) echo '<div class="card center"><p>' . e(t('none_yet')) . '</p><a class="btn" href="' . e(url('/growers')) . '">' . e(L('مزارعون ذوو خبرة', 'Experienced growers')) . '</a></div>';
    echo '<div class="list">';
    foreach ($rows as $r) echo '<a class="qcard" href="' . e(url('/quotes/' . $r['id'])) . '"><div><strong>' . e((int)$r['expert_id'] === (int)$u['id'] ? $r['cname'] : $r['ename']) . '</strong> <span class="badge sand">' . e(quote_status_label($r['status'])) . '</span><div class="small">' . e(clip((string)$r['job'], 100)) . '</div><div class="muted small">' . e(ago((int)$r['created_at'])) . '</div></div></a>';
    echo '</div>';
    page(L('طلباتي', 'My requests'), ob_get_clean(), ['noindex' => true]);
}

function h_quote(int $id): void
{
    $u = require_login();
    $r = one('SELECT q.*, e.name AS ename, c.name AS cname FROM quotes q JOIN users e ON e.id = q.expert_id JOIN users c ON c.id = q.user_id WHERE q.id = ?', [$id]);
    if (!$r || ((int)$r['expert_id'] !== (int)$u['id'] && (int)$r['user_id'] !== (int)$u['id'])) { not_found(); return; }
    $isx = (int)$r['expert_id'] === (int)$u['id']; $other = $isx ? (int)$r['user_id'] : (int)$r['expert_id'];
    $rev = one('SELECT * FROM reviews WHERE quote_id = ?', [$id]);
    if (is_post()) {
        csrf_check(); $act = post('act');
        if ($isx && $act === 'quote' && $r['status'] === 'open') { q('UPDATE quotes SET price_text = ?, date_text = ?, status = ? WHERE id = ?', [clip(post('price'), 80), clip(post('date'), 80), 'quoted', $id]); notify($other, 'market', L('وصلك عرض سعر', 'You received a quote'), '', '/quotes/' . $id); }
        elseif (!$isx && $act === 'accept' && $r['status'] === 'quoted') { q("UPDATE quotes SET status = 'agreed' WHERE id = ?", [$id]); notify($other, 'market', L('وافق العميل على العرض', 'The client accepted'), '', '/quotes/' . $id); }
        elseif ($act === 'decline' && in_array($r['status'], ['open', 'quoted'], true)) { q("UPDATE quotes SET status = 'declined' WHERE id = ?", [$id]); notify($other, 'market', L('رُفض الطلب', 'Request declined'), '', '/quotes/' . $id); }
        elseif ($act === 'done' && $r['status'] === 'agreed') {
            q('UPDATE quotes SET ' . ($isx ? 'expert_done' : 'client_done') . ' = 1 WHERE id = ?', [$id]);
            q("UPDATE quotes SET status = 'done' WHERE id = ? AND expert_done = 1 AND client_done = 1", [$id]);
        }
        elseif (!$isx && $act === 'review' && $r['status'] === 'done' && !$rev) {
            $rt = max(1, min(5, (int)post('rating')));
            q('INSERT INTO reviews (quote_id,user_id,expert_id,rating,body,created_at) VALUES (?,?,?,?,?,?)', [$id, $u['id'], $r['expert_id'], $rt, clip(post('body'), 500), now()]);
        }
        redirect('/quotes/' . $id);
    }
    ob_start(); ?>
<p><a href="<?= e(url('/quotes')) ?>">‹ <?= e(L('طلباتي', 'My requests')) ?></a></p>
<article class="card"><div class="head"><h1><?= e($isx ? $r['cname'] : $r['ename']) ?></h1><span class="badge sand"><?= e(quote_status_label($r['status'])) ?></span></div>
<?= nl2p((string)$r['job']) ?><p class="muted small"><?= e(wilayat_name((string)$r['wilayat'])) ?> · <?= e(ago((int)$r['created_at'])) ?></p>
<?php if ($r['price_text'] !== '' || $r['date_text'] !== ''): ?><div class="notice"><strong><?= e(L('عرض الخبير', 'Expert\'s quote')) ?>:</strong> <?= e($r['price_text']) ?> · <?= e($r['date_text']) ?></div><?php endif; ?>
<form method="post" class="form"><?= csrf_field() ?>
<?php if ($isx && $r['status'] === 'open'): ?><div class="row2"><label><?= e(L('السعر المقترح', 'Proposed price')) ?><input name="price" maxlength="80"></label><label><?= e(L('الموعد', 'Date')) ?><input name="date" maxlength="80"></label></div><button class="btn" name="act" value="quote"><?= e(L('أرسل العرض', 'Send quote')) ?></button><?php endif; ?>
<?php if (!$isx && $r['status'] === 'quoted'): ?><button class="btn" name="act" value="accept"><?= e(L('أقبل العرض', 'Accept quote')) ?></button><?php endif; ?>
<?php if (in_array($r['status'], ['open', 'quoted'], true)): ?><button class="btn ghost" name="act" value="decline"><?= e(L('رفض', 'Decline')) ?></button><?php endif; ?>
<?php if ($r['status'] === 'agreed'): $mine = $isx ? $r['expert_done'] : $r['client_done']; ?><?php if (!$mine): ?><button class="btn" name="act" value="done"><?= e(L('أؤكد إنجاز العمل', 'I confirm the job is done')) ?></button><?php else: ?><p class="muted"><?= e(L('بانتظار تأكيد الطرف الآخر.', 'Waiting for the other side to confirm.')) ?></p><?php endif; ?><?php endif; ?>
</form>
<?php if ($r['status'] === 'done'): ?><?php if ($rev): ?><p>★ <?= (int)$rev['rating'] ?>/5 <?= e($rev['body']) ?></p><?php elseif (!$isx): ?><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="review"><h2><?= e(L('قيّم الخبير', 'Review the expert')) ?></h2><label><?= e(L('التقييم', 'Rating')) ?><select name="rating"><?php for ($i = 5; $i >= 1; $i--) echo '<option>' . $i . '</option>'; ?></select></label><label><textarea name="body" rows="2" maxlength="500"></textarea></label><button class="btn small"><?= e(t('send')) ?></button></form><?php endif; ?><?php endif; ?>
<div class="notice"><?= e(L('الاتفاق بينكما خارج بيدار. التقييمات تأتي فقط من أعمال مؤكدة من الطرفين.', 'The agreement is between you outside Bidar. Reviews only come from jobs both sides confirmed.')) ?></div></article>
<?php page(L('طلب مساعدة', 'Help request'), ob_get_clean(), ['noindex' => true]);
}

/** Request verification as expert or seller (#10, #41). Documents are checked by admin; never public. */
function h_verify(): void
{
    $u = require_login(); $err = [];
    if (is_post()) {
        csrf_check();
        $kind = post('kind') === 'seller' ? 'seller' : 'expert'; $level = array_key_exists(post('level'), expert_levels()) ? post('level') : '';
        $note = clip(post('note'), 800);
        if (mb_strlen($note) < 10) $err[] = t('err_body_len');
        $doc = '';
        if (!$err && !empty($_FILES['doc']['name'])) { $doc = save_document('doc', $err); }
        if (throttle_count('verif:' . $u['id'], 86400) >= 3) $err[] = t('err_toomany');
        if (!$err) {
            throttle_hit('verif:' . $u['id']);
            ins('INSERT INTO verif_requests (user_id,kind,level,note,doc_path,status,created_at) VALUES (?,?,?,?,?,?,?)', [$u['id'], $kind, $level, $note, (string)$doc, 'open', now()]);
            flash('ok', L('وصل طلبك وسيراجعه فريق بيدار.', 'Your request was received and will be reviewed.'));
            redirect('/account');
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(L('طلب توثيق', 'Request verification')) ?></h1><?= errs($err) ?>
<form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?>
<label><?= e(L('نوع الطلب', 'Type')) ?><select name="kind"><option value="expert"><?= e(L('خبير أو مزارع ذو خبرة', 'Expert / experienced grower')) ?></option><option value="seller"><?= e(L('بائع مبيدات مرخص', 'Licensed pesticide seller')) ?></option></select></label>
<label><?= e(L('المستوى المطلوب (للخبراء)', 'Requested level (experts)')) ?><select name="level"><option value=""></option><?php foreach (expert_levels() as $k => $n): ?><option value="<?= e($k) ?>"><?= e($n[lang() === 'ar' ? 0 : 1]) ?></option><?php endforeach; ?></select></label>
<label><?= e(L('نبذة عن خبرتك أو رقم ترخيص الوزارة', 'About your experience, or your Ministry licence number')) ?><textarea name="note" rows="4" required maxlength="800"></textarea></label>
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
<form class="filters" method="get"><select name="w"><option value=""><?= e(t('all_wilayats')) ?></option><?= opts(wilayats(), $w) ?></select><button class="btn small"><?= e(t('filter')) ?></button></form>
<?php if (!$rows): ?><div class="card center"><p><?= e(L('لا محلات موثقة بعد.', 'No verified shops yet.')) ?></p></div><?php endif; ?>
<?php foreach ($rows as $s): ?><div class="card"><strong><?= e($s['shop_name'] !== '' ? $s['shop_name'] : $s['name']) ?></strong> <span class="muted small"><?= e(wilayat_name((string)$s['wilayat'])) ?></span>
<div class="cta"><?php if ($u): ?><a class="btn small" href="tel:+<?= e($s['phone']) ?>"><?= e(L('اتصل', 'Call')) ?></a><?php endif; ?><a class="btn ghost small" href="<?= e(maps_link($s)) ?>" target="_blank" rel="noopener"><?= e(L('الاتجاهات', 'Directions')) ?></a></div></div><?php endforeach; ?>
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
            notify((int)$l['user_id'], 'market', L('طلب جديد على إعلانك', 'New order on your listing'), $l['title'], '/orders/' . $id);
            flash('ok', L('أُرسل طلبك إلى البائع.', 'Your order was sent to the seller.'));
            redirect('/orders/' . $id);
        }
        flash('err', t('err_toomany')); redirect('/market/' . $lid);
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(L('اطلب عبر بيدار', 'Order through Bidar')) ?></h1><p><strong><?= e($l['title']) ?></strong> · <?= price_text($l) ?></p>
<form method="post" class="form"><?= csrf_field() ?><label><?= e(L('الكمية', 'Quantity')) ?><input name="qty" maxlength="40"></label><label><?= e(L('ملاحظة', 'Note')) ?><input name="note" maxlength="300"></label>
<div class="notice"><?= e(L('الدفع والتسليم يتمان بينك وبين البائع. بيدار لا تتعامل مع الأموال، وتسجّل فقط أن الطرفين أكدا الاتفاق.', 'Payment and delivery are between you and the seller. Bidar handles no money; it only records that both sides confirmed.')) ?></div>
<button class="btn" type="submit"><?= e(L('أرسل الطلب', 'Send order')) ?></button></form></div>
<?php page(L('طلب', 'Order'), ob_get_clean(), ['noindex' => true]);
}

function h_order(int $id): void
{
    $u = require_login();
    $o = one('SELECT o.*, l.title, b.name AS bname, s.name AS sname FROM orders o JOIN listings l ON l.id = o.listing_id JOIN users b ON b.id = o.buyer_id JOIN users s ON s.id = o.seller_id WHERE o.id = ?', [$id]);
    if (!$o || !in_array((int)$u['id'], [(int)$o['buyer_id'], (int)$o['seller_id']], true)) { not_found(); return; }
    $isb = (int)$o['buyer_id'] === (int)$u['id']; $other = $isb ? (int)$o['seller_id'] : (int)$o['buyer_id'];
    if (is_post()) {
        csrf_check(); $act = post('act');
        if (!$isb && $act === 'accept' && $o['status'] === 'requested') { q("UPDATE orders SET status='accepted', updated_at=? WHERE id=?", [now(), $id]); notify($other, 'market', L('قبل البائع طلبك', 'The seller accepted your order'), $o['title'], '/orders/' . $id); }
        elseif (!$isb && $act === 'decline' && $o['status'] === 'requested') { q("UPDATE orders SET status='declined', updated_at=? WHERE id=?", [now(), $id]); notify($other, 'market', L('رفض البائع طلبك', 'The seller declined your order'), $o['title'], '/orders/' . $id); }
        elseif ($act === 'confirm' && $o['status'] === 'accepted') {
            q('UPDATE orders SET ' . ($isb ? 'buyer_ok' : 'seller_ok') . ' = 1, updated_at = ? WHERE id = ?', [now(), $id]);
            q("UPDATE orders SET status='done' WHERE id = ? AND buyer_ok = 1 AND seller_ok = 1", [$id]);
            if ($u['id'] !== null) notify($other, 'market', L('أكد الطرف الآخر إتمام الطلب', 'The other side confirmed the order'), $o['title'], '/orders/' . $id);
        }
        redirect('/orders/' . $id);
    }
    $o = one('SELECT o.*, l.title, b.name AS bname, s.name AS sname FROM orders o JOIN listings l ON l.id = o.listing_id JOIN users b ON b.id = o.buyer_id JOIN users s ON s.id = o.seller_id WHERE o.id = ?', [$id]);
    $mine = $isb ? $o['buyer_ok'] : $o['seller_ok'];
    ob_start(); ?>
<p><a href="<?= e(url('/my-listings')) ?>">‹ <?= e(L('إعلاناتي وطلباتي', 'My listings and orders')) ?></a></p>
<article class="card"><div class="head"><h1><?= e($o['title']) ?></h1><span class="badge sand"><?= e(order_status_label($o['status'])) ?></span></div>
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
    if (is_post()) {
        csrf_check(); $l = one('SELECT * FROM listings WHERE id = ? AND user_id = ?', [(int)post('id'), $u['id']]);
        if ($l) {
            $act = post('act');
            if ($act === 'sold') q("UPDATE listings SET status='sold', sold_at=? WHERE id=?", [now(), $l['id']]);
            if ($act === 'renew' && in_array($l['status'], ['expired', 'active'], true)) q("UPDATE listings SET status='active', created_at=? WHERE id=?", [now(), $l['id']]);
            if ($act === 'delete') { delete_photos('l', (int)$l['id']); q('DELETE FROM listings WHERE id = ?', [$l['id']]); }
        }
        redirect('/my-listings');
    }
    $rows = all('SELECT * FROM listings WHERE user_id = ? ORDER BY id DESC', [$u['id']]);
    $ord = all('SELECT o.*, l.title FROM orders o JOIN listings l ON l.id = o.listing_id WHERE o.buyer_id = ? OR o.seller_id = ? ORDER BY o.id DESC LIMIT 30', [$u['id'], $u['id']]);
    $sn = ['active' => t('st_active'), 'sold' => t('st_sold'), 'pending' => t('st_pending'), 'expired' => L('منتهٍ', 'Expired'), 'removed' => L('محذوف', 'Removed')];
    ob_start(); ?>
<div class="head"><h1><?= e(L('إعلاناتي', 'My listings')) ?></h1><a class="btn" href="<?= e(url('/sell')) ?>"><?= e(t('add_listing')) ?></a></div>
<?php if (!$rows): ?><div class="card center"><p><?= e(t('none_yet')) ?></p></div><?php endif; ?>
<?php foreach ($rows as $l): ?><div class="card"><a href="<?= e(url('/market/' . $l['id'])) ?>"><strong><?= e($l['title']) ?></strong></a> <span class="badge sand"><?= e($sn[$l['status']] ?? $l['status']) ?></span> <span class="muted small"><?= e(sprintf(L('%d مشاهدة رقم', '%d phone taps'), (int)val('SELECT COUNT(*) FROM taps WHERE listing_id = ?', [$l['id']]))) ?></span>
<form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
<?php if ($l['status'] === 'active'): ?><button class="btn small" name="act" value="sold"><?= e(L('تم البيع', 'Mark sold')) ?></button><?php endif; ?>
<?php if (in_array($l['status'], ['active', 'expired'], true)): ?><button class="btn ghost small" name="act" value="renew"><?= e(L('تجديد 30 يوماً', 'Renew 30 days')) ?></button><?php endif; ?>
<button class="btn ghost small" name="act" value="delete" onclick="return confirm('?')"><?= e(t('delete')) ?></button></form></div><?php endforeach; ?>
<p class="small muted"><?= e(L('تنتهي الإعلانات بعد 30 يوماً وتجدّدها بضغطة.', 'Listings expire after 30 days; renew with one tap.')) ?></p>
<h2><?= e(L('طلباتي', 'My orders')) ?></h2>
<?php if (!$ord): ?><div class="card center"><p><?= e(t('none_yet')) ?></p></div><?php endif; ?>
<div class="list"><?php foreach ($ord as $o): ?><a class="qcard" href="<?= e(url('/orders/' . $o['id'])) ?>"><div><strong><?= e($o['title']) ?></strong> <span class="badge sand"><?= e(order_status_label($o['status'])) ?></span><div class="muted small"><?= e((int)$o['buyer_id'] === (int)$u['id'] ? L('أنا المشتري', 'I am the buyer') : L('أنا البائع', 'I am the seller')) ?> · <?= e(ago((int)$o['created_at'])) ?></div></div></a><?php endforeach; ?></div>
<?php page(L('إعلاناتي', 'My listings'), ob_get_clean(), ['noindex' => true]);
}
