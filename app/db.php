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
      wilayat VARCHAR(30) NOT NULL DEFAULT '', kind VARCHAR(12) NOT NULL DEFAULT 'member', lang VARCHAR(2) NOT NULL DEFAULT 'ar',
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
    $t[] = "CREATE TABLE IF NOT EXISTS listing_wilayats (
      listing_id INT NOT NULL, wilayat VARCHAR(30) NOT NULL, PRIMARY KEY (listing_id, wilayat)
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
    $t[] = "CREATE TABLE IF NOT EXISTS post_translations (
      digest CHAR(64) NOT NULL PRIMARY KEY, kind VARCHAR(10) NOT NULL, record_id INT NOT NULL,
      translated TEXT NULL, lease VARCHAR(24) NOT NULL, lease_until INT NOT NULL, updated_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS settings ( k VARCHAR(60) NOT NULL PRIMARY KEY, v TEXT )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS user_prefs ( user_id INT NOT NULL, k VARCHAR(40) NOT NULL, v VARCHAR(120) NOT NULL DEFAULT '', PRIMARY KEY (user_id, k) )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS my_crops ( user_id INT NOT NULL, crop VARCHAR(30) NOT NULL, PRIMARY KEY (user_id, crop) )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS follows ( user_id INT NOT NULL, target_type VARCHAR(2) NOT NULL, target_id INT NOT NULL, PRIMARY KEY (user_id, target_type, target_id) )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS helpful ( answer_id INT NOT NULL, user_id INT NOT NULL, PRIMARY KEY (answer_id, user_id) )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS knowledge_reviews (
      entry_type VARCHAR(12) NOT NULL, ref VARCHAR(80) NOT NULL, revision INT NOT NULL,
      reviewer VARCHAR(140) NOT NULL, recorded_by INT NOT NULL, reviewed_at INT NOT NULL,
      PRIMARY KEY (entry_type,ref,revision)
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS knowledge_items (
      entry_type VARCHAR(12) NOT NULL, ref VARCHAR(80) NOT NULL, crop VARCHAR(30) NOT NULL DEFAULT '',
      title_ar VARCHAR(160) NOT NULL DEFAULT '', title_en VARCHAR(160) NOT NULL DEFAULT '',
      body_ar TEXT, body_en TEXT, source_url TEXT, state VARCHAR(12) NOT NULL,
      ai_ok INT NOT NULL DEFAULT 0, editor_id INT NOT NULL DEFAULT 0, updated_at INT NOT NULL,
      revision INT NOT NULL DEFAULT 1, PRIMARY KEY (entry_type, ref)
    )$tail";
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
    $t[] = "CREATE TABLE IF NOT EXISTS expert_lessons (
      id $pk, quote_id INT NOT NULL UNIQUE, revision VARCHAR(32) NOT NULL, crop VARCHAR(30) NOT NULL,
      question VARCHAR(200) NOT NULL, answer TEXT NOT NULL, status VARCHAR(12) NOT NULL DEFAULT 'pending', updated_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS reviews ( id $pk, quote_id INT NOT NULL UNIQUE, user_id INT NOT NULL, expert_id INT NOT NULL, rating INT NOT NULL, body VARCHAR(500) NOT NULL DEFAULT '', created_at INT NOT NULL )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS verif_requests (
      id $pk, user_id INT NOT NULL, kind VARCHAR(10) NOT NULL, level VARCHAR(10) NOT NULL DEFAULT '', note TEXT, doc_path VARCHAR(190) NOT NULL DEFAULT '',
      status VARCHAR(10) NOT NULL DEFAULT 'open', decided_by INT NOT NULL DEFAULT 0, created_at INT NOT NULL
    )$tail";
    // Certificates must never have public upload URLs. Fetch bytes only when
    // a signed-in admin opens a pending application, never in a queue query.
    $binary = $my ? 'MEDIUMBLOB' : 'BLOB';
    $t[] = "CREATE TABLE IF NOT EXISTS seller_documents (
      request_id INT NOT NULL, purpose VARCHAR(12) NOT NULL, extension VARCHAR(4) NOT NULL,
      contents $binary NOT NULL, PRIMARY KEY(request_id,purpose)
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS events (
      id $pk, title_ar VARCHAR(200) NOT NULL DEFAULT '', title_en VARCHAR(200) NOT NULL DEFAULT '', body_ar TEXT, body_en TEXT, starts_at INT NOT NULL,
      place VARCHAR(160) NOT NULL DEFAULT '', group_id INT NOT NULL DEFAULT 0, link VARCHAR(255) NOT NULL DEFAULT '', created_at INT NOT NULL
    )$tail";
    // Private applications never enter the public events table before approval.
    $t[] = "CREATE TABLE IF NOT EXISTS event_submissions (
      id $pk, user_id INT NOT NULL, title VARCHAR(200) NOT NULL, body TEXT NOT NULL,
      place VARCHAR(160) NOT NULL, organiser VARCHAR(120) NOT NULL, website TEXT NOT NULL, registration_url TEXT NOT NULL,
      starts_at BIGINT NOT NULL, ends_at BIGINT NOT NULL, has_time INT NOT NULL,
      status VARCHAR(12) NOT NULL DEFAULT 'pending', event_id INT DEFAULT NULL UNIQUE,
      created_at INT NOT NULL, decided_by INT NOT NULL DEFAULT 0, decided_at INT NOT NULL DEFAULT 0
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS event_details (
      event_id INT PRIMARY KEY, organiser VARCHAR(120) NOT NULL DEFAULT '', website TEXT, registration_url TEXT,
      ends_at BIGINT NOT NULL, has_time INT NOT NULL DEFAULT 0, featured INT NOT NULL DEFAULT 0
    )$tail";
    // Retain the edition key after a calendar entry is removed so a later
    // batch cannot republish a listing the administrator took down.
    $t[] = "CREATE TABLE IF NOT EXISTS event_editions (
      edition VARCHAR(80) PRIMARY KEY, event_id INT UNIQUE, country CHAR(2) NOT NULL,
      art VARCHAR(24) NOT NULL, place_ar VARCHAR(160) NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS event_registrations (
      event_id INT NOT NULL, user_id INT NOT NULL, created_at INT NOT NULL, PRIMARY KEY(event_id,user_id)
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS messages (
      id $pk, listing_id INT NOT NULL, from_id INT NOT NULL, to_id INT NOT NULL, body VARCHAR(1000) NOT NULL, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS points ( id $pk, user_id INT NOT NULL, delta INT NOT NULL, reason VARCHAR(120) NOT NULL DEFAULT '', created_at INT NOT NULL )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS taps ( id $pk, listing_id INT NOT NULL, user_id INT NOT NULL, kind VARCHAR(8) NOT NULL, created_at INT NOT NULL )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_spaces (
      id $pk, owner_id INT NOT NULL, created_at INT NOT NULL, UNIQUE(owner_id,id)
    )$tail";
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
    $t[] = "CREATE TABLE IF NOT EXISTS garden_varieties (
      plant_id INT NOT NULL PRIMARY KEY, user_id INT NOT NULL, variety VARCHAR(50) NOT NULL, updated_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_harvests (
      id $pk, user_id INT NOT NULL, season_year INT NOT NULL, season VARCHAR(16) NOT NULL,
      crop VARCHAR(80) NOT NULL, crop_name VARCHAR(120) NOT NULL, plant_id INT NOT NULL DEFAULT 0,
      plant_ref VARCHAR(60) NOT NULL DEFAULT '', grams BIGINT NOT NULL, updated_at INT NOT NULL,
      UNIQUE(user_id,season_year,season,crop,plant_id)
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
    $t[] = "CREATE TABLE IF NOT EXISTS garden_log (
      id $pk, user_id INT NOT NULL, plant_id INT NOT NULL, kind VARCHAR(12) NOT NULL, day VARCHAR(10) NOT NULL, note TEXT, created_at INT NOT NULL
    )$tail";
    $t[] = "CREATE TABLE IF NOT EXISTS garden_care (
      user_id INT NOT NULL, crop VARCHAR(30) NOT NULL, ym VARCHAR(6) NOT NULL, task_key VARCHAR(12) NOT NULL,
      state VARCHAR(6) NOT NULL, until_day VARCHAR(10) NOT NULL DEFAULT '', updated_at INT NOT NULL, PRIMARY KEY (user_id, crop, ym, task_key)
    )$tail";
    $idx = [
        'CREATE INDEX idx_glog_owner ON garden_log (user_id, plant_id)',
        'CREATE INDEX idx_gplan_owner ON garden_plans (user_id, id)',
        'CREATE INDEX idx_grun_owner ON garden_runs (user_id, zone_id, start_at)',
        'CREATE INDEX idx_glab_owner ON garden_lab (user_id, measured)',
        'CREATE INDEX idx_gplant_owner ON garden_plants (user_id, id)',
        'CREATE INDEX idx_gtask_owner ON garden_tasks (user_id, due_date)',
        'CREATE INDEX idx_gobs_owner ON garden_observations (user_id, observed_date)',
        'CREATE INDEX idx_post_record ON post_translations (kind,record_id)',
        'CREATE INDEX idx_post_age ON post_translations (updated_at)',
        'CREATE INDEX idx_notif_u ON notifications (user_id, read_at)',
        'CREATE INDEX idx_diag_u ON diagnoses (user_id, created_at)',
        'CREATE INDEX idx_cs_crop ON crop_sections (crop, section)',
        'CREATE INDEX idx_lib_crop ON library (crop)',
        'CREATE INDEX idx_ord_l ON orders (listing_id)',
        'CREATE INDEX idx_ailog ON ai_log (user_id, kind, ts)',
        'CREATE INDEX idx_report_target ON reports (target_type,target_id,resolved)',
        'CREATE INDEX idx_lessons_shared ON expert_lessons (status,updated_at,id)',
        'CREATE INDEX idx_event_start ON events (starts_at)',
        'CREATE INDEX idx_event_queue ON event_submissions (status,created_at)',
        'CREATE INDEX idx_event_applicant ON event_submissions (user_id,id)',
        'CREATE INDEX idx_event_participant ON event_registrations (user_id,event_id)',
        'CREATE INDEX idx_alert_w ON alerts (wilayat, ends_at)',
    ];
    return ['tables' => $t, 'indexes' => $idx];
}

function add_column(string $table, string $col, string $def): void
{
    // A pre-provisioned installation may deliberately have no ALTER grant.
    try {
        if (column_exists($table, $col)) return;
        db()->exec("ALTER TABLE $table ADD COLUMN $col $def");
    } catch (PDOException $e) {
        $code = (int)($e->errorInfo[1] ?? 0);
        $duplicate = db_driver() === 'mysql' ? $code === 1060
            : ($code === 1 && strcasecmp($e->errorInfo[2] ?? '', "duplicate column name: $col") === 0);
        if ($duplicate && column_exists($table, $col)) return;
        // The raw driver message can contain account or row details.
        $message = "Cannot add $table.$col (SQLSTATE {$e->getCode()}, driver $code)";
        error_log("Bidar migration: $message");
        throw new RuntimeException($message, 0, $e);
    }
}

function column_exists(string $table, string $col): bool
{
    if (db_driver() === 'mysql') {
        return (bool)val('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', [$table, $col]);
    }
    return in_array($col, array_column(all("PRAGMA table_info($table)"), 'name'), true);
}

/** Columns added to Release 1 tables. */
function migrate_legacy_columns(): void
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
}

