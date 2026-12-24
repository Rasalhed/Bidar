<?php
declare(strict_types=1);

// Only the synthetic fixture in the disposable upgrade job.
if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true' || !getenv('MYSQL_PASSWORD')) exit(1);
$step = $argv[1];
require ($step === 'reproduce' ? $argv[2] : dirname(__DIR__)) . '/app/bootstrap.php';
$GLOBALS['CFG'] = ['db_driver' => 'mysql', 'db_host' => '127.0.0.1', 'db_name' => 'bidar_partial',
    'db_user' => 'bidar', 'db_pass' => getenv('MYSQL_PASSWORD'), 'ai_mock' => true];

function expect_upgrade(bool $ok, string $label): void
{
    if (!$ok) throw new RuntimeException($label);
}

expect_upgrade(val('SELECT DATABASE()') === 'bidar_partial', 'wrong fixture');
switch ($step) {
    case 'reproduce':
        expect_upgrade(!all('SHOW TABLES'), 'nonempty fixture');
        foreach (all('SHOW TABLES FROM bidar') as $row) {
            $table = array_values($row)[0];
            expect_upgrade((bool)preg_match('/^\w+$/D', $table), 'unexpected table');
            q("CREATE TABLE $table LIKE bidar.$table");
            q("INSERT INTO $table SELECT * FROM bidar.$table");
        }
        try {
            ensure_schema();
            throw new RuntimeException('failed release unexpectedly succeeded');
        } catch (PDOException $e) {
            expect_upgrade((int)$e->errorInfo[1] === 1054 && str_contains($e->getMessage(), 'plant_id'), 'wrong original error');
        }
        q('SELECT 1 FROM garden_log, garden_care WHERE 1=0');
        expect_upgrade(setting_now('schema_v') === '5' && setting_now('plants_joined') === '', 'failed upgrade marked complete');
        echo "PASS original release reproduced 1054 with both new tables present\n";
        break;
    case 'denied':
    case 'half':
        $field = $step === 'denied' ? 'age_band' : 'irrigation';
        try {
            ensure_schema();
            throw new RuntimeException('missing ALTER was ignored');
        } catch (RuntimeException $e) {
            expect_upgrade(str_contains($e->getMessage(), "garden_plants.$field") &&
                str_contains($e->getMessage(), '1142'), 'ALTER failure was masked');
        }
        expect_upgrade(setting_now('schema_v') === '5' && setting_now('plants_joined') === '', 'premature markers');
        expect_upgrade((int)val('SELECT COUNT(*) FROM garden_plants') === 2, 'inventory changed');
        echo "PASS denied ALTER reported for $field with markers untouched\n";
        break;
    case 'sql':
        echo "USE bidar_partial;\n";
        foreach (schema6_columns() as $table => $cols) {
            foreach ($cols as $name => $def) {
                if (!column_exists($table, $name)) echo "ALTER TABLE $table ADD COLUMN $name $def;\n";
            }
        }
        break;
    case 'visit':
        expect_upgrade(!schema_current(), 'worker missed the initial upgrade');
        touch($argv[2] . '/' . $argv[3]);
        $until = time() + 15;
        while (!is_file($argv[2] . '/first') || !is_file($argv[2] . '/second')) {
            expect_upgrade(time() < $until, 'second worker did not start');
            usleep(10000);
        }
        install_schema();
        expect_upgrade(schema_current(), 'worker returned before completion');
        break;
    case 'verify':
        ensure_schema();
        install_schema();
        expect_upgrade(setting_now('schema_v') === '6' && setting_now('plants_joined') === '1', 'missing markers');
        expect_upgrade((int)val('SELECT COUNT(*) FROM garden_plants') === 5, 'lost or duplicate plants');
        expect_upgrade((int)val("SELECT COUNT(*) FROM garden_plants WHERE age_band='mid' AND qty=2") === 2, 'existing value changed');
        expect_upgrade((int)val('SELECT COUNT(*) FROM care_trees') === 2 && (int)val('SELECT COUNT(*) FROM my_crops') === 3, 'old lists changed');
        expect_upgrade((int)val('SELECT COUNT(*) FROM care_trees t JOIN garden_plants p ON p.id=t.plant_id
            WHERE p.user_id=t.user_id AND p.qty=t.qty AND p.crop=t.crop AND p.water=t.water') === 2, 'care links changed');
        echo "PASS simultaneous first visits, restricted retry and preserved plant records\n";
        break;
    default:
        exit(1);
}
