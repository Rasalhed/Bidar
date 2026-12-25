<?php
declare(strict_types=1);

foreach (['plant_variety', 'garden_spaces', 'garden_ai', 'ai_chat_terms', 'garden_chat', 'farm_import', 'garden_plan', 'garden_weather', 'locations', 'weather_advice', 'garden_lab', 'garden_zones', 'garden_device', 'garden_views', 'grid_plants', 'water_plan', 'grid_planner', 'physical_helpers', 'garden_orientation', 'irrigation_advice', 'garden_delete'] as $module) {
    require_once __DIR__ . "/$module.php";
}

function garden_tools(): array
{
    return [
        'plan' => garden_words('Programmes', 'البرامج'),
        'forecast' => garden_words('Weather', 'الطقس'),
        'lab' => garden_words('Lab & fertiliser', 'التحاليل والسماد'),
        'layout' => garden_words('Garden map', 'خريطة الحديقة'),
        'zones' => garden_words('Irrigation zones', 'مناطق الري'),
    ];
}

function garden_require(bool $ok, ?string $message = null): void
{
    if (!$ok) throw new DomainException($message ?? garden_words('Check the required values, dates and units.', 'تحقق من القيم المطلوبة والتواريخ والوحدات.'));
}

function garden_number(mixed $raw, float $min, float $max): float
{
    garden_require(is_scalar($raw) && !is_bool($raw) && is_numeric($raw));
    $n = (float)$raw;
    garden_require(is_finite($n) && $n >= $min && $n <= $max);
    return $n;
}

function garden_integer(string $field, int $min = 1, int $max = 2147483647): int
{
    $n = filter_var(post($field), FILTER_VALIDATE_INT);
    garden_require($n !== false && $n >= $min && $n <= $max);
    return $n;
}

function garden_json(array $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function garden_tx(callable $operation): void
{
    db()->beginTransaction();
    try {
        $operation();
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
}

function garden_record(int $uid, string $table, int $id): array
{
    // Tables are code constants, never request fields.
    $row = one("SELECT * FROM garden_$table WHERE user_id=? AND id=?", [$uid,$id]);
    garden_require($row !== null, garden_words('Record unavailable. Refresh the page.', 'السجل غير متاح. حدّث الصفحة.'));
    return $row;
}

function garden_tool_write(int $uid, string $tab): never
{
    try {
        match ($tab) {
            'plan' => garden_plan_write($uid),
            'forecast' => garden_weather_write($uid),
            'lab' => garden_lab_write($uid),
            'zones' => garden_zone_write($uid),
            'layout' => garden_layout_write($uid),
        };
    } catch (DomainException $e) {
        garden_error($e->getMessage(),$tab);
    } catch (PDOException $e) {
        if (!in_array((string)$e->getCode(), ['23000','23505'], true)) throw $e;
        garden_error(garden_words('That entry already exists. Refresh and check the latest records.', 'السجل موجود بالفعل. حدّث الصفحة وتحقق من أحدث السجلات.'),$tab);
    }
    garden_saved($tab);
}

function garden_tool_view(int $uid, string $tab): void
{
    match ($tab) {
        'plan' => garden_plan_view($uid),
        'forecast' => garden_forecast_view($uid),
        'lab' => garden_lab_view($uid),
        'layout' => garden_layout_view($uid),
        'zones' => garden_zone_view($uid),
    };
}
