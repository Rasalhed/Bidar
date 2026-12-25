<?php
declare(strict_types=1);
/* Run daily from cPanel Cron Jobs:  cd /home/<user>/bidar_app/bin && php cron.php   (see README).
   - Monthly care reminders for members' trees (respecting on/off, snooze, skip, mute, quiet hours).
   - Weekly summary email for members who chose "one weekly summary" (Sundays).
   - Follow-up nudges for diagnoses shared with a shop (4 days later). */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BIDAR_CLI', true);
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/../bootstrap.php';
ensure_schema();
$month = (int)date('n'); $ym = date('Ym'); $sent = 0;

// Notification preferences belong to a member. Each garden has its own
// inventory and monthly marker, even when several gardens grow the same crop.
$owner = garden_owner_sql('p.user_id');
foreach (all("SELECT DISTINCT u.id AS owner_id,p.user_id AS garden_key,g.name,u.lang
    FROM garden_plants p JOIN users u ON u.id=$owner
    LEFT JOIN garden_profiles g ON g.user_id=p.user_id WHERE p.crop<>'' AND u.banned=0") as $r) {
    $GLOBALS['LANG'] = is_site_language($r['lang']) ? $r['lang'] : 'ar';
    $uid = (int)$r['owner_id'];
    $garden = (int)$r['garden_key'];
    $last = $garden===$uid ? 'care_last' : 'care_last:'.abs($garden);
    if (pref($uid, 'care_remind', '1') === '0' || pref($uid, $last) === $ym || pref($uid, 'care_skip') === $ym) continue;
    if ((int)pref($uid, 'care_snooze', '0') > now()) continue;
    $lines = [];
    foreach (all("SELECT DISTINCT crop FROM garden_plants WHERE user_id = ? AND crop <> ''", [$garden]) as $c) foreach (tasks_for($c['crop'], $month) as [$type, $text]) $lines[] = crop_name($c['crop']) . ': ' . $text;
    if (!$lines) continue;
    set_pref($uid, $last, $ym);
    $title = L('تذكير العناية بأشجارك هذا الشهر', 'This month\'s care reminders for your trees');
    if ($r['name']) $title = $r['name'].' · '.$title;
    notify($uid, 'care', $title, implode("\n", array_slice($lines, 0, 6)), '/garden'); $sent++;
}
foreach (all("SELECT id, user_id FROM diagnoses WHERE followup_at > 0 AND followup_at <= ? AND helped = 0", [now()]) as $d) {
    notify((int)$d['user_id'], 'heal', ['هل ساعدك محل المبيدات؟', 'Did the shop help?'], '', '/heal/' . $d['id'] . '?followup=1');
    q('UPDATE diagnoses SET followup_at = 0 WHERE id = ?', [$d['id']]); $sent++;
}
if ((int)date('w') === 0) {
    foreach (all('SELECT user_id FROM user_prefs WHERE k = ? AND v = ?', ['weekly', '1']) as $r) {
        $uid = (int)$r['user_id']; $u = one('SELECT email, notify, lang FROM users WHERE id = ? AND banned = 0', [$uid]);
        $rows = all('SELECT title FROM notifications WHERE user_id = ? AND digested = 0 ORDER BY id DESC LIMIT 20', [$uid]);
        if ($u && $u['notify'] && $rows && pref($uid, 'mute_all') !== '1') {
            $body = implode("\n", array_map(fn($x) => '- ' . $x['title'], $rows));
            $link = rtrim((string)cfg('base_url', ''), '/') . '/notifications';
            $subject = $u['lang'] === 'ar' ? 'بيدار · الملخص الأسبوعي' : tr_text('Bidar: weekly summary', $u['lang']);
            if (bidar_mail($u['email'], $subject, $body . "\n\n" . $link)) {
                q('UPDATE notifications SET digested = 1 WHERE user_id = ?', [$uid]); $sent++;
            }
        }
    }
}
echo "ok $sent\n";
