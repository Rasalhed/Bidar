<?php
declare(strict_types=1);

require_once __DIR__ . '/email.php';

function valid_member_password(mixed $pass): bool
{
    return is_string($pass) && !str_contains($pass, "\0") && mb_check_encoding($pass, 'UTF-8') && mb_strlen($pass) >= 8;
}

function h_signup(): void
{
    $expertSignup = bidar_expert_host() || qs('expert') === '1';
    if (current_user()) redirect($expertSignup ? '/expert/apply' : '/account');
    if ($expertSignup) $_SESSION['next'] = '/expert/apply';
    header('Cache-Control: no-store');
    if (qs('step') === 'verify') { h_verify_email(); return; }
    $default = 'member';
    $err = []; $v = ['requested_level' => $default, 'name' => '', 'contact' => '', 'wilayat' => '', 'town'=>''];
    if (is_post()) {
        csrf_check();
        foreach ($v as $k => $_) $v[$k] = post($k);
        if (!isset($_POST['requested_level'])) $v['requested_level'] = $default;
        if (!isset(membership_options()[$v['requested_level']])) {
            $err['requested_level'] = L('اختر مستوى عضويتك','Choose your membership level');
        }
        $pass = $_POST['password'] ?? '';
        // Also accept the previous form from browsers that already had signup open.
        $phone = '';
        if (!isset($_POST['contact'])) {
            $v['contact'] = post('email') !== '' ? post('email') : post('phone');
            if (post('email') !== '' && post('phone') !== '') {
                $phone = normalize_phone(post('phone'));
                if (!valid_phone($phone)) $err['contact'] = t('err_phone');
            }
        }
        $email = strtolower($v['contact']);
        if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > 80) $err['name'] = t('err_name');
        if (preg_match('/\A(?=.*\p{Nd})[\p{Nd}\s()+.\-]+\z/u', $email)) {
            $err['contact'] = t('sms_unavailable');
        } elseif (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err['contact'] = t('err_email');
        }
        if (!isset(wilayats()[$v['wilayat']]) || (($v['town']!=='' || post('consent')==='1') && !oman_place($v['wilayat'],$v['town']))) $err['wilayat'] = t('err_wilayat');
        if (!valid_member_password($pass)) $err['password'] = t('err_pass');
        if (post('terms') !== '1') $err['terms'] = t('err_terms');
        if (throttle_count('signup:' . client_ip(), 3600) >= 10) $err[] = t('err_toomany');
        if (!$err && val('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) $err['contact'] = t('err_email_taken');
        if (!$err) {
            $pending = $v;
            unset($pending['contact']);
            $pending['email'] = $email;
            $pending['phone'] = $phone;
            $pending['lang'] = lang();
            $pending['weather'] = post('consent')==='1';
            $pending['terms_v1'] = now();
            $pending['chat_terms'] = post('chat_terms')==='1';
            $pending['pass_hash'] = password_hash($pass, PASSWORD_DEFAULT);
            $error = send_signup_code($pending);
            if ($error === '') redirect('/signup?step=verify');
            $err[] = $error;
        }
    }
    page(t('signup_title'), view('signup', ['err' => $err, 'v' => $v]), ['back' => '/', 'noindex' => true]);
}

function h_login(): void
{
    if (current_user()) redirect(bidar_expert_host() ? '/expert/apply' : '/account');
    if (bidar_expert_host() && !isset($_SESSION['next'])) $_SESSION['next'] = '/expert/apply';
    if (!is_post() && qs('next') !== '') $_SESSION['next'] = safe_next(qs('next'));
    $err = []; $id = '';
    if (is_post()) {
        csrf_check();
        $id = post('id'); $pass = $_POST['password'] ?? '';
        $key = 'login:' . client_ip() . ':' . strtolower($id);
        if (throttle_count($key, 900) >= 8) { $err[] = t('err_toomany'); }
        else {
            $sql = "SELECT u.id,u.banned,u.pass_hash,COALESCE(p.v,'') AS login_version
                FROM users u LEFT JOIN user_prefs p ON p.user_id=u.id AND p.k='auth_version' WHERE ";
            $u = str_contains($id, '@')
                ? one($sql.'u.email = ?', [strtolower($id)])
                : one($sql."u.phone <> '' AND u.phone = ?", [normalize_phone($id)]);
            if ($u && !$u['banned'] && is_string($pass) && password_verify($pass, $u['pass_hash'])) {
                if (password_needs_rehash($u['pass_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET pass_hash=? WHERE id=? AND pass_hash=? AND banned=0',
                    [password_hash($pass, PASSWORD_DEFAULT), $u['id'], $u['pass_hash']]);
                $next = safe_next($_SESSION['next'] ?? '/');
                unset($_SESSION['pending_signup'], $_SESSION['signup_code'], $_SESSION['next']);
                login_user((int)$u['id'],$u['login_version']);
                redirect($next);
            }
            throttle_hit($key);
            $err[] = t('err_login');
        }
    }
    ob_start(); ?>
<div class="solo stack"><h1><?= e(t('login')) ?></h1><?= errs($err) ?>
<form method="post" class="form"><?= csrf_field() ?>
<label><?= e(t('f_email_or_phone')) ?><input name="id" value="<?= e($id) ?>" required dir="ltr" autocomplete="username"></label>
<label><?= e(t('f_password')) ?><input type="password" name="password" required autocomplete="current-password"></label>
<button class="btn block" type="submit"><?= e(t('login')) ?></button></form>
<p><a href="<?= e(url('/forgot')) ?>"><?= e(t('forgot')) ?></a></p>
<section class="card"><h2><?= e(t('no_account')) ?></h2><p><?= e(L('الانضمام مجاني ويستغرق دقيقتين.', 'Joining is free and takes two minutes.')) ?></p><a class="btn ghost" href="<?= e(url('/signup')) ?>"><?= e(L('انضم مجاناً', 'Join for free')) ?></a></section></div>
<?php page(t('login'), ob_get_clean(), ['back' => '/', 'noindex' => true]);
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

function consume_reset(int $id, string $tokenHash, string $newHash): bool
{
    $changed = false;
    garden_tx(function () use ($id,$tokenHash,$newHash,&$changed) {
        $lock = db_driver()==='mysql' ? ' FOR UPDATE' : '';
        if (!val("SELECT 1 FROM users WHERE id=? AND banned=0$lock",[$id])) return;
        if (q('DELETE FROM resets WHERE user_id=? AND token_hash=? AND expires>?',[$id,$tokenHash,now()])->rowCount()!==1) return;
        q('UPDATE users SET pass_hash=? WHERE id=?',[$newHash,$id]);
        revoke_user_sessions($id);
        $changed = true;
    });
    return $changed;
}

function h_reset(): void
{
    $tok = qs('t', post('t'));
    $r = $tok !== '' ? one('SELECT * FROM resets WHERE token_hash = ? AND expires > ?', [hash('sha256', $tok), now()]) : null;
    $err = [];
    if ($r && is_post()) {
        csrf_check();
        $pass = $_POST['password'] ?? '';
        if (!valid_member_password($pass)) $err['password'] = t('err_pass');
        elseif (consume_reset((int)$r['user_id'],$r['token_hash'],password_hash($pass,PASSWORD_DEFAULT))) {
            flash('ok', t('reset_done'));
            redirect('/login');
        } else $r = null;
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
            $uid=(int)$u['id'];
            $town=post('town',$w===$u['wilayat'] ? pref($uid,'town') : '');
            if (!isset(wilayats()[$w]) || ($town!=='' && !oman_place($w,$town))) {
                flash('err',t('err_wilayat'));
            } elseif (mb_strlen($name) >= 2 && (post('phone') === '' || valid_phone($phone))) {
                garden_tx(function() use($uid,$name,$phone,$w,$town) {
                    q('UPDATE users SET name=?, phone=?, wilayat=?, notify=? WHERE id=?', [$name, $phone, $w, post('notify', '1') === '1' ? 1 : 0, $uid]);
                    set_pref($uid,'town',$town);
                });
                flash('ok', t('saved'));
            } else flash('err', t('err_phone'));
        } elseif ($act === 'chat_terms') {
            garden_tx(static function () use ($u) {
                $lock=db_driver()==='mysql' ? ' FOR UPDATE' : '';
                garden_require((bool)val("SELECT id FROM users WHERE id=?$lock",[$u['id']]));
                chat_terms_choice((int)$u['id'],post('chat_terms')==='1');
            });
            flash('ok', t('saved'));
            redirect('/account#ai-chat');
        } elseif ($act === 'notify_toggle') {
            q('UPDATE users SET notify=? WHERE id=?', [$u['notify'] ? 0 : 1, $u['id']]);
            flash('ok', t('saved'));
        } elseif ($act === 'expert') {
            // Older account forms must go through the same review as new applications.
            redirect('/expert/apply');
        } elseif ($act === 'listing_status') {
            $lid = (int)post('id'); $s = post('status');
            if (in_array($s, ['active', 'sold', 'hidden'], true)) q('UPDATE listings SET status = ? WHERE id = ? AND user_id = ? AND status <> \'pending\'', [$s, $lid, $u['id']]);
            flash('ok', t('saved'));
        } elseif ($act === 'delete_q') {
            // An older account tab may still use the previous delete button.
            redirect(forum_delete_path((int)post('id'),null,true));
        } elseif ($act === 'delete_account' && !$u['is_admin'] && post('confirm') === 'DELETE') {
            erase_member_account((int)$u['id']);
            logout_user(); flash('ok', t('account_deleted')); redirect('/');
        }
        redirect('/account');
    }
    $myq = all('SELECT id,title,group_id,answers_count,created_at,status FROM questions WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$u['id']]);
    $n = fn(string $sql) => (int)val($sql);
    page(t('nav_account'), view('account', ['u' => $u, 'myq' => $myq, 'todo' => $u['is_admin'] ? array_sum(array_column(admin_work(), 1)) : 0,
        'review' => is_expert($u) ? $n("SELECT COUNT(*) FROM diagnoses WHERE status = 'review'") : 0]), ['noindex' => true]);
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
