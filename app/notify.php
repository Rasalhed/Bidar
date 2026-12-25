<?php
declare(strict_types=1);

/* Notifications (#22, #49), Ministry and weather alerts (#43, #47), daily housekeeping (listing expiry, #19). */

function notif_types(): array
{
    return ['events'=>L('الفعاليات', 'Events'), 'care' => L('تذكيرات العناية', 'Care reminders'), 'weather' => L('تنبيهات الطقس', 'Weather alerts'), 'ministry' => L('التنبيهات الرسمية', 'Official alerts'),
        'replies' => L('الإجابات على أسئلتي ومنشورات مجموعاتي', 'Answers to my questions and posts in my groups'), 'market' => L('العروض والطلبات في السوق', 'Marketplace offers and orders'), 'heal' => L('متابعة التشخيصات', 'Diagnosis follow-ups')];
}

/** Store an in-app notification, respecting the member's choices. Email only for answers/orders, outside quiet hours, and not in weekly-summary mode. */
function notify(int $uid, string $type, string|array $title, string $body = '', string $link = ''): void
{
    if (pref($uid, 'mute_all') === '1') return;
    if (pref($uid, 'n_' . $type, '1') === '0') return;
    // Render an event in the recipient's saved language, preserving member-supplied text.
    if (is_array($title)) {
        $language = (string)val('SELECT lang FROM users WHERE id=?', [$uid]);
        $title = ($language === 'ar' ? $title[0] : tr_text($title[1], $language)) . ($title[2] ?? '');
    }
    q('INSERT INTO notifications (user_id,type,title,body,link,created_at) VALUES (?,?,?,?,?,?)', [$uid, $type, clip($title, 200), $body, clip($link, 200), now()]);
    if (in_array($type, ['replies', 'market'], true) && pref($uid, 'weekly') !== '1' && !in_quiet_hours($uid)) {
        $u = one('SELECT email, notify FROM users WHERE id = ? AND banned = 0', [$uid]);
        if ($u && (int)$u['notify'] === 1) {
            $url = rtrim((string)cfg('base_url', ''), '/') . url($link !== '' ? $link : '/notifications');
            bidar_mail($u['email'], 'Bidar: ' . clip($title, 80), $body . "\n\n" . $url);
        }
    }
}

function in_quiet_hours(int $uid): bool
{
    $from = pref($uid, 'quiet_from', ''); $to = pref($uid, 'quiet_to', '');
    if ($from === '' || $to === '' || $from === $to) return false;
    $h = (int)date('G'); $f = (int)$from; $t = (int)$to;
    return $f < $t ? ($h >= $f && $h < $t) : ($h >= $f || $h < $t);
}

function unread_count(int $uid): int
{
    static $c = []; if (!isset($c[$uid])) $c[$uid] = (int)val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at = 0', [$uid]); return $c[$uid];
}

function alerts_for(string $wilayat, int $limit = 5): array
{
    return all("SELECT * FROM alerts WHERE starts_at <= ? AND (ends_at = 0 OR ends_at >= ?) AND (wilayat = '' OR wilayat = ?) ORDER BY id DESC LIMIT $limit", [now(), now(), $wilayat]);
}

// Keep account and national notices. Also show weather bulletins for a
// separately named garden, without looking up a manually entered grid.
function member_alerts(?array $member,int $limit): array
{
    $home = (string)($member['wilayat'] ?? '');
    $site = $member ? garden_map_option(garden_current((int)$member['id']),'place') : [];
    $garden = $site['wilayat'] ?? '';
    if (!$garden || $garden===$home || !isset(oman_wilayats()[$garden])) return alerts_for($home,$limit);
    return all("SELECT * FROM alerts WHERE starts_at<=? AND (ends_at=0 OR ends_at>=?)
        AND (wilayat='' OR wilayat=? OR (kind='weather' AND wilayat=?))
        ORDER BY id DESC LIMIT $limit", [now(),now(),$home,$garden]);
}

function alerts_strip(?array $u): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (str_starts_with($path, '/admin')) return '';
    $list = member_alerts($u, 3);
    if ($u) {
        if (pref((int)$u['id'], 'mute_all') === '1') return '';
        $list = array_values(array_filter($list, fn($a) => pref((int)$u['id'], 'n_' . $a['kind'], '1') !== '0'));
    }
    if (!$list) return '';
    $a = $list[0];
    return '<div class="alertbar"><div class="wrap">' . icon($a['kind'] === 'weather' ? 'warn' : 'megaphone') . '<strong>' . post_text('alert.title',(int)$a['id'],pick($a,'title')) . '</strong> <a href="' . e(url('/alerts')) . '">' . e(L('كل التنبيهات', 'All alerts')) . '</a></div></div>';
}

