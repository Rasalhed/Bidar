<?php
declare(strict_types=1);
/* Run daily from cPanel Cron Jobs:  php /home/<user>/bidar_app/bin/cron.php   (see README).
   - Monthly care reminders for members' trees (respecting on/off, snooze, skip, mute, quiet hours).
   - Weekly summary email for members who chose "one weekly summary" (Sundays).
   - Follow-up nudges for diagnoses shared with a shop (4 days later). */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BIDAR_CLI', true);
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/../bootstrap.php';
ensure_schema();
$month = (int)date('n'); $ym = date('Ym'); $sent = 0;

foreach (all('SELECT DISTINCT user_id FROM care_trees') as $r) {
    $uid = (int)$r['user_id'];
    if (pref($uid, 'care_remind', '1') === '0' || pref($uid, 'care_last') === $ym || pref($uid, 'care_skip') === $ym) continue;
    if ((int)pref($uid, 'care_snooze', '0') > now()) continue;
    $lines = [];
    foreach (all('SELECT DISTINCT crop FROM care_trees WHERE user_id = ?', [$uid]) as $c) foreach (tasks_for($c['crop'], $month) as [$type, $text]) $lines[] = crop_name($c['crop']) . ': ' . $text;
    if (!$lines) continue;
    set_pref($uid, 'care_last', $ym);
    notify($uid, 'care', L('تذكير العناية بأشجارك هذا الشهر', 'This month\'s care reminders for your trees'), implode("\n", array_slice($lines, 0, 6)), '/care'); $sent++;
}
foreach (all("SELECT id, user_id FROM diagnoses WHERE followup_at > 0 AND followup_at <= ? AND helped = 0", [now()]) as $d) {
    notify((int)$d['user_id'], 'heal', L('هل ساعدك محل المبيدات؟', 'Did the shop help?'), '', '/heal/' . $d['id']);
    q('UPDATE diagnoses SET followup_at = 0 WHERE id = ?', [$d['id']]); $sent++;
}
if ((int)date('w') === 0) {
    foreach (all('SELECT user_id FROM user_prefs WHERE k = ? AND v = ?', ['weekly', '1']) as $r) {
        $uid = (int)$r['user_id']; $u = one('SELECT email, notify FROM users WHERE id = ? AND banned = 0', [$uid]);
        $rows = all('SELECT title FROM notifications WHERE user_id = ? AND digested = 0 ORDER BY id DESC LIMIT 20', [$uid]);
        if ($u && $u['notify'] && $rows) {
            @mail($u['email'], '=?UTF-8?B?' . base64_encode('Bidar: weekly summary') . '?=', implode("\n", array_map(fn($x) => '- ' . $x['title'], $rows)) . "\n\n" . rtrim((string)cfg('base_url', ''), '/') . url('/notifications'), 'From: Bidar <' . (string)cfg('mail_from', 'no-reply@localhost') . ">\r\nContent-Type: text/plain; charset=UTF-8");
            q('UPDATE notifications SET digested = 1 WHERE user_id = ?', [$uid]); $sent++;
        }
    }
}
echo "ok $sent\n";
