<?php
declare(strict_types=1);

function bidar_admin_host(): bool
{
    return in_array(strtolower($_SERVER['HTTP_HOST']??''), ['admin.thebidar.com','admin.thebidar.com:443','admin.thebidar.com:80'], true);
}

// The subdomain shares the deployment and database. Authentication stays host-only.
function admin_dispatch(string $path): bool
{
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $me = current_user();
    if (in_array($path,['/lang/ar','/lang/en','/logout'],true)) return false;
    if (!$me || !$me['is_admin']) {
        if ($me) logout_user();
        if ($path!=='/login' && $path!=='/') redirect('/login');
        admin_signin();
        return true;
    }
    if ($path==='/' || $path==='/login') redirect('/admin?tab=dashboard');
    // Signed-in administrators can open moderation links in their own session.
    if (in_array($path,['/install','/signup','/verify-email','/forgot','/reset','/garden/device'],true)) {
        not_found();
        return true;
    }
    return false;
}

function admin_signin(): void
{
    $error = '';
    $email = '';
    if (is_post()) {
        csrf_check();
        $email = strtolower(post('id'));
        $pwd = $_POST['password']??'';
        $key = 'admin-login:'.client_ip();
        if (throttle_count($key,900)>=8) $error = t('err_toomany');
        else {
            $u = one("SELECT u.id,u.pass_hash,COALESCE(p.v,'') AS login_version
                FROM users u LEFT JOIN user_prefs p ON p.user_id=u.id AND p.k='auth_version'
                WHERE u.email=? AND u.is_admin=1 AND u.banned=0",[$email]);
            // Run the same password check on unknown emails without creating a user.
            $hash = $u['pass_hash'] ?? sprintf('$2y$%02d$',PASSWORD_BCRYPT_DEFAULT_COST).str_repeat('a',53);
            if (is_string($pwd) && password_verify($pwd,$hash) && $u) {
                $_SESSION = [];
                login_user((int)$u['id'],$u['login_version']);
                redirect('/admin?tab=dashboard');
            }
            throttle_hit($key);
            $error = t('err_login');
        }
    }
    page(t('admin'),view('admin_access',compact('error','email')),['noindex'=>true,'back'=>false]);
}

function admin_security(array $me): void
{
    $error = '';
    if (is_post()) {
        csrf_check();
        $uid = (int)$me['id'];
        $key = 'admin-password:'.$uid;
        $old = $_POST['current_password']??'';
        $new = $_POST['new_password']??'';
        if (throttle_count($key,900)>=6) $error = t('err_toomany');
        elseif (!is_string($old) || !password_verify($old,$me['pass_hash'])) {
            throttle_hit($key);
            $error = L('كلمة المرور الحالية غير صحيحة.','The current password is incorrect.');
        } elseif (!valid_member_password($new) || strlen($new)>72 || $new!==($_POST['confirm_password']??'') || $old===$new) {
            $error = L('اختر كلمة مرور مختلفة من 8 أحرف على الأقل وأدخلها مرتين.','Choose a different password of at least 8 characters and enter it twice.');
        } else {
            garden_tx(function () use ($uid,$me,$new) {
                $ok = q('UPDATE users SET pass_hash=? WHERE id=? AND is_admin=1 AND banned=0 AND pass_hash=?',
                    [password_hash($new,PASSWORD_DEFAULT),$uid,$me['pass_hash']]);
                garden_require($ok->rowCount()===1);
                revoke_user_sessions($uid);
            });
            $_SESSION = [];
            login_user($uid);
            flash('ok',L('تم تحديث كلمة المرور وتسجيل الخروج من الجلسات الأخرى.','Password changed. Other sessions have been signed out.'));
            redirect('/admin?tab=security');
        }
    }
    page(t('admin'),admin_nav('security').view('admin_access',['error'=>$error,'email'=>$me['email'],'change'=>true]),['noindex'=>true]);
}
