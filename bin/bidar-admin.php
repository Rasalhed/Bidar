<?php
declare(strict_types=1);

// Interactive hosting console only. Never put credentials in argv, configuration or a URL.
if (PHP_SAPI!=='cli' || !stream_isatty(STDOUT)) exit(1);
// On shared hosts PHP may not manage terminal echo. Bash can prompt silently and
// supply the two password lines via a private pipe. Confirm the account on the TTY.
$pipe = ($argv[1]??'')==='--password-stdin';
if ($pipe===stream_isatty(STDIN)) exit("Invalid console input.\n");
if (!$pipe && !function_exists('exec')) {
    exit(<<<'HELP'
Use the hosting console's Bash password prompt instead.
(set +x; stty -echo || exit; trap 'stty echo' EXIT; read -rsp "Password (hidden): " a && echo && read -rsp "Repeat password (hidden): " b && echo && stty echo && printf '%s\n' "$a" "$b" | php ~/bidar_app/bin/bidar-admin.php --password-stdin)

HELP);
}
$tty = $pipe ? fopen('/dev/tty','r') : STDIN;
if (!$tty || !stream_isatty($tty)) exit("An interactive terminal is required.\n");
require is_file(__DIR__.'/../app/bootstrap.php') ? __DIR__.'/../app/bootstrap.php' : __DIR__.'/../bootstrap.php';
if (!cfg('db_driver') && !cfg('db_name') && !cfg('sqlite_path')) exit("Missing database configuration.\n");
ensure_schema();
fwrite(STDOUT,"Administrator email: ");
$email = strtolower(trim((string)fgets($tty)));
if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190) exit("Invalid email.\n");
$found = one('SELECT id,is_admin,banned FROM users WHERE email=?',[$email]);
if ($found && $found['banned']) exit("This account is suspended. Resolve the suspension first.\n");
$action = !$found ? 'Create administrator' : ($found['is_admin'] ? 'Reset administrator password' : 'Promote existing member and reset password');
fwrite(STDOUT,"$action for $email? Type YES to continue: ");
if (trim((string)fgets($tty))!=='YES') exit("Cancelled.\n");
if (!$pipe) {
    exec('stty -echo',$unused,$code);
    if ($code!==0) exit("Cannot disable echo. Cancelled.\n");
}
try {
    if (!$pipe) fwrite(STDOUT,"Password (hidden): ");
    $pwd = rtrim((string)fgets(STDIN),"\r\n");
    if (!$pipe) fwrite(STDOUT,"\nRepeat password (hidden): ");
    $again = rtrim((string)fgets(STDIN),"\r\n");
} finally {
    if (!$pipe) exec('stty echo');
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