/** Additions to existing tables. A database administrator can stage these before release. */
function schema6_columns(): array
{
    return [
        'garden_plants' => [
            'age_band' => "VARCHAR(12) NOT NULL DEFAULT ''",
            'irrigation' => "VARCHAR(12) NOT NULL DEFAULT ''",
            'water' => "VARCHAR(12) NOT NULL DEFAULT ''",
            'place' => "VARCHAR(120) NOT NULL DEFAULT ''",
        ],
        'care_trees' => ['plant_id' => 'INT NOT NULL DEFAULT 0'],
        'diagnoses' => ['plant_id' => 'INT NOT NULL DEFAULT 0'],
        'questions' => ['plant_id' => 'INT NOT NULL DEFAULT 0', 'plant_note' => 'TEXT'],
        'listings' => [
            'website' => "VARCHAR(500) NOT NULL DEFAULT ''",
            'contact_phone' => "VARCHAR(32) NOT NULL DEFAULT ''",
            'contact_email' => "VARCHAR(254) NOT NULL DEFAULT ''",
        ],
        'users' => [
            'registered_name' => "VARCHAR(200) NOT NULL DEFAULT ''",
            'seller_cr_number' => "VARCHAR(20) NOT NULL DEFAULT ''",
        ],
        'verif_requests' => ['cr_number' => "VARCHAR(20) NOT NULL DEFAULT ''"],
    ];
}