function h_alerts(): void
{
    $u = current_user();
    $list = member_alerts($u, 30);
    ob_start();
    echo '<h1>' . e(L('التنبيهات الرسمية وتنبيهات الطقس', 'Official and weather alerts')) . '</h1>';
    if (!$list) echo '<div class="card center"><p>' . e(L('لا تنبيهات حالياً.', 'No alerts right now.')) . '</p></div>';
    foreach ($list as $a) echo '<div class="card"><span class="badge sand">' . e($a['kind'] === 'weather' ? L('طقس', 'Weather') : L('رسمي', 'Official')) . '</span>' . ($a['wilayat'] !== '' ? ' <span class="badge ok">' . e(wilayat_name($a['wilayat'])) . '</span>' : '') . '<h2>' . post_text('alert.title',(int)$a['id'],pick($a,'title')) . '</h2>' . post_text('alert.body',(int)$a['id'],pick($a,'body'),true) . '<p class="muted small">' . e(fmt_date((int)$a['created_at'])) . '</p></div>';
    echo '<p class="notice">' . e(L('تُنشر التنبيهات يدوياً من فريق بيدار نقلاً عن الجهات الرسمية.', 'Alerts are posted by hand by the Bidar team from official sources.')) . '</p>';
    page(L('التنبيهات', 'Alerts'), ob_get_clean());
}

