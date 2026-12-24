<?php
declare(strict_types=1);

// Interactive hosting console only. Never put credentials in argv, configuration or a URL.
if (PHP_SAPI!=='cli' || !stream_isatty(STDIN)) exit(1);
require is_file(__DIR__.'/../app/bootstrap.php') ? __DIR__.'/../app/bootstrap.php' : __DIR__.'/../bootstrap.php';
if (!cfg('db_driver') && !cfg('db_name') && !cfg('sqlite_path')) exit("Missing database configuration.\n");
ensure_schema();
fwrite(STDOUT,"Administrator email: ");
$email = strtolower(trim((string)fgets(STDIN)));
if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190) exit("Invalid email.\n");
$found = one('SELECT id,is_admin,banned FROM users WHERE email=?',[$email]);
if ($found && $found['banned']) exit("This account is suspended. Resolve the suspension first.\n");
$action = !$found ? 'Create administrator' : ($found['is_admin'] ? 'Reset administrator password' : 'Promote existing member and reset password');
fwrite(STDOUT,"$action for $email? Type YES to continue: ");
if (trim((string)fgets(STDIN))!=='YES') exit("Cancelled.\n");
if (!function_exists('exec')) exit("No terminal echo control. Cancelled.\n");
exec('stty -echo',$unused,$code);
if ($code!==0) exit("Cannot disable echo. Cancelled.\n");
try {
    fwrite(STDOUT,"Password (hidden): ");
    $pwd = rtrim((string)fgets(STDIN),"\r\n");
    fwrite(STDOUT,"\nRepeat password (hidden): ");
    $again = rtrim((string)fgets(STDIN),"\r\n");
} finally {
    exec('stty echo');
    fwrite(STDOUT,"\n");
}
if (!valid_member_password($pwd) || strlen($pwd)>72 || $pwd!==$again) exit("Passwords must match and contain at least 8 characters.\n");
$hash = password_hash($pwd,PASSWORD_DEFAULT);
unset($pwd,$again);
garden_tx(function () use ($found,$email,$hash) {
    if ($found) {
        $uid = (int)$found['id'];
        $changed = q('UPDATE users SET is_admin=1,pass_hash=? WHERE id=? AND email=? AND banned=0 AND is_admin=?',
            [$hash,$uid,$email,$found['is_admin']]);
        if (!$changed->rowCount()) throw new RuntimeException('Account changed. Start again.');
        revoke_user_sessions($uid);
    } else {
        ins("INSERT INTO users (name,email,pass_hash,is_admin,lang,created_at) VALUES (?,?,?,1,'en',?)",
            ['Bidar Admin',$email,$hash,now()]);
    }
});
if (val('SELECT 1 FROM users WHERE email=? AND is_admin=1 AND banned=0 AND pass_hash=?',[$email,$hash])) {
    echo "Active administrator verified. Sign in at https://admin.thebidar.com/\n";
}
