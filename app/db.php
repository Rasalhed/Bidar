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

/** Tables added after Release 1 (Stage 1-4 build). */
function schema_sql2(): array
{
    $my = db_driver() === 'mysql';
    $pk = $my ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $tail = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $t = [];
    $t[] = "CREATE TABLE IF NOT EXISTS settings ( k VARCHAR(60) NOT NULL PRIMARY KEY, v TEXT )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS user_prefs ( user_id INT NOT NULL, k VARCHAR(40) NOT NULL, v VARCHAR(120) NOT NULL DEFAULT '', PRIMARY KEY (user_id, k) )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS my_crops ( user_id INT NOT NULL, crop VARCHAR(30) NOT NULL, PRIMARY KEY (user_id, crop) )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS follows ( user_id INT NOT NULL, target_type VARCHAR(2) NOT NULL, target_id INT NOT NULL, PRIMARY KEY (user_id, target_type, target_id) )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS helpful ( answer_id INT NOT NULL, user_id INT NOT NULL, PRIMARY KEY (answer_id, user_id) )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS crop_sections (
      id $pk, crop VARCHAR(30) NOT NULL, section VARCHAR(20) NOT NULL, body_ar TEXT, body_en TEXT, reviewed_by INT NOT NULL DEFAULT 0, updated_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS library (
      id $pk, slug VARCHAR(80) NOT NULL UNIQUE, crop VARCHAR(30) NOT NULL DEFAULT '', kind VARCHAR(10) NOT NULL DEFAULT 'pest',
      name_ar VARCHAR(160) NOT NULL DEFAULT '', name_en VARCHAR(160) NOT NULL DEFAULT '',
      symptoms_ar TEXT, symptoms_en TEXT, causes_ar TEXT, causes_en TEXT, prevention_ar TEXT, prevention_en TEXT, treatment_ar TEXT, treatment_en TEXT,
      reviewed_by INT NOT NULL DEFAULT 0, published INT NOT NULL DEFAULT 1, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS groups_ (
      id $pk, slug VARCHAR(60) NOT NULL UNIQUE, name_ar VARCHAR(120) NOT NULL DEFAULT '', name_en VARCHAR(120) NOT NULL DEFAULT '',
      crop VARCHAR(30) NOT NULL DEFAULT '', wilayat VARCHAR(30) NOT NULL DEFAULT '', admin_id INT NOT NULL DEFAULT 0,
      status VARCHAR(10) NOT NULL DEFAULT 'active', about_ar TEXT, about_en TEXT, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS group_members ( group_id INT NOT NULL, user_id INT NOT NULL, role VARCHAR(10) NOT NULL DEFAULT 'member', created_at INT NOT NULL, PRIMARY KEY (group_id, user_id) )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS diagnoses (
      id $pk, user_id INT NOT NULL, crop VARCHAR(30) NOT NULL DEFAULT '', note TEXT, wilayat VARCHAR(30) NOT NULL DEFAULT '',
      result TEXT, library_slug VARCHAR(80) NOT NULL DEFAULT '', confidence VARCHAR(10) NOT NULL DEFAULT '', second_guess VARCHAR(160) NOT NULL DEFAULT '',
      status VARCHAR(10) NOT NULL DEFAULT 'new', confirmed_by INT NOT NULL DEFAULT 0, confirm_note TEXT, followup_at INT NOT NULL DEFAULT 0, share_token VARCHAR(40) NOT NULL DEFAULT '', helped INT NOT NULL DEFAULT 0, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS ai_log ( id $pk, user_id INT NOT NULL, kind VARCHAR(12) NOT NULL, ts INT NOT NULL )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS care_trees (
      id $pk, user_id INT NOT NULL, crop VARCHAR(30) NOT NULL, qty INT NOT NULL DEFAULT 1, age VARCHAR(12) NOT NULL DEFAULT '',
      irrigation VARCHAR(12) NOT NULL DEFAULT '', water VARCHAR(12) NOT NULL DEFAULT '', wilayat VARCHAR(30) NOT NULL DEFAULT '', created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS notifications (
      id $pk, user_id INT NOT NULL, type VARCHAR(12) NOT NULL, title VARCHAR(200) NOT NULL, body TEXT, link VARCHAR(200) NOT NULL DEFAULT '',
      read_at INT NOT NULL DEFAULT 0, digested INT NOT NULL DEFAULT 0, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS alerts (
      id $pk, kind VARCHAR(10) NOT NULL DEFAULT 'ministry', wilayat VARCHAR(30) NOT NULL DEFAULT '', title_ar VARCHAR(200) NOT NULL DEFAULT '', title_en VARCHAR(200) NOT NULL DEFAULT '',
      body_ar TEXT, body_en TEXT, starts_at INT NOT NULL DEFAULT 0, ends_at INT NOT NULL DEFAULT 0, author_id INT NOT NULL DEFAULT 0, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS orders (
      id $pk, listing_id INT NOT NULL, buyer_id INT NOT NULL, seller_id INT NOT NULL, qty VARCHAR(40) NOT NULL DEFAULT '', note VARCHAR(300) NOT NULL DEFAULT '',
      status VARCHAR(12) NOT NULL DEFAULT 'requested', seller_ok INT NOT NULL DEFAULT 0, buyer_ok INT NOT NULL DEFAULT 0, created_at INT NOT NULL, updated_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS expert_services ( id $pk, user_id INT NOT NULL, title VARCHAR(120) NOT NULL, price_guide VARCHAR(60) NOT NULL DEFAULT '' )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS quotes (
      id $pk, expert_id INT NOT NULL, user_id INT NOT NULL, job TEXT NOT NULL, wilayat VARCHAR(30) NOT NULL DEFAULT '', status VARCHAR(10) NOT NULL DEFAULT 'open',
      price_text VARCHAR(80) NOT NULL DEFAULT '', date_text VARCHAR(80) NOT NULL DEFAULT '', expert_done INT NOT NULL DEFAULT 0, client_done INT NOT NULL DEFAULT 0, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS reviews ( id $pk, quote_id INT NOT NULL UNIQUE, user_id INT NOT NULL, expert_id INT NOT NULL, rating INT NOT NULL, body VARCHAR(500) NOT NULL DEFAULT '', created_at INT NOT NULL )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS verif_requests (
      id $pk, user_id INT NOT NULL, kind VARCHAR(10) NOT NULL, level VARCHAR(10) NOT NULL DEFAULT '', note TEXT, doc_path VARCHAR(190) NOT NULL DEFAULT '',
      status VARCHAR(10) NOT NULL DEFAULT 'open', decided_by INT NOT NULL DEFAULT 0, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS events (
      id $pk, title_ar VARCHAR(200) NOT NULL DEFAULT '', title_en VARCHAR(200) NOT NULL DEFAULT '', body_ar TEXT, body_en TEXT, starts_at INT NOT NULL,
      place VARCHAR(160) NOT NULL DEFAULT '', group_id INT NOT NULL DEFAULT 0, link VARCHAR(255) NOT NULL DEFAULT '', created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS messages (
      id $pk, listing_id INT NOT NULL, from_id INT NOT NULL, to_id INT NOT NULL, body VARCHAR(1000) NOT NULL, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS points ( id $pk, user_id INT NOT NULL, delta INT NOT NULL, reason VARCHAR(120) NOT NULL DEFAULT '', created_at INT NOT NULL )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS taps ( id $pk, listing_id INT NOT NULL, user_id INT NOT NULL, kind VARCHAR(8) NOT NULL, created_at INT NOT NULL )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_profiles (
      user_id INT NOT NULL PRIMARY KEY, name VARCHAR(120) NOT NULL, location VARCHAR(160) NOT NULL DEFAULT '',
      elevation VARCHAR(40) NOT NULL DEFAULT '', water_source VARCHAR(120) NOT NULL DEFAULT '',
      soil TEXT, irrigation TEXT, visit_schedule VARCHAR(120) NOT NULL DEFAULT '',
      updated_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_plants (
      id $pk, user_id INT NOT NULL, plant_ref VARCHAR(60) NOT NULL, name_en VARCHAR(120) NOT NULL,
      name_ar VARCHAR(120) NOT NULL DEFAULT '', name_bn VARCHAR(120) NOT NULL DEFAULT '',
      crop VARCHAR(30) NOT NULL DEFAULT '', age VARCHAR(40) NOT NULL DEFAULT '',
      qty INT NOT NULL DEFAULT 1, irrigation_group VARCHAR(120) NOT NULL DEFAULT '', notes TEXT,
      created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_tasks (
      id $pk, user_id INT NOT NULL, category VARCHAR(20) NOT NULL, plant_ref VARCHAR(180) NOT NULL DEFAULT '',
      due_date VARCHAR(10) NOT NULL, template_key VARCHAR(40) NOT NULL DEFAULT '', title VARCHAR(160) NOT NULL, title_ar VARCHAR(160) NOT NULL DEFAULT '', title_bn VARCHAR(160) NOT NULL DEFAULT '', notes TEXT,
      completed_at INT NOT NULL DEFAULT 0, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_observations (
      id $pk, user_id INT NOT NULL, observed_date VARCHAR(10) NOT NULL,
      rain VARCHAR(12) NOT NULL, moisture VARCHAR(12) NOT NULL, notes TEXT, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_plans (
      id $pk, user_id INT NOT NULL, plant_id INT NOT NULL, first_day VARCHAR(10) NOT NULL,
      source VARCHAR(24) NOT NULL, evidence TEXT NOT NULL, items TEXT NOT NULL,
      created_at INT NOT NULL, approved_at INT NOT NULL DEFAULT 0
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_sites (
      user_id INT PRIMARY KEY, grid_key VARCHAR(40) NOT NULL, enabled_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_forecasts (
      grid_key VARCHAR(40) PRIMARY KEY, issued_at INT NOT NULL, fetched_at INT NOT NULL, hours TEXT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_shifts (
      id $pk, user_id INT NOT NULL, task_id INT NOT NULL, old_day VARCHAR(10) NOT NULL,
      new_day VARCHAR(10) NOT NULL, rain_mm DOUBLE NOT NULL, issued_at INT NOT NULL, approved_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_lab (
      id $pk, user_id INT NOT NULL, measured VARCHAR(10) NOT NULL, source VARCHAR(160) NOT NULL,
      readings TEXT NOT NULL, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_calcs (
      id $pk, user_id INT NOT NULL, lab_id INT NOT NULL, nutrient VARCHAR(6) NOT NULL,
      target_g DOUBLE NOT NULL, pct DOUBLE NOT NULL, product_g DOUBLE NOT NULL, product VARCHAR(120) NOT NULL,
      ceiling_g DOUBLE NOT NULL, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_zones (
      id $pk, user_id INT NOT NULL, name VARCHAR(80) NOT NULL, settings TEXT NOT NULL,
      secret_hash VARCHAR(64) UNIQUE, created_at INT NOT NULL, UNIQUE(user_id,name)
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_map (
      plant_id INT PRIMARY KEY, user_id INT NOT NULL, x INT NOT NULL, y INT NOT NULL, zone_id INT NOT NULL,
      UNIQUE(user_id,x,y)
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_samples (
      id $pk, user_id INT NOT NULL, zone_id INT NOT NULL, measured_at INT NOT NULL,
      vwc DOUBLE NOT NULL, rain_mm DOUBLE NOT NULL, standing INT NOT NULL, origin VARCHAR(10) NOT NULL,
      UNIQUE(zone_id,measured_at)
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_runs (
      id $pk, user_id INT NOT NULL, zone_id INT NOT NULL, sample_id INT NOT NULL UNIQUE,
      start_at INT NOT NULL, seconds INT NOT NULL, litres DOUBLE NOT NULL, status VARCHAR(16) NOT NULL,
      created_at INT NOT NULL, updated_at INT NOT NULL
    )$tail";
    $long = $my ? 'MEDIUMTEXT' : 'TEXT';
    $t[] = "CREATE TABLE IF NOT EXISTS garden_imports (
      id $pk, user_id INT NOT NULL, origin VARCHAR(20) NOT NULL, digest VARCHAR(64) NOT NULL,
      source_label VARCHAR(160) NOT NULL, preview $long NOT NULL, state VARCHAR(12) NOT NULL,
      created_at INT NOT NULL, decided_at INT NOT NULL DEFAULT 0
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_records (
      id $pk, user_id INT NOT NULL, kind VARCHAR(24) NOT NULL, ref VARCHAR(60) NOT NULL,
      plant_id INT NULL, payload TEXT NOT NULL, revision INT NOT NULL, updated_at INT NOT NULL,
      UNIQUE(user_id,kind,ref), UNIQUE(user_id,plant_id)
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_revisions (
      id $pk, user_id INT NOT NULL, import_id INT NOT NULL, kind VARCHAR(24) NOT NULL, ref VARCHAR(60) NOT NULL,
      prior_data TEXT NOT NULL, accepted_data TEXT NOT NULL, approved_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_log (
      id $pk, user_id INT NOT NULL, plant_id INT NOT NULL, kind VARCHAR(12) NOT NULL, day VARCHAR(10) NOT NULL, note TEXT, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_care (
      user_id INT NOT NULL, crop VARCHAR(30) NOT NULL, ym VARCHAR(6) NOT NULL, task_key VARCHAR(12) NOT NULL,
      state VARCHAR(6) NOT NULL, until_day VARCHAR(10) NOT NULL DEFAULT '', updated_at INT NOT NULL, PRIMARY KEY (user_id, crop, ym, task_key)
    )$tail";
    $idx = [
        'CREATE INDEX idx_import_owner ON garden_imports (user_id,state,id)',
        'CREATE INDEX idx_revision_owner ON garden_revisions (user_id,id)',
        'CREATE INDEX idx_glog_owner ON garden_log (user_id, plant_id)',
        'CREATE INDEX idx_gplan_owner ON garden_plans (user_id, id)',
        'CREATE INDEX idx_grun_owner ON garden_runs (user_id, zone_id, start_at)',
        'CREATE INDEX idx_glab_owner ON garden_lab (user_id, measured)',
        'CREATE INDEX idx_gplant_owner ON garden_plants (user_id, id)',
        'CREATE INDEX idx_gtask_owner ON garden_tasks (user_id, due_date)',
        'CREATE INDEX idx_gobs_owner ON garden_observations (user_id, observed_date)',
        'CREATE INDEX idx_notif_u ON notifications (user_id, read_at)',
        'CREATE INDEX idx_diag_u ON diagnoses (user_id, created_at)',
        'CREATE INDEX idx_cs_crop ON crop_sections (crop, section)',
        'CREATE INDEX idx_lib_crop ON library (crop)',
        'CREATE INDEX idx_ord_l ON orders (listing_id)',
        'CREATE INDEX idx_ailog ON ai_log (user_id, kind, ts)',
        'CREATE INDEX idx_alert_w ON alerts (wilayat, ends_at)',
    ];
    return ['tables' => $t, 'indexes' => $idx];
}

function add_column(string $table, string $col, string $def): void
{
    try { db()->exec("ALTER TABLE $table ADD COLUMN $col $def"); } catch (Throwable $e) { /* already there */ }
}

/** Columns added to Release 1 tables. */
function migrate_columns(): void
{
    add_column('users', 'phone_ok', 'INT NOT NULL DEFAULT 0');
    add_column('users', 'student', 'INT NOT NULL DEFAULT 0');
    add_column('users', 'grower_ok', 'INT NOT NULL DEFAULT 0');
    add_column('users', 'ministry', 'INT NOT NULL DEFAULT 0');
    add_column('users', 'champion', 'INT NOT NULL DEFAULT 0');
    add_column('questions', 'group_id', 'INT NOT NULL DEFAULT 0');
    add_column('questions', 'tag', "VARCHAR(20) NOT NULL DEFAULT ''");
    add_column('questions', 'route', "VARCHAR(10) NOT NULL DEFAULT ''");
    add_column('questions', 'ai_text', 'TEXT');
    add_column('questions', 'ai_status', "VARCHAR(10) NOT NULL DEFAULT ''");
    add_column('questions', 'best_answer', 'INT NOT NULL DEFAULT 0');
    add_column('answers', 'is_ai', 'INT NOT NULL DEFAULT 0');
    add_column('answers', 'helpful_n', 'INT NOT NULL DEFAULT 0');
    add_column('answers', 'audio', "VARCHAR(190) NOT NULL DEFAULT ''");
    add_column('listings', 'sold_at', 'INT NOT NULL DEFAULT 0');
    // Version 6: one plant record. garden_plants is the only plant list; care_trees and my_crops are kept as history.
    add_column('garden_plants', 'age_band', "VARCHAR(12) NOT NULL DEFAULT ''");
    add_column('garden_plants', 'irrigation', "VARCHAR(12) NOT NULL DEFAULT ''");
    add_column('garden_plants', 'water', "VARCHAR(12) NOT NULL DEFAULT ''");
    add_column('garden_plants', 'place', "VARCHAR(120) NOT NULL DEFAULT ''");
    add_column('care_trees', 'plant_id', 'INT NOT NULL DEFAULT 0');
    add_column('diagnoses', 'plant_id', 'INT NOT NULL DEFAULT 0');
    add_column('questions', 'plant_id', 'INT NOT NULL DEFAULT 0');
    add_column('questions', 'plant_note', 'TEXT');
}

const SCHEMA_VERSION = 7; // Reviewable garden dataset imports and revisions

function install_schema(): void
{
    foreach ([schema_sql(), schema_sql2()] as $s) {
        foreach ($s['tables'] as $sql) db()->exec($sql);
        foreach ($s['indexes'] as $sql) {
            try { db()->exec($sql); } catch (Throwable $e) { /* index exists */ }
        }
    }
    migrate_columns();
    join_plant_lists();
    seed_content();
    set_setting('schema_v', (string)SCHEMA_VERSION);
}

function setting(string $k, string $d = ''): string
{
    static $c = [];
    if (!array_key_exists($k, $c)) { try { $v = val('SELECT v FROM settings WHERE k = ?', [$k]); } catch (Throwable $e) { $v = null; } $c[$k] = $v === null ? $d : (string)$v; }
    return $c[$k];
}
function set_setting(string $k, string $v): void
{
    q('DELETE FROM settings WHERE k = ?', [$k]);
    q('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
}
/** Feature switch: on when the admin setting (or the config file) says so. */
function feature(string $k): bool { return setting('f_' . $k, (string)cfg('f_' . $k, '0')) === '1'; }

/** Apply schema updates automatically after a deploy: cheap version check on every request. */
function ensure_schema(): void
{
    if ((int)setting('schema_v', '0') < SCHEMA_VERSION) install_schema();
}
