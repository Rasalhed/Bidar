<?php
declare(strict_types=1);

function db_driver(): string { return cfg('db_driver', 'sqlite') === 'mysql' ? 'mysql' : 'sqlite'; }

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    if (db_driver() === 'mysql') {
        $dsn = 'mysql:host=' . cfg('db_host', 'localhost') . ';dbname=' . cfg('db_name') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, (string)cfg('db_user'), (string)cfg('db_pass'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec("SET time_zone = '+04:00'");
    } else {
        $path = cfg('sqlite_path', ROOT_DIR . '/data/bidar.sqlite');
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA journal_mode=WAL');
    }
    return $pdo;
}

function q(string $sql, array $args = []): PDOStatement { $st = db()->prepare($sql); $st->execute($args); return $st; }
function one(string $sql, array $args = []): ?array { $r = q($sql, $args)->fetch(); return $r ?: null; }
function all(string $sql, array $args = []): array { return q($sql, $args)->fetchAll(); }
function val(string $sql, array $args = []) { $r = q($sql, $args)->fetch(PDO::FETCH_NUM); return $r ? $r[0] : null; }
function ins(string $sql, array $args = []): int { q($sql, $args); return (int)db()->lastInsertId(); }

/** Portable schema (MySQL and SQLite). Times are unix integers. */
function schema_sql(): array
{
    $my = db_driver() === 'mysql';
    $pk = $my ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $tail = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $t = [];
    $t[] = "CREATE TABLE IF NOT EXISTS users (
      id $pk, name VARCHAR(80) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, phone VARCHAR(20) NOT NULL DEFAULT '',
      wilayat VARCHAR(30) NOT NULL DEFAULT '', kind VARCHAR(12) NOT NULL DEFAULT 'hobbyist', lang VARCHAR(2) NOT NULL DEFAULT 'ar',
      pass_hash VARCHAR(255) NOT NULL, is_admin INT NOT NULL DEFAULT 0, banned INT NOT NULL DEFAULT 0,
      expert_level VARCHAR(10) NOT NULL DEFAULT '', expert_title VARCHAR(120) NOT NULL DEFAULT '', expert_specialties VARCHAR(255) NOT NULL DEFAULT '',
      expert_bio TEXT, seller_verified INT NOT NULL DEFAULT 0, shop_name VARCHAR(120) NOT NULL DEFAULT '',
      notify INT NOT NULL DEFAULT 1, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS questions (
      id $pk, user_id INT NOT NULL, crop VARCHAR(30) NOT NULL DEFAULT '', title VARCHAR(160) NOT NULL, body TEXT NOT NULL,
      wilayat VARCHAR(30) NOT NULL DEFAULT '', status VARCHAR(10) NOT NULL DEFAULT 'visible', answers_count INT NOT NULL DEFAULT 0,
      created_at INT NOT NULL, last_activity INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS answers (
      id $pk, question_id INT NOT NULL, user_id INT NOT NULL, body TEXT NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'visible', created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS listings (
      id $pk, user_id INT NOT NULL, category VARCHAR(10) NOT NULL, title VARCHAR(160) NOT NULL, price DECIMAL(10,3) NULL, unit VARCHAR(10) NOT NULL DEFAULT '',
      wilayat VARCHAR(30) NOT NULL DEFAULT '', description TEXT NOT NULL, pickup VARCHAR(40) NOT NULL DEFAULT '', ministry_reg VARCHAR(60) NOT NULL DEFAULT '',
      status VARCHAR(10) NOT NULL DEFAULT 'active', created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS photos (
      id $pk, owner_type VARCHAR(2) NOT NULL, owner_id INT NOT NULL, path VARCHAR(190) NOT NULL, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS guides (
      id $pk, slug VARCHAR(80) NOT NULL UNIQUE, topic VARCHAR(20) NOT NULL, title_ar VARCHAR(200) NOT NULL DEFAULT '', title_en VARCHAR(200) NOT NULL DEFAULT '',
      body_ar TEXT, body_en TEXT, author_id INT NOT NULL DEFAULT 0, published INT NOT NULL DEFAULT 0, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS reports (
      id $pk, user_id INT NOT NULL, target_type VARCHAR(2) NOT NULL, target_id INT NOT NULL, reason VARCHAR(255) NOT NULL DEFAULT '', resolved INT NOT NULL DEFAULT 0, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS throttle ( k VARCHAR(120) NOT NULL, ts INT NOT NULL )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS resets ( token_hash VARCHAR(64) NOT NULL, user_id INT NOT NULL, expires INT NOT NULL )$tail";
    $idx = [
        'CREATE INDEX idx_q_act ON questions (status, last_activity)',
        'CREATE INDEX idx_a_q ON answers (question_id)',
        'CREATE INDEX idx_l_cat ON listings (status, category, created_at)',
        'CREATE INDEX idx_p_owner ON photos (owner_type, owner_id)',
        'CREATE INDEX idx_t_k ON throttle (k, ts)',
    ];
    return ['tables' => $t, 'indexes' => $idx];
}

function install_schema(): void
{
    $s = schema_sql();
    foreach ($s['tables'] as $sql) db()->exec($sql);
    foreach ($s['indexes'] as $sql) {
        try { db()->exec($sql); } catch (Throwable $e) { /* index exists */ }
    }
}
