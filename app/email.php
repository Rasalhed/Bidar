<?php
declare(strict_types=1);

/** Keep the visible sender and the return path on the configured domain. */
function bidar_mail(string $to, string $subject, string $body): bool
{
    $from = (string)cfg('mail_from', '');
    $transport = cfg('mail_transport', 'mail');
    // The fifth mail argument goes to sendmail. Allow only a simple configured address.
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)
        || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._+-]*@[a-zA-Z0-9.-]+\z/', $from)
        || !is_callable($transport)) {
        error_log('Bidar mail address or transport unavailable');
        return false;
    }
    $headers = "From: Bidar <$from>\r\nReply-To: $from\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    $encoded = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    if (@$transport($to, $encoded, $body, $headers, '-f' . $from)) return true;
    error_log('Bidar mail transport declined message');
    return false;
}

/** A pending signup lives only in the browser's server-side session. */
function send_signup_code(array $pending): string
{
    $email = $pending['email'];
    $addressKey = 'signup-email:' . hash('sha256', $email);
    $ipKey = 'signup:' . client_ip();
    if (throttle_count($addressKey, 60)) {
        return L('انتظر دقيقة قبل طلب رمز آخر.', 'Wait one minute before requesting another code.');
    }
    if (throttle_count($addressKey, 3600) >= 5 || throttle_count($ipKey, 3600) >= 10) return t('err_toomany');
    throttle_hit($addressKey);
    throttle_hit($ipKey);
    $code = sprintf('%06d', random_int(0, 999999));
    $subject = L('رمز تأكيد بريدك في بيدار', 'Your Bidar verification code');
    $body = sprintf(L("رمز تأكيد بريدك في بيدار هو:\n\n%s\n\nأدخله في صفحة التسجيل خلال 15 دقيقة. لا تشاركه مع أحد. إذا لم تطلب التسجيل، تجاهل هذه الرسالة.",
        "Your Bidar verification code is:\n\n%s\n\nEnter it on the signup page within 15 minutes. Do not share it with anyone. If you did not sign up, ignore this email."), $code);
    if (!bidar_mail($email, $subject, $body)) {
        return L('تعذّر إرسال الرمز. تحقّق من عنوان بريدك وحاول بعد دقيقة.', 'We could not send the code. Check your email address and try again in one minute.');
    }
    $_SESSION['pending_signup'] = $pending;
    $_SESSION['signup_code'] = ['digest' => password_hash($code, PASSWORD_DEFAULT), 'expires' => now() + 900, 'tries' => 5];
    return '';
}

