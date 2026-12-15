<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = one('SELECT * FROM users WHERE id = ? AND banned = 0', [(int)$_SESSION['uid']]);
            if (!$u) unset($_SESSION['uid']);
        }
    }
    return $u;
}
function login_user(int $id): void { session_regenerate_id(true); $_SESSION['uid'] = $id; }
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
    if ($u['expert_level'] !== '') return ' <span class="badge ok">' . e(expert_level_name($u['expert_level'])) . '</span>';
    if (!empty($u['seller_verified'])) return ' <span class="badge sand">' . e(t('verified_seller')) . '</span>';
    return '';
}