// Link previews use the same public post revision as the discussion itself.
// Never forward free-form notification bodies, order details or personal messages.
function notification_posts(array $rows, bool $titlesOnly=false): array
{
    $questions=$answers=$orders=[];
    foreach ($rows as $i=>$n) {
        $rows[$i]['title_html']=e($n['title']);
        $rows[$i]['body_html']=e(clip((string)$n['body'],140));
        if ($n['type']==='replies' && preg_match('~^/questions/(\d+)(?:#a(\d+))?$~D',$n['link'],$match)) {
            $questions[(int)$match[1]][]=$i;
            if (isset($match[2])) $answers[(int)$match[2]]= (int)$match[1];
        } elseif (!$titlesOnly && $n['type']==='market' && preg_match('~^/orders/(\d+)$~D',$n['link'],$match)) {
            $orders[(int)$match[1]][]=$i;
        }
    }
    $marks=static fn(array $ids)=>implode(',',array_fill(0,count($ids),'?'));
    if ($questions) {
        $visible=all("SELECT id,title FROM questions WHERE id IN (".$marks($questions).") AND status='visible'
            AND (group_id=0 OR group_id IN (SELECT id FROM groups_ WHERE status='active'))",array_keys($questions));
        $bodies=$answers && !$titlesOnly ? array_column(all("SELECT id,body,question_id FROM answers
            WHERE id IN (".$marks($answers).") AND status='visible'",array_keys($answers)),null,'id') : [];
        foreach ($visible as $q) {
            $qid=(int)$q['id'];
            foreach ($questions[$qid] as $i) {
                if (preg_match('/#a(\d+)$/D',$rows[$i]['link'],$match)) {
                    $aid=(int)$match[1];
                    $rows[$i]['title_html']=e(L('إجابة جديدة على: ', 'New answer on: ')).post_text('q.title',$qid,$q['title']);
                    if ((int)($bodies[$aid]['question_id']??0)===$qid) {
                        $rows[$i]['body_html']=post_text('a.body',$aid,$bodies[$aid]['body'],false,120);
                    }
                } elseif (!$titlesOnly && $q['title']===$rows[$i]['body']) {
                    $rows[$i]['body_html']=post_text('q.title',$qid,$q['title'],false,140);
                }
            }
        }
    }
    if ($orders) {
        foreach (all("SELECT o.id,l.id AS listing_id,l.title FROM orders o JOIN listings l ON l.id=o.listing_id
            WHERE o.id IN (".$marks($orders).") AND l.status IN ('active','sold')",array_keys($orders)) as $o) {
            foreach ($orders[$o['id']] as $i) if ($rows[$i]['body']===$o['title']) {
                $rows[$i]['body_html']=post_text('listing.title',(int)$o['listing_id'],$o['title'],false,140);
            }
        }
    }
    return $rows;
}

function h_notifications(): void
{
    $u = require_login();
    if (is_post()) { csrf_check(); q('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at = 0', [now(), $u['id']]); redirect('/notifications'); }
    $rows = all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 60', [$u['id']]);
    ob_start(); ?>
<div class="head"><h1><?= e(L('تنبيهاتي', 'My notifications')) ?></h1><a href="<?= e(url('/notifications/settings')) ?>"><?= e(L('الإعدادات', 'Settings')) ?></a></div>
<?php if (!$rows): ?><?= empty_state(L('لا تنبيهات بعد. ستجد هنا الردود على أسئلتك ونتائج فحوصك.', 'No notifications yet. Replies to your questions and photo checks appear here.')) ?><?php else: ?>
<form method="post"><?= csrf_field() ?><button class="link" type="submit"><?= e(L('تعليم الكل كمقروء', 'Mark all as read')) ?></button></form>
<div class="list"><?php foreach (notification_posts($rows) as $n): ?><a class="qcard<?= $n['read_at'] ? '' : ' unread' ?>" href="<?= e(url($n['link'] !== '' ? $n['link'] : '/notifications')) ?>"><div><strong><?= $n['title_html'] ?></strong>
<?php if (trim((string)$n['body']) !== ''): ?><div class="small"><?= $n['body_html'] ?></div><?php endif; ?><div class="muted small"><?= e(ago((int)$n['created_at'])) ?></div></div></a><?php endforeach; ?></div><?php endif; ?>
<?php page(L('تنبيهاتي', 'My notifications'), ob_get_clean(), ['noindex' => true]);
}

function h_notif_settings(): void
{
    $u = require_login(); $id = (int)$u['id'];
    if (is_post()) {
        csrf_check();
        set_pref($id, 'mute_all', post('mute_all') === '1' ? '1' : '0');
        foreach (array_keys(notif_types()) as $t) set_pref($id, 'n_' . $t, post('n_' . $t) === '1' ? '1' : '0');
        $qf = post('quiet_from'); $qt = post('quiet_to');
        set_pref($id, 'quiet_from', ctype_digit($qf) && (int)$qf < 24 ? $qf : ''); set_pref($id, 'quiet_to', ctype_digit($qt) && (int)$qt < 24 ? $qt : '');
        set_pref($id, 'weekly', post('weekly') === '1' ? '1' : '0');
        q('UPDATE users SET notify = ? WHERE id = ?', [post('email_on') === '1' ? 1 : 0, $id]);
        flash('ok', t('saved')); redirect('/notifications/settings');
    }
    $hours = ''; for ($h = 0; $h < 24; $h++) $hours .= '<option value="' . $h . '">' . sprintf('%02d:00', $h) . '</option>';
    $sel = fn(string $k) => str_replace('value="' . pref($id, $k, '') . '"', 'value="' . pref($id, $k, '') . '" selected', $hours);
    ob_start(); ?>
<h1><?= e(L('إعدادات التنبيهات', 'Notification settings')) ?></h1>
<form method="post" class="card form"><?= csrf_field() ?>
<label class="check"><input type="checkbox" name="mute_all" value="1" <?= pref($id, 'mute_all') === '1' ? 'checked' : '' ?>> <strong><?= e(L('كتم كل التنبيهات والتذكيرات', 'Mute all reminders and alerts')) ?></strong></label>
<fieldset><legend><?= e(L('أنواع التنبيهات', 'Alert types')) ?></legend>
<?php foreach (notif_types() as $k => $n): ?><label class="check"><input type="checkbox" name="n_<?= e($k) ?>" value="1" <?= pref($id, 'n_' . $k, '1') === '1' ? 'checked' : '' ?>> <span><?= e($n) ?></span></label><?php endforeach; ?></fieldset>
<div class="row2"><label><?= e(L('ساعات الهدوء: من', 'Quiet hours: from')) ?><select name="quiet_from"><option value=""></option><?= $sel('quiet_from') ?></select></label><label><?= e(L('إلى', 'to')) ?><select name="quiet_to"><option value=""></option><?= $sel('quiet_to') ?></select></label></div>
<label class="check"><input type="checkbox" name="weekly" value="1" <?= pref($id, 'weekly') === '1' ? 'checked' : '' ?>> <span><?= e(L('ملخص أسبوعي واحد بدل رسائل البريد المتفرقة', 'One weekly summary instead of separate emails')) ?></span></label>
<label class="check"><input type="checkbox" name="email_on" value="1" <?= $u['notify'] ? 'checked' : '' ?>> <span><?= e(L('أرسل لي بريداً إلكترونياً عند وصول إجابة أو طلب', 'Email me when an answer or order arrives')) ?></span></label>
<p class="small muted"><?= e(L('التنبيهات الرسمية العاجلة لآفات النخيل قد تبقى ظاهرة في أعلى الصفحة. التنبيهات الفورية عبر المتصفح (Push) ستُضاف لاحقاً.', 'Urgent official pest alerts may stay on the page. Browser push notifications will be added later.')) ?></p>
<button class="btn" type="submit"><?= e(t('save')) ?></button></form>
<?php page(L('إعدادات التنبيهات', 'Notification settings'), ob_get_clean(), ['noindex' => true]);
}

/** Once a day (lazily, on the first visit): expire listings older than 30 days (#19). */
function maybe_housekeeping(): void
{
    $today = date('Y-m-d');
    if (setting('hk_day') === $today) return;
    set_setting('hk_day', $today);
    clean_photo_drafts();
    q('DELETE FROM post_translations WHERE updated_at<? OR (translated IS NULL AND lease_until<?)',[now()-90*86400,now()]);
    q("UPDATE listings SET status = 'expired' WHERE status = 'active' AND created_at < ?", [now() - 30 * 86400]);
}
