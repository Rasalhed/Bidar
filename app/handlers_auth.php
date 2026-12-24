<?php
declare(strict_types=1);

require_once __DIR__ . '/email.php';

function h_signup(): void
{
    if (current_user()) redirect('/account');
    $err = []; $v = ['name' => '', 'email' => '', 'phone' => '', 'wilayat' => 'muscat', 'kind' => 'hobbyist'];
    if (is_post()) {
        csrf_check();
        foreach ($v as $k => $_) $v[$k] = post($k);
        $pass = $_POST['password'] ?? '';
        $phone = normalize_phone($v['phone']);
        if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > 80) $err[] = t('err_name');
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 190) $err[] = t('err_email');
        if (!valid_phone($phone)) $err[] = t('err_phone');
        if (!isset(wilayats()[$v['wilayat']])) $err[] = t('err_wilayat');
        if (!isset(kinds()[$v['kind']])) $v['kind'] = 'hobbyist';
        if (!is_string($pass) || strlen($pass) < 8 || str_contains($pass, "\0")) $err[] = t('err_pass');
        if (post('terms') !== '1') $err[] = t('err_terms');
        if (throttle_count('signup:' . client_ip(), 3600) >= 10) $err[] = t('err_toomany');
        if (!$err && val('SELECT COUNT(*) FROM users WHERE email = ?', [strtolower($v['email'])])) $err[] = t('err_email_taken');
        if (!$err) {
            $v['email'] = strtolower($v['email']);
            $pending = $v;
            $pending['phone'] = $phone;
            $pending['lang'] = lang();
            $pending['pass_hash'] = password_hash($pass, PASSWORD_DEFAULT);
            $error = send_signup_code($pending);
            if ($error === '') redirect('/verify-email');
            $err[] = $error;
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1 style="margin:0 0 6px;font-size:26px"><?= e(L('انضم إلى بيدار', 'Join Bidar')) ?></h1>
<p class="muted" style="margin:0 0 18px;font-size:14px"><?= e(L('اسأل الخبراء، تعلّم من المزارعين، وبِع أو اشترِ النباتات والمستلزمات الزراعية.', 'Ask experts, learn from growers, and buy or sell plants and farm supplies.')) ?></p>
<?= errs($err) ?>
<form method="post" class="form"><?= csrf_field() ?>
<label><?= e(t('f_name')) ?><input name="name" value="<?= e($v['name']) ?>" required maxlength="80" autocomplete="name"></label>
<label><?= e(t('f_email')) ?><input type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="email" dir="ltr"></label>
<label><?= e(t('f_phone')) ?><input type="tel" name="phone" value="<?= e($v['phone']) ?>" required dir="ltr" placeholder="9XXXXXXX" autocomplete="tel"><span class="hint"><?= e(L('لا يظهر رقمك لأحد إلا إذا قررت إظهاره.', 'Your number is never shown unless you choose to show it.')) ?></span></label>
<label><?= e(t('f_wilayat')) ?><select name="wilayat"><?= opts(wilayats(), $v['wilayat']) ?></select></label>
<fieldset class="chips"><legend><?= e(t('f_kind')) ?></legend>
<?php foreach (kinds() as $k => $n): ?><label class="chipopt"><input type="radio" name="kind" value="<?= e($k) ?>" <?= $v['kind'] === $k ? 'checked' : '' ?>><span><?= e($n[lang() === 'ar' ? 0 : 1]) ?></span></label><?php endforeach; ?>
</fieldset>
<label><?= e(t('f_password')) ?><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
<div class="notice"><?= e(t('sandbox_notice')) ?></div>
<label class="check"><input type="checkbox" name="terms" value="1" required> <span><?= e(t('agree_terms')) ?> <a href="<?= e(url('/terms')) ?>"><?= e(t('terms')) ?></a></span></label>
<button class="btn block" type="submit"><?= e(L('إرسال رمز التأكيد', 'Send verification code')) ?></button>
</form>
<p class="small"><?= e(t('have_account')) ?> <a href="<?= e(url('/login')) ?>"><?= e(t('login')) ?></a></p></div>
<?php page(t('signup_title'), ob_get_clean(), ['head' => ['title' => t('signup_title'), 'action' => '<span class="trialtag">' . e(t('trial_chip')) . '</span>']]);
}