function migrate_columns(): void
{
    migrate_legacy_columns();
    foreach (schema6_columns() as $table => $columns) {
        foreach ($columns as $col => $def) add_column($table, $col, $def);
    }
}

const SCHEMA_VERSION = 6;

// Resolve every required name without reading any rows, even on a database already marked v6.
function verify_schema6(): void
{
    db()->query('SELECT p.age_band, p.irrigation, p.water, p.place, t.plant_id, d.plant_id, q.plant_id, q.plant_note,
        l.id, l.user_id, l.plant_id, l.kind, l.day, l.note, l.created_at,
        c.user_id, c.crop, c.ym, c.task_key, c.state, c.until_day, c.updated_at
        FROM garden_plants p, care_trees t, diagnoses d, questions q, garden_log l, garden_care c WHERE 1=0');
}

function schema_current(): bool
{
    try {
        // Bypass the per-request settings cache, especially after waiting for another visitor.
        $flags = array_column(all("SELECT k, v FROM settings WHERE k IN ('schema_v', 'plants_joined', 'knowledge_v', 'event_calendar_v')"), 'v', 'k');
        $version = (int)($flags['schema_v'] ?? 0);
        if ($version > SCHEMA_VERSION) return true;
        if ($version < SCHEMA_VERSION || ($flags['plants_joined'] ?? '') !== '1' || (int)($flags['knowledge_v']??0)<KNOWLEDGE_VERSION) return false;
        if ((int)($flags['event_calendar_v']??0)<EVENT_CALENDAR_VERSION) return false;
        verify_schema6();
        db()->query('SELECT id,owner_id,created_at FROM garden_spaces WHERE 1=0');
        db()->query('SELECT v.variety,v.plant_id,h.grams,h.season_year FROM garden_varieties v,garden_harvests h WHERE 1=0');
        db()->query('SELECT digest,kind,record_id,translated,lease,lease_until,updated_at FROM post_translations WHERE 1=0');
        db()->query('SELECT s.status,d.ends_at,r.user_id,b.edition,b.event_id,b.art,b.country,b.place_ar FROM event_submissions s,event_details d,event_registrations r,event_editions b WHERE 1=0');
        db()->query('SELECT l.website,l.contact_phone,l.contact_email,u.registered_name,u.seller_cr_number,
            v.cr_number,d.request_id,d.purpose,d.extension,d.contents
            FROM listings l,users u,verif_requests v,seller_documents d WHERE 1=0');
        db()->query('SELECT listing_id,wilayat FROM listing_wilayats WHERE 1=0');
        db()->query('SELECT id,quote_id,revision,crop,question,answer,status,updated_at FROM expert_lessons WHERE 1=0');
        db()->query('SELECT entry_type,ref,revision,reviewer,reviewed_at,recorded_by FROM knowledge_reviews WHERE 1=0');
        return true;
    } catch (PDOException $e) {
        // Fresh install or a partially applied version. Never treat other errors as a missing schema.
        if (in_array($e->getCode(), ['42S02', '42S22'], true)) return false;
        if (db_driver() === 'sqlite' && preg_match('/^no such (table|column): /', $e->errorInfo[2] ?? '')) return false;
        throw $e;
    }
}

function install_schema(): void
{
    $mysql = db_driver() === 'mysql';
    if ($mysql) {
        // MySQL DDL commits implicitly. A connection lock spans DDL and the final transaction.
        $lock = 'bidar-schema-' . substr(hash('sha256', (string)val('SELECT DATABASE()')), 0, 40);
        if ((int)val('SELECT GET_LOCK(?, 30)', [$lock]) !== 1) throw new RuntimeException('Schema lock unavailable');
    } else {
        db()->exec('PRAGMA busy_timeout=30000');
        db()->exec('BEGIN IMMEDIATE');
    }
    try {
        if (!schema_current()) {
            foreach ([schema_sql(), schema_sql2()] as $s) {
                foreach ($s['tables'] as $sql) db()->exec($sql);
                foreach ($s['indexes'] as $sql) {
                    try { db()->exec($sql); }
                    catch (PDOException $e) {
                        $exists = $mysql ? (int)($e->errorInfo[1] ?? 0) === 1061
                            : preg_match('/^index \w+ already exists$/i', $e->errorInfo[2] ?? '');
                        if (!$exists) throw $e;
                    }
                }
            }
            migrate_columns();
            verify_schema6();
            if ($mysql) db()->beginTransaction();
            // v5 already installed the same starter content. Preserve any subsequent edits.
            if ((int)setting_now('schema_v') < 5) seed_content();
            if ((int)setting_now('knowledge_v') < KNOWLEDGE_VERSION) {
                seed_knowledge();
                set_setting('knowledge_v',(string)KNOWLEDGE_VERSION);
            }
            if ((int)setting_now('event_calendar_v')<EVENT_CALENDAR_VERSION) seed_calendar();
            join_plant_lists();
            set_setting('schema_v', (string)SCHEMA_VERSION);
        }
        if (!$mysql) db()->exec('COMMIT');
        elseif (db()->inTransaction()) db()->commit();
    } catch (Throwable $e) {
        if (!$mysql) db()->exec('ROLLBACK');
        elseif (db()->inTransaction()) db()->rollBack();
        throw $e;
    } finally {
        if ($mysql) val('SELECT RELEASE_LOCK(?)', [$lock]);
    }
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

/** Only enter the migration lock when a repair or upgrade is needed. */
function ensure_schema(): void
{
    if (!schema_current()) install_schema();
}