function h_verify_email(): void
{
    if (current_user()) redirect('/account');
    header('Cache-Control: no-store');
    $p = $_SESSION['pending_signup'] ?? null;
    if (!$p || !isset($_SESSION['signup_code'])) {
        flash('err', L('ابدأ التسجيل من جديد لطلب رمز التأكيد.', 'Start signup again to request a verification code.'));
        redirect('/signup');
    }
    // An in-flight email code from the previous signup may have an expert
    // preference. It can lead to the application, never to an approved role.
    $intent=$p['requested_level']??'member';
    $choice=isset(membership_options()[$intent])?$intent:'member';
    $challenge = $_SESSION['signup_code'];
    $err = [];
    if (is_post()) {
        csrf_check();
        if (post('act') === 'resend') {
            $error = send_signup_code($p);
            if ($error === '') {
                flash('ok', L('أرسلنا رمزاً جديداً. استخدم آخر رمز وصلك.', 'We sent a new code. Use the latest one.'));
                redirect('/signup?step=verify');
            }
            $err[] = $error;
        } elseif ($challenge['expires'] > now() && $challenge['tries'] > 0) {
            $code = ascii_digits(post('code'));
            --$_SESSION['signup_code']['tries'];
            if (preg_match('/\A[0-9]{6}\z/', $code) && password_verify($code, $challenge['digest'])) {
                unset($_SESSION['pending_signup'], $_SESSION['signup_code']);
                try {
                    $place = oman_place($p['wilayat'],$p['town'] ?? '');
                    if ($place) scene_storage();
                    garden_tx(function() use ($p,$place,$choice,&$id) {
                        $id = ins('INSERT INTO users (name,email,phone,wilayat,kind,lang,pass_hash,created_at) VALUES (?,?,?,?,?,?,?,?)',
                            [$p['name'], $p['email'], $p['phone'], $p['wilayat'], $choice, $p['lang'], $p['pass_hash'], now()]);
                        set_pref($id,'requested_level',$choice);
                        if (isset($p['terms_v1'])) set_pref($id,'terms_v1',(string)$p['terms_v1']);
                        if (!empty($p['chat_terms'])) chat_terms_choice($id,true);
                        if (!empty($p['town'])) set_pref($id,'town',$p['town']);
                        if ($place) garden_store_place($id,array_intersect_key($place,array_flip(['mode','wilayat','town','grid'])),!empty($p['weather']));
                    });
                } catch (PDOException $ex) {
                    // Another browser could have completed signup with this email first.
                    if ($ex->getCode() !== '23000' || !val('SELECT id FROM users WHERE email = ?', [$p['email']])) throw $ex;
                    flash('err', t('err_email_taken'));
                    redirect('/login');
                }
                login_user($id);
                // Resume protected destinations (including a draft chat or application)
                // in the same browser session that completed verification.
                $next = safe_next($_SESSION['next'] ?? '/');
                unset($_SESSION['next']);
                if (isset(expert_levels()[$intent])) $next='/expert/apply?level='.$intent;
                elseif (bidar_expert_host()) $next='/expert/apply';
                elseif ($next==='/' && $choice==='experienced') $next='/growers';
                flash(in_array($next,['/','/growers'],true)?'joined':'ok',t('welcome_msg'));
                redirect($next);
            }
            $err[] = L('رمز التأكيد غير صحيح. راجع آخر رسالة وصلتك.', 'Incorrect code. Check the latest email from Bidar.');
        }
    }
    $active = $challenge['expires'] > now() && $_SESSION['signup_code']['tries'] > 0;
    if (!$active) $err[] = L('لم يعد هذا الرمز صالحاً. اطلب رمزاً جديداً.', 'This code is no longer valid. Request a new code.');
    $title = L('تأكيد البريد الإلكتروني', 'Verify your email');
    ob_start(); ?>
<div class="solo stack signup">
<div class="pagehead"><h1><?= e($title) ?></h1>
<p><?= e(L('أرسلنا رمزاً من 6 أرقام إلى', 'We sent a 6-digit code to')) ?> <bdi dir="ltr"><?= e($p['email']) ?></bdi></p></div>
<?= view('signup_progress', ['verify'=>true]) ?>
<p class="muted small"><?= e(L('الحساب','Account').' · '.membership_options()[$choice]) ?></p>
<?= errs($err) ?>
<?php if ($active): ?>
<form method="post" action="<?= e(url('/signup?step=verify')) ?>" class="form"><?= csrf_field() ?>
<label><?= e(L('رمز التأكيد', 'Verification code')) ?><input name="code" class="signup-code" inputmode="numeric" autocomplete="one-time-code" dir="ltr" pattern="[0-9٠-٩۰-۹০-৯०-९]{6}" minlength="6" maxlength="6" required>
<span class="hint"><?= e(L('أدخل الرمز في هذا المتصفح خلال 15 دقيقة.', 'Enter the code in this browser within 15 minutes.')) ?></span></label>
<button type="submit" class="btn block"><?= e(L('تأكيد وإنشاء الحساب', 'Verify and create account')) ?></button>
</form>
<?php endif; ?>
<p class="small muted"><?= e(L('لم تصلك الرسالة؟ راجع البريد غير المرغوب فيه أو اطلب رمزاً جديداً بعد دقيقة.', 'No email yet? Check your spam folder or request a new code after one minute.')) ?></p>
<form method="post" action="<?= e(url('/signup?step=verify')) ?>"><?= csrf_field() ?><button class="btn ghost" name="act" value="resend" type="submit"><?= e(L('إعادة إرسال الرمز', 'Resend code')) ?></button></form>
<p class="small"><a href="<?= e(url('/signup')) ?>"><?= e(L('تغيير البريد الإلكتروني', 'Change email address')) ?></a></p>
</div>
<?php page($title, ob_get_clean(), ['noindex' => true]);
}
