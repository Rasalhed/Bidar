<?php
declare(strict_types=1);

// Sessions created before the first revocation have an empty version. Rotating the
// version keeps those sessions invalid even if a suspended account is restored.
function session_user(int $id, string $version): ?array
{
    return one("SELECT u.* FROM users u LEFT JOIN user_prefs p ON p.user_id=u.id AND p.k='auth_version'
        WHERE u.id=? AND u.banned=0 AND COALESCE(p.v,'')=?", [$id,$version]);
}

function revoke_user_sessions(int $uid): void
{
    $version = bin2hex(random_bytes(24));
    // Replace in one statement so an account never regains its initial version.
    q("REPLACE INTO user_prefs (user_id,k,v) VALUES (?,'auth_version',?)",[$uid,$version]);
    q('DELETE FROM resets WHERE user_id=?',[$uid]);
}

function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = session_user((int)$_SESSION['uid'], $_SESSION['auth_version'] ?? '');
            if (!$u) logout_user();
        }
    }
    return $u;
}
function login_user(int $id, ?string $version = null): void
{
    session_regenerate_id(true);
    if (isset($_SESSION['uid']) && (int)$_SESSION['uid']!==$id) {
        unset($_SESSION['garden_active'],$_SESSION['garden_photos'],$_SESSION['photo_drafts'],
            $_SESSION['garden_delete'],$_SESSION['farm_preview'],$_SESSION['csrf']);
    }
    $_SESSION['uid'] = $id;
    // Password sign-ins use the version read with the hash. A concurrent reset
    // must not give that prior credential a valid session on the next request.
    $_SESSION['auth_version'] = $version ?? pref($id, 'auth_version');
}
function logout_user(): void { $_SESSION = []; session_regenerate_id(true); }

function require_login(): array
{
    $u = current_user();
    if (!$u) { $_SESSION['next'] = $_SERVER['REQUEST_URI'] ?? '/'; flash('info', t('login_needed')); redirect('/login'); }
    return $u;
}
function require_admin(): array
{
    $u = require_login();
    if (!$u['is_admin']) { http_response_code(403); page(t('err_title'), '<div class="card"><p>' . e(t('err_403')) . '</p></div>'); exit; }
    return $u;
}
function is_expert(?array $u): bool { return $u && $u['expert_level'] !== ''; }

function user_badge(array $u): string
{
    if ($u['expert_level'] === 'certified') return ' ' . expert_booking_badge($u);
    if ($u['expert_level'] === 'field') return ' <span class="badge">' . e(L('خبير','Expert')) . '</span>';
    if (!empty($u['seller_verified'])) return ' <span class="badge sand">' . e(t('verified_seller')) . '</span>';
    return '';
}
