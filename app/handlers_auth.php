<?php
declare(strict_types=1);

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
        if (!is_string($pass) || strlen($pass) < 8) $err[] = t('err_pass');
        if (post('terms') !== '1') $err[] = t('err_terms');
        if (throttle_count('signup:' . client_ip(), 3600) >= 10) $err[] = t('err_toomany');
        if (!$err && val('SELECT COUNT(*) FROM users WHERE email = ?', [strtolower($v['email'])])) $err[] = t('err_email_taken');
        if (!$err) {
            throttle_hit('signup:' . client_ip());
            $id = ins('INSERT INTO users (name,email,phone,wilayat,kind,lang,pass_hash,created_at) VALUES (?,?,?,?,?,?,?,?)',
                [$v['name'], strtolower($v['email']), $phone, $v['wilayat'], $v['kind'], lang(), password_hash($pass, PASSWORD_DEFAULT), now()]);
            login_user($id);
            flash('ok', t('welcome_msg'));
            redirect('/');
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(t('signup_title')) ?></h1><span class="chip trial"><?= e(t('trial_chip')) ?></span>
<?= errs($err) ?>
<form method="post" class="form"><?= csrf_field() ?>
<label><?= e(t('f_name')) ?><input name="name" value="<?= e($v['name']) ?>" required maxlength="80" autocomplete="name"></label>
<label><?= e(t('f_email')) ?><input type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="email" dir="ltr"></label>
<label><?= e(t('f_phone')) ?><input type="tel" name="phone" value="<?= e($v['phone']) ?>" required dir="ltr" placeholder="9XXXXXXX" autocomplete="tel"></label>
<label><?= e(t('f_wilayat')) ?><select name="wilayat"><?= opts(wilayats(), $v['wilayat']) ?></select></label>
<fieldset class="chips"><legend><?= e(t('f_kind')) ?></legend>
<?php foreach (kinds() as $k => $n): ?><label class="chipopt"><input type="radio" name="kind" value="<?= e($k) ?>" <?= $v['kind'] === $k ? 'checked' : '' ?>><span><?= e($n[lang() === 'ar' ? 0 : 1]) ?></span></label><?php endforeach; ?>
</fieldset>
<label><?= e(t('f_password')) ?><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
<div class="notice"><?= e(t('sandbox_notice')) ?></div>
<label class="check"><input type="checkbox" name="terms" value="1" required> <span><?= e(t('agree_terms')) ?> <a href="<?= e(url('/terms')) ?>"><?= e(t('terms')) ?></a></span></label>
<button class="btn" type="submit"><?= e(t('signup_btn')) ?></button>
</form>
<p class="small"><?= e(t('have_account')) ?> <a href="<?= e(url('/login')) ?>"><?= e(t('login')) ?></a></p></div>
<?php page(t('signup_title'), ob_get_clean());
}

function errs(array $err): string
{
    if (!$err) return '';
    return '<div class="flash err"><ul>' . implode('', array_map(fn($x) => '<li>' . e($x) . '</li>', array_unique($err))) . '</ul></div>';
}