function errs(array $err): string
{
    if (!$err) return '';
    return '<div class="flash err"><ul>' . implode('', array_map(fn($x) => '<li>' . e($x) . '</li>', array_unique($err))) . '</ul></div>';
}

function h_login(): void
{
    if (current_user()) redirect('/account');
    if (!is_post() && qs('next') !== '') $_SESSION['next'] = safe_next(qs('next'));
    $err = []; $id = '';
    if (is_post()) {
        csrf_check();
        $id = post('id'); $pass = $_POST['password'] ?? '';
        $key = 'login:' . client_ip() . ':' . strtolower($id);
        if (throttle_count($key, 900) >= 8) { $err[] = t('err_toomany'); }
        else {
            $phone = normalize_phone($id);
            $u = one('SELECT * FROM users WHERE email = ? OR (phone <> \'\' AND phone = ?)', [strtolower($id), $phone]);
            if ($u && !$u['banned'] && is_string($pass) && password_verify($pass, $u['pass_hash'])) {
                if (password_needs_rehash($u['pass_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
                $next = safe_next($_SESSION['next'] ?? '/');
                unset($_SESSION['pending_signup'], $_SESSION['signup_code']);
                login_user((int)$u['id']);
                redirect($next);
            }
            throttle_hit($key);
            $err[] = t('err_login');
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(t('login')) ?></h1><?= errs($err) ?>
<form method="post" class="form"><?= csrf_field() ?>
<label><?= e(t('f_email_or_phone')) ?><input name="id" value="<?= e($id) ?>" required dir="ltr" autocomplete="username"></label>
<label><?= e(t('f_password')) ?><input type="password" name="password" required autocomplete="current-password"></label>
<button class="btn block" type="submit"><?= e(t('login')) ?></button></form>
<p class="small"><a href="<?= e(url('/forgot')) ?>"><?= e(t('forgot')) ?></a></p>
<p class="small"><?= e(t('no_account')) ?> <a href="<?= e(url('/signup')) ?>"><?= e(t('signup_btn')) ?></a></p></div>
<?php page(t('login'), ob_get_clean());
}

function h_logout(): void { if (is_post()) { csrf_check(); logout_user(); } redirect('/'); }

function h_forgot(): void
{
    $sent = false;
    if (is_post()) {
        csrf_check();
        $email = strtolower(post('email'));
        if (throttle_count('forgot:' . client_ip(), 3600) < 5) {
            throttle_hit('forgot:' . client_ip());
            $u = filter_var($email, FILTER_VALIDATE_EMAIL) ? one('SELECT id, email FROM users WHERE email = ? AND banned = 0', [$email]) : null;
            if ($u) {
                $tok = bin2hex(random_bytes(24));
                q('INSERT INTO resets (token_hash, user_id, expires) VALUES (?,?,?)', [hash('sha256', $tok), $u['id'], now() + 3600]);
                $link = rtrim((string)cfg('base_url', ''), '/') . url('/reset?t=' . $tok);
                if (!bidar_mail($u['email'], t('reset_subject'), t('reset_body') . "\r\n\r\n" . $link)) {
                    q('DELETE FROM resets WHERE token_hash = ?', [hash('sha256', $tok)]);
                }
            }
        }
        $sent = true;
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(t('forgot')) ?></h1>
<?php if ($sent): ?><div class="flash ok"><?= e(t('reset_sent')) ?></div><?php else: ?>
<form method="post" class="form"><?= csrf_field() ?>
<label><?= e(t('f_email')) ?><input type="email" name="email" required dir="ltr"></label>
<button class="btn" type="submit"><?= e(t('send')) ?></button></form><?php endif; ?></div>
<?php page(t('forgot'), ob_get_clean());
}

function h_reset(): void
{
    $tok = qs('t', post('t'));
    $r = $tok !== '' ? one('SELECT * FROM resets WHERE token_hash = ? AND expires > ?', [hash('sha256', $tok), now()]) : null;
    $err = [];
    if ($r && is_post()) {
        csrf_check();
        $pass = $_POST['password'] ?? '';
        if (!is_string($pass) || strlen($pass) < 8) $err[] = t('err_pass');
        else {
            q('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $r['user_id']]);
            q('DELETE FROM resets WHERE user_id = ?', [$r['user_id']]);
            flash('ok', t('reset_done'));
            redirect('/login');
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(t('reset_title')) ?></h1>
<?php if (!$r): ?><div class="flash err"><?= e(t('reset_bad')) ?></div><?php else: ?><?= errs($err) ?>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="t" value="<?= e($tok) ?>">
<label><?= e(t('f_password')) ?><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
<button class="btn" type="submit"><?= e(t('save')) ?></button></form><?php endif; ?></div>
<?php page(t('reset_title'), ob_get_clean(), ['noindex' => true]);
}

function h_account(): void
{
    $u = require_login();
    if (is_post()) {
        csrf_check();
        $act = post('act');
        if ($act === 'profile') {
            $name = post('name'); $phone = normalize_phone(post('phone')); $w = post('wilayat');
            if (mb_strlen($name) >= 2 && valid_phone($phone) && isset(wilayats()[$w])) {
                q('UPDATE users SET name=?, phone=?, wilayat=?, notify=? WHERE id=?', [$name, $phone, $w, post('notify') === '1' ? 1 : 0, $u['id']]);
                flash('ok', t('saved'));
            } else flash('err', t('err_phone'));
        } elseif ($act === 'notify_toggle') {
            q('UPDATE users SET notify=? WHERE id=?', [$u['notify'] ? 0 : 1, $u['id']]);
            flash('ok', t('saved'));
        } elseif ($act === 'expert' && is_expert($u)) {
            q('UPDATE users SET expert_title=?, expert_specialties=?, expert_bio=? WHERE id=?', [clip(post('expert_title'), 120), clip(post('expert_specialties'), 255), clip(post('expert_bio'), 2000), $u['id']]);
            flash('ok', t('saved'));
        } elseif ($act === 'listing_status') {
            $lid = (int)post('id'); $s = post('status');
            if (in_array($s, ['active', 'sold', 'hidden'], true)) q('UPDATE listings SET status = ? WHERE id = ? AND user_id = ? AND status <> \'pending\'', [$s, $lid, $u['id']]);
            flash('ok', t('saved'));
        } elseif ($act === 'delete_q') {
            $qid = (int)post('id');
            if (one('SELECT id FROM questions WHERE id=? AND user_id=?', [$qid, $u['id']])) { delete_question($qid); flash('ok', t('deleted')); }
        } elseif ($act === 'delete_account' && post('confirm') === 'DELETE') {
            foreach (all('SELECT id FROM questions WHERE user_id = ?', [$u['id']]) as $r) delete_question((int)$r['id']);
            foreach (all('SELECT id FROM listings WHERE user_id = ?', [$u['id']]) as $r) { delete_photos('l', (int)$r['id']); }
            q('DELETE FROM listings WHERE user_id = ?', [$u['id']]);
            q('DELETE FROM answers WHERE user_id = ?', [$u['id']]);
            foreach (['garden_runs', 'garden_samples', 'garden_map', 'garden_zones', 'garden_calcs', 'garden_lab',
                      'garden_shifts', 'garden_sites', 'garden_plans', 'garden_tasks', 'garden_plants', 'garden_observations', 'garden_profiles'] as $table) {
                q("DELETE FROM $table WHERE user_id = ?", [$u['id']]);
            }
            q('DELETE FROM users WHERE id = ?', [$u['id']]);
            logout_user(); flash('ok', t('account_deleted')); redirect('/');
        }
        redirect('/account');
    }
    $myq = all('SELECT id,title,answers_count,created_at FROM questions WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$u['id']]);
    $myl = all('SELECT id,title,status,category,created_at FROM listings WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$u['id']]);
    $chev = '<span class="end">' . icon('chev') . '</span>';
    ob_start(); ?>
<div class="stack">
<h1 class="deskonly"><?= e(t('nav_account')) ?></h1>
<details class="profile" id="edit" style="display:block"><summary style="display:flex;align-items:center;gap:14px;list-style:none;cursor:pointer">
<span class="av lg"><?= e(initial((string)$u['name'])) ?></span><span class="grow"><b><?= e($u['name']) ?><?= user_badge($u) ?></b><small><?= e(wilayat_name($u['wilayat'])) ?> · <?= e(kind_name($u['kind'])) ?></small></span><span><?= e(L('تعديل', 'Edit')) ?></span></summary>
<form method="post" class="form" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="act" value="profile">
<label><?= e(t('f_name')) ?><input name="name" value="<?= e($u['name']) ?>" required maxlength="80"></label>
<label><?= e(t('f_phone')) ?><input name="phone" value="<?= e($u['phone']) ?>" required dir="ltr"></label>
<label><?= e(t('f_wilayat')) ?><select name="wilayat"><?= opts(wilayats(), $u['wilayat']) ?></select></label>
<label class="check"><input type="checkbox" name="notify" value="1" <?= $u['notify'] ? 'checked' : '' ?>> <span><?= e(t('notify_me')) ?></span></label>
<button class="btn" type="submit"><?= e(t('save')) ?></button></form></details>
<?php if (is_expert($u)): ?>
<details class="card"><summary><?= e(t('expert_profile')) ?></summary>
<form method="post" class="form" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="act" value="expert">
<label><?= e(t('f_expert_title')) ?><input name="expert_title" value="<?= e($u['expert_title']) ?>" maxlength="120"></label>
<label><?= e(t('f_specialties')) ?><input name="expert_specialties" value="<?= e($u['expert_specialties']) ?>" maxlength="255"></label>
<label><?= e(t('f_bio')) ?><textarea name="expert_bio" rows="5" maxlength="2000"><?= e($u['expert_bio'] ?? '') ?></textarea></label>
<button class="btn" type="submit"><?= e(t('save')) ?></button></form></details>
<?php endif; ?>
<nav class="lc" aria-label="<?= e(t('nav_account')) ?>">
<?php if ($u['is_admin']): ?><a href="<?= e(url('/admin')) ?>"><?= icon('shield') ?><span class="grow"><?= e(t('admin')) ?></span><?= $chev ?></a><?php endif; ?>
<a href="#myq"><?= icon('q') ?><span class="grow"><?= e(t('my_questions')) ?></span><?= $chev ?></a>
<a href="<?= e(url('/my-listings')) ?>"><?= icon('market') ?><span class="grow"><?= e(t('my_listings')) ?></span><?= $chev ?></a>
<a href="<?= e(url('/my-crops')) ?>"><?= icon('palm') ?><span class="grow"><?= e(L('محاصيلي', 'My crops')) ?></span><?= $chev ?></a>
<a href="<?= e(url('/my-groups')) ?>"><?= icon('community') ?><span class="grow"><?= e(L('مجموعاتي', 'My groups')) ?></span><?= $chev ?></a>
<a href="<?= e(url('/heal/mine')) ?>"><?= icon('cam') ?><span class="grow"><?= e(L('تشخيصاتي السابقة', 'My past diagnoses')) ?></span><?= $chev ?></a>
<a href="<?= e(url('/guides')) ?>"><?= icon('book') ?><span class="grow"><?= e(t('nav_guides')) ?></span><?= $chev ?></a>
</nav>
<div class="lc">
<div><span class="grow"><?= e(L('اللغة', 'Language')) ?></span><span class="seg" style="width:190px"><a href="<?= e(url('/lang/ar')) ?>" class="<?= lang() === 'ar' ? 'on' : '' ?>" lang="ar">العربية</a><a href="<?= e(url('/lang/en')) ?>" class="<?= lang() === 'en' ? 'on' : '' ?>" lang="en">English</a></span></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="notify_toggle"><button type="submit" role="switch" aria-checked="<?= $u['notify'] ? 'true' : 'false' ?>" style="display:flex;align-items:center;gap:12px;width:100%;min-height:56px;padding:10px 16px;background:none;border:0;font:inherit;color:inherit;text-align:start;cursor:pointer"><span class="grow"><?= e(L('تنبيهات الردود على أسئلتي بالبريد', 'Email me about replies to my questions')) ?></span><span class="switch<?= $u['notify'] ? ' on' : '' ?>"><span></span></span></button></form>
<a href="<?= e(url('/notifications/settings')) ?>"><span class="grow"><?= e(L('إعدادات التنبيهات', 'Notification settings')) ?></span><?= $chev ?></a>
<a href="<?= e(url('/terms')) ?>"><span class="grow"><?= e(L('الشروط وسياسة الخصوصية', 'Terms and privacy policy')) ?></span><?= $chev ?></a>
<form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit" class="red" style="display:flex;align-items:center;width:100%;min-height:56px;padding:10px 16px;background:none;border:0;font:inherit;font-weight:700;color:var(--danger);text-align:start;cursor:pointer"><?= e(t('logout')) ?></button></form>
</div>
<section id="myq"><?= sh(t('my_questions'), '/ask', t('ask_new')) ?>
<?php if (!$myq): ?><p class="muted"><?= e(t('none_yet')) ?></p><?php else: ?>
<div class="lc"><?php foreach ($myq as $r): ?><div><a class="grow" href="<?= e(url('/questions/' . $r['id'])) ?>" style="color:inherit;text-decoration:none"><?= e($r['title']) ?><span class="sub"><?= e(sprintf(t('n_answers'), (int)$r['answers_count'])) ?> · <?= e(ago((int)$r['created_at'])) ?></span></a>
<form method="post" class="inline" data-confirm="<?= e(t('confirm_delete')) ?>"><?= csrf_field() ?><input type="hidden" name="act" value="delete_q"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="link danger" type="submit"><?= e(t('delete')) ?></button></form></div><?php endforeach; ?></div><?php endif; ?>
</section>
<section><?= sh(t('my_listings'), '/sell', t('add_listing')) ?>
<?php if (!$myl): ?><p class="muted"><?= e(t('none_yet')) ?></p><?php else: ?>
<div class="lc"><?php foreach ($myl as $r): ?><div><a class="grow" href="<?= e(url('/market/' . $r['id'])) ?>" style="color:inherit;text-decoration:none"><?= e($r['title']) ?> <span class="badge <?= $r['status'] === 'active' ? 'ok' : 'sand' ?>"><?= e(t('st_' . $r['status'])) ?></span></a>
<?php if ($r['status'] !== 'pending'): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="listing_status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<select name="status" data-autosubmit aria-label="<?= e(L('حالة الإعلان', 'Listing status')) ?>" style="min-height:38px;width:auto"><?php foreach (['active', 'sold', 'hidden'] as $s): ?><option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= e(t('st_' . $s)) ?></option><?php endforeach; ?></select></form><?php endif; ?></div><?php endforeach; ?></div><?php endif; ?>
</section>
<details class="card"><summary><?= e(t('delete_account')) ?></summary><p class="small"><?= e(t('delete_account_note')) ?></p>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="delete_account">
<label><?= e(t('type_delete')) ?><input name="confirm" autocomplete="off" dir="ltr"></label><button class="btn danger" type="submit"><?= e(t('delete_account')) ?></button></form></details>
</div>
<?php page(t('nav_account'), ob_get_clean(), ['noindex' => true, 'head' => ['tab' => true, 'title' => t('nav_account'), 'action' => '<span class="trialtag">' . e(L('نسخة تجريبية', 'Trial version')) . '</span>']]);
}

/** Only same-site relative paths are allowed after login (no open redirect). */
function safe_next($n): string
{
    if (!is_string($n)) return '/';
    $b = base_path();
    if ($b !== '' && str_starts_with($n, $b)) $n = substr($n, strlen($b));
    if ($n === '' || $n[0] !== '/' || str_starts_with($n, '//') || str_contains($n, '\\') || preg_match('/[\r\n]/', $n)) return '/';
    return $n;
}
