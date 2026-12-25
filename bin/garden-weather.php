<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require is_file(__DIR__.'/../app/bootstrap.php') ? __DIR__.'/../app/bootstrap.php' : __DIR__.'/../bootstrap.php';
ensure_schema();
$failures=0;
$owner = garden_owner_sql('s.user_id');
$sites=all("SELECT DISTINCT s.grid_key FROM garden_sites s JOIN users u ON u.id=$owner WHERE u.banned=0");
if ($sites) {
    // One national report for the whole run. A missing observation never blocks forecasts.
    try { oman_readings(now()); }
    catch (Throwable) { echo "Station refresh unavailable\n"; }
}
foreach($sites as $row) {
    try { garden_fetch_forecast($row['grid_key']); }
    catch (Throwable $e) { $failures++; }
    usleep(random_int(150000,350000));
}
q("DELETE FROM throttle WHERE k LIKE 'gardenMet:%' AND ts<?",[now()-86400]);
q('DELETE FROM garden_forecasts WHERE fetched_at<?',[now()-86400]);
echo "Forecast refresh failures: $failures\n";
exit($failures?1:0);
