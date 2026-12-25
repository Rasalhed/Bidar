<?php
declare(strict_types=1);

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $b = ($d === '/' || $d === '.') ? '' : rtrim($d, '/');
    }
    return $b;
}
function url(string $path = '/'): string { return base_path() . $path; }
function asset(string $p): string { return base_path() . '/assets/' . ltrim($p, '/'); }
function redirect(string $path): never
{
    $to = str_starts_with($path, 'http') ? $path : url($path);
    // Forms sent by app.js (with upload progress) read the next address from JSON instead of following a redirect.
    if (($_SERVER['HTTP_X_BIDAR'] ?? '') === 'form') { header('Content-Type: application/json'); echo json_encode(['location' => $to]); exit; }
    header('Location: ' . $to);
    exit;
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function post(string $k, string $d = ''): string { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function qs(string $k, string $d = ''): string { $v = $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function now(): int { return time(); }
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 45); }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    // Resolve a garden removed in another session before accepting a stale form.
    if (isset($_SESSION['garden_active'],$_SESSION['uid'])) garden_current((int)$_SESSION['uid']);
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { http_response_code(413); page(t('err_title'), '<div class="card"><p>' . e(t('err_photo_big')) . '</p></div>'); exit; }
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && is_string($_POST['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) { http_response_code(400); page(t('err_title'), '<div class="card"><p>' . e(t('err_csrf')) . '</p></div>'); exit; }
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function throttle_hit(string $key): void { q('INSERT INTO throttle (k, ts) VALUES (?, ?)', [$key, now()]); }
function throttle_count(string $key, int $window): int
{
    q('DELETE FROM throttle WHERE ts < ?', [now() - 86400]);
    return (int)val('SELECT COUNT(*) FROM throttle WHERE k = ? AND ts > ?', [$key, now() - $window]);
}

function fmt_date(int $ts): string { return date('j', $ts) . ' ' . month_name((int)date('n', $ts)) . ' ' . date('Y', $ts); }
/** A due date in words: today, tomorrow, late by n days, or the date. */
function due_text(string $day): string
{
    $n = (int)round((strtotime($day) - strtotime(date('Y-m-d'))) / 86400);
    if ($n === 0) return L('اليوم', 'Today');
    if ($n === 1) return L('غداً', 'Tomorrow');
    if ($n < 0) return plural(-$n, ['متأخرة يوماً', 'متأخرة يومين', 'متأخرة %d أيام', 'متأخرة %d يوماً'], ['%d day late', '%d days late']);
    return fmt_date((int)strtotime($day));
}
function ago(int $ts): string
{
    $d = max(0, now() - $ts);
    if ($d < 3600) return plural(max(1, intdiv($d, 60)), ['قبل دقيقة', 'قبل دقيقتين', 'قبل %d دقائق', 'قبل %d دقيقة'], ['%d minute ago', '%d minutes ago']);
    if ($d < 86400) return plural(intdiv($d, 3600), ['قبل ساعة', 'قبل ساعتين', 'قبل %d ساعات', 'قبل %d ساعة'], ['%d hour ago', '%d hours ago']);
    if ($d < 86400 * 30) return plural(intdiv($d, 86400), ['قبل يوم', 'قبل يومين', 'قبل %d أيام', 'قبل %d يوماً'], ['%d day ago', '%d days ago']);
    return fmt_date($ts);
}

/** Plain text → safe HTML with paragraphs and line breaks. */
function nl2p(string $s): string
{
    $s = e($s);
    $parts = preg_split("/\R{2,}/u", trim($s));
    return implode('', array_map(fn($p) => '<p>' . nl2br($p, false) . '</p>', $parts));
}

function clip(string $s, int $n): string { return mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s; }

function normalize_phone(string $p): string
{
    $d = preg_replace('/\D+/', '', ascii_digits($p)) ?? '';
    if (str_starts_with($d, '00')) $d = substr($d, 2);
    if (strlen($d) === 8) $d = '968' . $d;
    return $d;
}
function valid_phone(string $d): bool { return (bool)preg_match('/^\d{9,15}$/', $d); }

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    return trim($s, '-');
}

function pager(int $total, int $page, int $per, string $baseUrl): string
{
    $pages = (int)ceil($total / $per);
    if ($pages <= 1) return '';
    $sep = str_contains($baseUrl, '?') ? '&' : '?';
    $h = '<nav class="pager">';
    if ($page > 1) $h .= '<a href="' . e($baseUrl . $sep . 'p=' . ($page - 1)) . '">' . e(t('prev')) . '</a>';
    $h .= '<span>' . $page . ' / ' . $pages . '</span>';
    if ($page < $pages) $h .= '<a href="' . e($baseUrl . $sep . 'p=' . ($page + 1)) . '">' . e(t('next')) . '</a>';
    return $h . '</nav>';
}
function page_no(): int { return max(1, (int)qs('p', '1')); }