function h_login(): void
{
    if (current_user()) redirect('/account');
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
<button class="btn" type="submit"><?= e(t('login')) ?></button></form>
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
                $from = (string)cfg('mail_from', 'no-reply@localhost');
                @mail($u['email'], '=?UTF-8?B?' . base64_encode(t('reset_subject')) . '?=', t('reset_body') . "\r\n\r\n" . $link,
                    "From: $from\r\nContent-Type: text/plain; charset=UTF-8\r\n");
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
            q('DELETE FROM users WHERE id = ?', [$u['id']]);
            logout_user(); flash('ok', t('account_deleted')); redirect('/');
        }
        redirect('/account');
    }
    $myq = all('SELECT id,title,answers_count,created_at FROM questions WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$u['id']]);
    $myl = all('SELECT id,title,status,category,created_at FROM listings WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$u['id']]);
    ob_start(); ?>
<h1><?= e($u['name']) ?><?= user_badge($u) ?></h1>
<p class="muted"><?= e(kind_name($u['kind'])) ?> · <?= e(wilayat_name($u['wilayat'])) ?></p>
<?php if ($u['is_admin']): ?><p><a class="btn small" href="<?= e(url('/admin')) ?>"><?= e(t('admin')) ?></a></p><?php endif; ?>
<div class="grid2">
<div class="card"><h2><?= e(t('my_profile')) ?></h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="profile">
<label><?= e(t('f_name')) ?><input name="name" value="<?= e($u['name']) ?>" required maxlength="80"></label>
<label><?= e(t('f_phone')) ?><input name="phone" value="<?= e($u['phone']) ?>" required dir="ltr"></label>
<label><?= e(t('f_wilayat')) ?><select name="wilayat"><?= opts(wilayats(), $u['wilayat']) ?></select></label>
<label class="check"><input type="checkbox" name="notify" value="1" <?= $u['notify'] ? 'checked' : '' ?>> <span><?= e(t('notify_me')) ?></span></label>
<button class="btn" type="submit"><?= e(t('save')) ?></button></form>
<p class="small"><?= e(t('lang_label')) ?>: <a href="<?= e(url('/lang/ar')) ?>">العربية</a> · <a href="<?= e(url('/lang/en')) ?>">English</a></p></div>
<?php if (is_expert($u)): ?>
<div class="card"><h2><?= e(t('expert_profile')) ?></h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="expert">
<label><?= e(t('f_expert_title')) ?><input name="expert_title" value="<?= e($u['expert_title']) ?>" maxlength="120"></label>
<label><?= e(t('f_specialties')) ?><input name="expert_specialties" value="<?= e($u['expert_specialties']) ?>" maxlength="255"></label>
<label><?= e(t('f_bio')) ?><textarea name="expert_bio" rows="5" maxlength="2000"><?= e($u['expert_bio'] ?? '') ?></textarea></label>
<button class="btn" type="submit"><?= e(t('save')) ?></button></form></div>
<?php endif; ?>
</div>
<div class="card"><h2><?= e(t('my_questions')) ?></h2>
<?php if (!$myq): ?><p class="muted"><?= e(t('none_yet')) ?></p><?php endif; ?>
<ul class="rows"><?php foreach ($myq as $r): ?><li><a href="<?= e(url('/questions/' . $r['id'])) ?>"><?= e($r['title']) ?></a> <span class="muted small"><?= (int)$r['answers_count'] ?> · <?= e(ago((int)$r['created_at'])) ?></span>
<form method="post" class="inline" data-confirm="<?= e(t('confirm_delete')) ?>"><?= csrf_field() ?><input type="hidden" name="act" value="delete_q"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="link danger" type="submit"><?= e(t('delete')) ?></button></form></li><?php endforeach; ?></ul>
<a class="btn small" href="<?= e(url('/ask')) ?>"><?= e(t('ask_new')) ?></a></div>
<div class="card"><h2><?= e(t('my_listings')) ?></h2>
<?php if (!$myl): ?><p class="muted"><?= e(t('none_yet')) ?></p><?php endif; ?>
<ul class="rows"><?php foreach ($myl as $r): ?><li><a href="<?= e(url('/market/' . $r['id'])) ?>"><?= e($r['title']) ?></a> <span class="badge <?= $r['status'] === 'active' ? 'ok' : 'sand' ?>"><?= e(t('st_' . $r['status'])) ?></span>
<?php if ($r['status'] !== 'pending'): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="listing_status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<select name="status" data-autosubmit><?php foreach (['active', 'sold', 'hidden'] as $s): ?><option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= e(t('st_' . $s)) ?></option><?php endforeach; ?></select></form><?php endif; ?></li><?php endforeach; ?></ul>
<a class="btn small" href="<?= e(url('/sell')) ?>"><?= e(t('add_listing')) ?></a></div>
<div class="card"><form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn ghost" type="submit"><?= e(t('logout')) ?></button></form></div>
<details class="card"><summary><?= e(t('delete_account')) ?></summary><p class="small"><?= e(t('delete_account_note')) ?></p>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="delete_account">
<label><?= e(t('type_delete')) ?><input name="confirm" autocomplete="off" dir="ltr"></label><button class="btn danger" type="submit"><?= e(t('delete_account')) ?></button></form></details>
<?php page(t('nav_account'), ob_get_clean(), ['noindex' => true]);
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
